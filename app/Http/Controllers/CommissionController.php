<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CommissionController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        return view('commissions.index', [
            'rules' => DB::table('commission_rules')->orderByDesc('valid_from')->get(),
            'statements' => DB::table('commission_statements')->orderByDesc('period_start')->orderByDesc('id')->paginate(30),
        ]);
    }

    public function storeRule(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $data = $request->validate([
            'beneficiary_type' => ['required', 'in:receiver,seller'],
            'calculation_type' => ['required', 'in:percent,per_ticket'],
            'rate_value' => ['required', 'numeric', 'min:0'],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
        ]);
        if ($data['calculation_type'] === 'percent') {
            abort_if((float) $data['rate_value'] > 100, 422, 'Le taux en pourcentage ne peut pas dépasser 100 %.');
        }
        $overlap = DB::table('commission_rules')->where('beneficiary_type', $data['beneficiary_type'])
            ->where('is_active', true)->whereDate('valid_from', '<=', $data['valid_until'] ?? '9999-12-31')
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', $data['valid_from']))->exists();
        abort_if($overlap, 422, 'Une règle active chevauche déjà cette période pour ce bénéficiaire.');
        DB::table('commission_rules')->insert($data + ['is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('success', 'Règle de commission enregistrée.');
    }

    public function calculate(Request $request): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($user->role === 'admin', 403);
        $data = $request->validate(['period_start' => ['required', 'date'], 'period_end' => ['required', 'date', 'after_or_equal:period_start']]);
        $start = $data['period_start'];
        $end = $data['period_end'];

        DB::transaction(function () use ($start, $end, $user): void {
            $receivers = DB::table('receivers')->get();
            foreach ($receivers as $receiver) {
                $this->calculateReceiver((int) $receiver->id, $start, $end, (int) $user->id);
            }
            $sellers = DB::table('sellers')->get();
            foreach ($sellers as $seller) {
                $this->calculateSeller((int) $seller->id, $start, $end, (int) $user->id);
            }
        });

        return back()->with('success', 'Recalcul des commissions terminé pour la période sélectionnée.');
    }

    private function rule(string $type, string $start, string $end): ?object
    {
        return DB::table('commission_rules')->where('beneficiary_type', $type)->where('is_active', true)
            ->whereDate('valid_from', '<=', $start)
            ->where(fn ($q) => $q->whereNull('valid_until')->orWhereDate('valid_until', '>=', $end))
            ->orderByDesc('valid_from')->first();
    }

    private function calculateReceiver(int $receiverId, string $start, string $end, int $userId): void
    {
        $rule = $this->rule('receiver', $start, $end);
        if (!$rule) return;
        $sellerIds = DB::table('sellers')->where('receiver_id', $receiverId)->pluck('id');
        $rows = DB::table('sales_report_lines')->join('sales_reports', 'sales_reports.id', '=', 'sales_report_lines.report_id')
            ->join('seller_remittances', 'seller_remittances.seller_id', '=', 'sales_reports.seller_id')
            ->join('remittance_allocations', function ($join): void {
                $join->on('remittance_allocations.sales_line_id', '=', 'sales_report_lines.id')
                    ->on('remittance_allocations.remittance_id', '=', 'seller_remittances.id');
            })
            ->whereIn('sales_reports.seller_id', $sellerIds)->where('sales_reports.status', 'validated')
            ->where('seller_remittances.status', 'validated')
            ->whereBetween('seller_remittances.paid_at', [$start.' 00:00:00', $end.' 23:59:59'])
            ->groupBy('sales_report_lines.id', 'sales_report_lines.plan_id', 'sales_report_lines.quantity_sold', 'sales_report_lines.gross_amount')
            ->select('sales_report_lines.id', 'sales_report_lines.plan_id', 'sales_report_lines.quantity_sold',
                'sales_report_lines.gross_amount', DB::raw('SUM(remittance_allocations.allocated_amount) as paid_amount'))->get();

        $byPlan = [];
        foreach ($rows as $row) {
            $paidAmount = min((float) $row->gross_amount, (float) $row->paid_amount);
            $eligible = (float) $row->gross_amount > 0 ? (float) $row->quantity_sold * $paidAmount / (float) $row->gross_amount : 0;
            $entry = $byPlan[$row->plan_id] ?? ['qty' => 0.0, 'amount' => 0.0];
            $entry['qty'] += $eligible; $entry['amount'] += $paidAmount; $byPlan[$row->plan_id] = $entry;
        }
        $this->saveStatement('receiver', $receiverId, $start, $end, $rule, $byPlan, $userId);
    }

    private function calculateSeller(int $sellerId, string $start, string $end, int $userId): void
    {
        $rule = $this->rule('seller', $start, $end);
        if (!$rule) return;
        $rows = DB::table('sales_report_lines')->join('sales_reports', 'sales_reports.id', '=', 'sales_report_lines.report_id')
            ->where('sales_reports.seller_id', $sellerId)->where('sales_reports.status', 'validated')
            ->whereBetween('sales_reports.reported_at', [$start.' 00:00:00', $end.' 23:59:59'])
            ->groupBy('sales_report_lines.plan_id')->select('sales_report_lines.plan_id',
                DB::raw('SUM(sales_report_lines.quantity_sold) as qty'),
                DB::raw('SUM(sales_report_lines.gross_amount) as amount'))->get();
        $byPlan = [];
        foreach ($rows as $row) $byPlan[$row->plan_id] = ['qty' => (float) $row->qty, 'amount' => (float) $row->amount];
        $this->saveStatement('seller', $sellerId, $start, $end, $rule, $byPlan, $userId);
    }

    private function saveStatement(string $type, int $beneficiaryId, string $start, string $end, object $rule, array $byPlan, int $userId): void
    {
        $existing = DB::table('commission_statements')->where('beneficiary_type', $type)->where('beneficiary_id', $beneficiaryId)
            ->where('period_start', $start)->where('period_end', $end)->lockForUpdate()->first();
        if ($existing) {
            abort_unless($existing->status === 'calculated', 409, 'Une commission déjà clôturée ne peut pas être recalculée.');
            DB::table('commission_statement_lines')->where('statement_id', $existing->id)->delete();
            $statementId = $existing->id;
        } else {
            $statementId = DB::table('commission_statements')->insertGetId([
                'statement_no' => 'COM-'.Str::upper(Str::random(18)), 'beneficiary_type' => $type,
                'beneficiary_id' => $beneficiaryId, 'period_start' => $start, 'period_end' => $end,
                'basis_quantity' => 0, 'basis_amount' => 0, 'commission_amount' => 0,
                'currency' => 'GNF', 'status' => 'calculated', 'calculated_by' => $userId,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $totalQty = 0.0; $totalBasis = 0.0; $totalCommission = 0.0;
        foreach ($byPlan as $planId => $basis) {
            $commission = $rule->calculation_type === 'percent'
                ? $basis['amount'] * (float) $rule->rate_value / 100
                : $basis['qty'] * (float) $rule->rate_value;
            $totalQty += $basis['qty']; $totalBasis += $basis['amount']; $totalCommission += $commission;
            DB::table('commission_statement_lines')->insert([
                'statement_id' => $statementId, 'plan_id' => $planId,
                'eligible_quantity' => $basis['qty'], 'basis_amount' => $basis['amount'],
                'commission_amount' => $commission, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        DB::table('commission_statements')->where('id', $statementId)->update([
            'basis_quantity' => $totalQty, 'basis_amount' => $totalBasis,
            'commission_amount' => $totalCommission, 'updated_at' => now(),
        ]);
    }

    public function close(int $statement): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($user->role === 'admin', 403);
        $updated = DB::table('commission_statements')->where('id', $statement)->where('status', 'calculated')
            ->update(['status' => 'closed', 'closed_by' => $user->id, 'closed_at' => now(), 'updated_at' => now()]);
        abort_unless($updated === 1, 409, 'Ce relevé n’est plus calculable ou a déjà été clôturé.');
        return back()->with('success', 'Relevé de commission clôturé.');
    }

    public function markPaid(int $statement): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($user->role === 'admin', 403);
        $updated = DB::table('commission_statements')->where('id', $statement)->where('status', 'closed')
            ->update(['status' => 'paid', 'paid_by' => $user->id, 'paid_at' => now(), 'updated_at' => now()]);
        abort_unless($updated === 1, 409, 'Seul un relevé clôturé peut être marqué comme payé.');
        return back()->with('success', 'Commission marquée comme payée.');
    }

}
