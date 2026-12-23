<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SalesController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'super_admin', 'receiver', 'seller'], true), 403);
        $sellerId = $user->role === 'seller' ? DB::table('sellers')->where('user_id', $user->id)->value('id') : null;
        $receiverId = $user->role === 'receiver' ? DB::table('receivers')->where('user_id', $user->id)->value('id') : null;

        return view('sales.index', [
            'plans' => DB::table('wifi_plans')->where('status', 'active')->orderBy('name')->get(),
            'reports' => DB::table('sales_reports')->join('sellers', 'sellers.id', '=', 'sales_reports.seller_id')
                ->join('users', 'users.id', '=', 'sellers.user_id')
                ->select('sales_reports.*', 'users.full_name as seller_name')
                ->when($sellerId, fn ($q) => $q->where('sales_reports.seller_id', $sellerId))
                ->when($receiverId, fn ($q) => $q->where('sellers.receiver_id', $receiverId))
                ->orderByDesc('sales_reports.reported_at')->paginate(20),
            'sellerId' => $sellerId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();
        abort_unless($user->role === 'seller', 403);
        $data = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'reported_at' => ['required', 'date'],
            'plan_id' => ['required', 'exists:wifi_plans,id'],
            'quantity_sold' => ['required', 'integer', 'min:1', 'max:10000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $sellerId = DB::table('sellers')->where('user_id', $user->id)->value('id');
        abort_unless($sellerId, 403, 'Profil vendeur introuvable.');
        $plan = DB::table('wifi_plans')->where('id', $data['plan_id'])->first();

        DB::transaction(function () use ($data, $sellerId, $plan, $user): void {
            $id = DB::table('sales_reports')->insertGetId([
                'report_no' => 'VTE-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4)),
                'seller_id' => $sellerId, 'period_start' => $data['period_start'],
                'period_end' => $data['period_end'], 'reported_at' => $data['reported_at'],
                'status' => 'draft', 'notes' => $data['notes'] ?? null,
                'created_by' => $user->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('sales_report_lines')->insert([
                'report_id' => $id, 'plan_id' => $plan->id,
                'quantity_sold' => $data['quantity_sold'], 'unit_price' => $plan->sale_price,
                'gross_amount' => $plan->sale_price * $data['quantity_sold'],
            ]);
        });

        return back()->with('success', 'Déclaration de vente enregistrée en brouillon.');
    }

    public function validateSale(int $report): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'super_admin', 'receiver'], true), 403);

        DB::transaction(function () use ($report, $user): void {
            $document = DB::table('sales_reports')->where('id', $report)->lockForUpdate()->first();
            abort_unless($document && $document->status === 'draft', 409, 'Cette déclaration ne peut plus être validée.');
            if ($user->role === 'receiver') {
                $receiverId = DB::table('receivers')->where('user_id', $user->id)->value('id');
                $belongs = DB::table('sellers')->where('id', $document->seller_id)->where('receiver_id', $receiverId)->exists();
                abort_unless($belongs, 403);
            }
            $lines = DB::table('sales_report_lines')->where('report_id', $report)->get();
            abort_unless($lines->isNotEmpty(), 422, 'Aucune ligne de vente.');

            foreach ($lines as $line) {
                $stock = (int) DB::table('inventory_movements')->where('owner_type', 'seller')
                    ->where('owner_id', $document->seller_id)->where('plan_id', $line->plan_id)
                    ->lockForUpdate()->sum('quantity');
                abort_unless($stock >= (int) $line->quantity_sold, 422, 'Stock vendeur insuffisant pour cette vente.');
                DB::table('inventory_movements')->insert([
                    'reference' => 'SALE-'.Str::upper(Str::random(20)),
                    'plan_id' => $line->plan_id, 'owner_type' => 'seller',
                    'owner_id' => $document->seller_id, 'movement_type' => 'sale',
                    'quantity' => -$line->quantity_sold, 'source_type' => 'sales_report',
                    'source_id' => $report, 'created_by' => $user->id, 'created_at' => now(),
                ]);
            }
            DB::table('sales_reports')->where('id', $report)->update([
                'status' => 'validated', 'validated_by' => $user->id,
                'validated_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Ventes validées : les quantités ont été déduites du stock vendeur.');
    }
}
