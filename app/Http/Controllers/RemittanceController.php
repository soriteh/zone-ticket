<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RemittanceController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'super_admin', 'receiver'], true), 403);
        $receiverId = $user->role === 'receiver'
            ? DB::table('receivers')->where('user_id', $user->id)->value('id')
            : null;

        $lines = DB::table('sales_report_lines')
            ->join('sales_reports', 'sales_reports.id', '=', 'sales_report_lines.report_id')
            ->join('sellers', 'sellers.id', '=', 'sales_reports.seller_id')
            ->join('users', 'users.id', '=', 'sellers.user_id')
            ->join('wifi_plans', 'wifi_plans.id', '=', 'sales_report_lines.plan_id')
            ->leftJoin('remittance_allocations', 'remittance_allocations.sales_line_id', '=', 'sales_report_lines.id')
            ->leftJoin('seller_remittances', function ($join): void {
                $join->on('seller_remittances.id', '=', 'remittance_allocations.remittance_id')
                    ->where('seller_remittances.status', '=', 'validated');
            })
            ->where('sales_reports.status', 'validated')
            ->when($receiverId, fn ($q) => $q->where('sellers.receiver_id', $receiverId))
            ->groupBy('sales_report_lines.id', 'sales_reports.report_no', 'sales_reports.seller_id', 'users.full_name', 'wifi_plans.name', 'sales_report_lines.gross_amount')
            ->select('sales_report_lines.id', 'sales_reports.report_no', 'sales_reports.seller_id',
                'users.full_name as seller_name', 'wifi_plans.name as plan_name',
                'sales_report_lines.gross_amount', DB::raw('COALESCE(SUM(CASE WHEN seller_remittances.id IS NOT NULL THEN remittance_allocations.allocated_amount ELSE 0 END),0) as paid_amount'))
            ->orderByDesc('sales_report_lines.id')->get();

        return view('remittances.index', [
            'lines' => $lines,
            'remittances' => DB::table('seller_remittances')->join('sellers', 'sellers.id', '=', 'seller_remittances.seller_id')
                ->join('users', 'users.id', '=', 'sellers.user_id')
                ->select('seller_remittances.*', 'users.full_name as seller_name')
                ->when($receiverId, fn ($q) => $q->where('seller_remittances.receiver_id', $receiverId))
                ->orderByDesc('paid_at')->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'receiver'], true), 403);
        $data = $request->validate([
            'sales_line_id' => ['required', 'exists:sales_report_lines,id'],
            'paid_at' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'in:cash,mobile_money,bank,other'],
            'reference' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($data, $user): void {
            $line = DB::table('sales_report_lines')->join('sales_reports', 'sales_reports.id', '=', 'sales_report_lines.report_id')
                ->join('sellers', 'sellers.id', '=', 'sales_reports.seller_id')
                ->where('sales_report_lines.id', $data['sales_line_id'])
                ->select('sales_report_lines.*', 'sales_reports.seller_id', 'sellers.receiver_id', 'sales_reports.status as report_status')
                ->lockForUpdate()->first();
            abort_unless($line && $line->report_status === 'validated', 422, 'La ligne de vente doit être validée.');
            if ($user->role === 'receiver') {
                $ownReceiver = DB::table('receivers')->where('user_id', $user->id)->value('id');
                abort_unless((int) $line->receiver_id === (int) $ownReceiver, 403);
            }
            $paid = (float) DB::table('remittance_allocations')->join('seller_remittances', 'seller_remittances.id', '=', 'remittance_allocations.remittance_id')
                ->where('remittance_allocations.sales_line_id', $line->id)->where('seller_remittances.status', 'validated')
                ->sum('remittance_allocations.allocated_amount');
            abort_unless((float) $data['amount'] <= ((float) $line->gross_amount - $paid), 422, 'Le versement dépasse le solde restant de cette vente.');

            $id = DB::table('seller_remittances')->insertGetId([
                'remittance_no' => 'VER-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4)),
                'seller_id' => $line->seller_id, 'receiver_id' => $line->receiver_id,
                'paid_at' => $data['paid_at'], 'amount' => $data['amount'], 'currency' => 'GNF',
                'payment_method' => $data['payment_method'], 'reference' => $data['reference'] ?? null,
                'status' => 'draft', 'notes' => $data['notes'] ?? null,
                'received_by' => $user->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('remittance_allocations')->insert([
                'remittance_id' => $id, 'sales_line_id' => $line->id,
                'allocated_amount' => $data['amount'], 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Versement enregistré en brouillon. Validez après vérification de l’encaissement.');
    }

    public function validateRemittance(int $remittance): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'receiver'], true), 403);

        DB::transaction(function () use ($remittance, $user): void {
            $document = DB::table('seller_remittances')->where('id', $remittance)->lockForUpdate()->first();
            abort_unless($document && $document->status === 'draft', 409, 'Ce versement ne peut plus être validé.');
            if ($user->role === 'receiver') {
                $ownReceiver = DB::table('receivers')->where('user_id', $user->id)->value('id');
                abort_unless((int) $document->receiver_id === (int) $ownReceiver, 403);
            }
            $allocations = DB::table('remittance_allocations')->where('remittance_id', $remittance)->get();
            abort_unless($allocations->isNotEmpty(), 422, 'Aucune affectation de versement.');
            foreach ($allocations as $allocation) {
                $line = DB::table('sales_report_lines')->where('id', $allocation->sales_line_id)->lockForUpdate()->first();
                $paid = (float) DB::table('remittance_allocations')->join('seller_remittances', 'seller_remittances.id', '=', 'remittance_allocations.remittance_id')
                    ->where('remittance_allocations.sales_line_id', $line->id)->where('seller_remittances.status', 'validated')
                    ->sum('remittance_allocations.allocated_amount');
                abort_unless((float) $allocation->allocated_amount <= ((float) $line->gross_amount - $paid), 422, 'Le solde de cette vente a changé. Vérifiez le versement.');
            }
            DB::table('seller_remittances')->where('id', $remittance)->update([
                'status' => 'validated', 'validated_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Versement validé et affecté à la vente.');
    }
}
