<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = auth()->user();
        $receiverId = null;
        $sellerId = null;

        if ($user->role === 'receiver') {
            $receiverId = DB::table('receivers')->where('user_id', $user->id)->value('id');
        } elseif ($user->role === 'seller') {
            $sellerId = DB::table('sellers')->where('user_id', $user->id)->value('id');
            $receiverId = DB::table('sellers')->where('id', $sellerId)->value('receiver_id');
        }

        $receiptQuery = DB::table('supplier_receipts')->where('status', 'validated');
        $allocationQuery = DB::table('seller_allocations')->where('status', 'validated');
        $salesQuery = DB::table('sales_reports')->where('status', 'validated');
        $remittanceQuery = DB::table('seller_remittances')->where('status', 'validated');

        if ($receiverId) {
            $receiptQuery->where('receiver_id', $receiverId);
            $allocationQuery->where('receiver_id', $receiverId);
            $remittanceQuery->where('receiver_id', $receiverId);
            $salesQuery->whereIn('seller_id', DB::table('sellers')->select('id')->where('receiver_id', $receiverId));
        }
        if ($sellerId) {
            $allocationQuery->where('seller_id', $sellerId);
            $salesQuery->where('seller_id', $sellerId);
            $remittanceQuery->where('seller_id', $sellerId);
        }

        $received = (int) DB::table('supplier_receipt_lines')->join('supplier_receipts', 'supplier_receipts.id', '=', 'supplier_receipt_lines.receipt_id')->where('supplier_receipts.status', 'validated')->when($receiverId, fn ($q) => $q->where('supplier_receipts.receiver_id', $receiverId))->sum('supplier_receipt_lines.quantity');
        $allocated = (int) DB::table('seller_allocation_lines')->join('seller_allocations', 'seller_allocations.id', '=', 'seller_allocation_lines.allocation_id')->where('seller_allocations.status', 'validated')->when($receiverId, fn ($q) => $q->where('seller_allocations.receiver_id', $receiverId))->when($sellerId, fn ($q) => $q->where('seller_allocations.seller_id', $sellerId))->sum('seller_allocation_lines.quantity');
        $sold = (int) DB::table('sales_report_lines')->join('sales_reports', 'sales_reports.id', '=', 'sales_report_lines.report_id')->where('sales_reports.status', 'validated')->when($receiverId, fn ($q) => $q->whereIn('sales_reports.seller_id', DB::table('sellers')->select('id')->where('receiver_id', $receiverId)))->when($sellerId, fn ($q) => $q->where('sales_reports.seller_id', $sellerId))->sum('sales_report_lines.quantity_sold');
        $stockQuery = DB::table('inventory_movements')->where('owner_type', $user->role === 'seller' ? 'seller' : 'receiver');
        if ($sellerId) $stockQuery->where('owner_id', $sellerId);
        elseif ($receiverId) $stockQuery->where('owner_id', $receiverId);
        $stock = (int) $stockQuery->sum('quantity');

        $grossQuery = DB::table('sales_report_lines')->join('sales_reports', 'sales_reports.id', '=', 'sales_report_lines.report_id')->where('sales_reports.status', 'validated')->when($receiverId, fn ($q) => $q->whereIn('sales_reports.seller_id', DB::table('sellers')->select('id')->where('receiver_id', $receiverId)))->when($sellerId, fn ($q) => $q->where('sales_reports.seller_id', $sellerId));
        $gross = (float) $grossQuery->sum('sales_report_lines.gross_amount');
        $paid = (float) DB::table('remittance_allocations')->join('seller_remittances', 'seller_remittances.id', '=', 'remittance_allocations.remittance_id')->where('seller_remittances.status', 'validated')->when($receiverId, fn ($q) => $q->where('seller_remittances.receiver_id', $receiverId))->when($sellerId, fn ($q) => $q->where('seller_remittances.seller_id', $sellerId))->sum('remittance_allocations.allocated_amount');

        $sellerStockQuery = DB::table('inventory_movements')->where('owner_type', 'seller')
            ->when($receiverId, fn ($q) => $q->whereIn('owner_id', DB::table('sellers')->select('id')->where('receiver_id', $receiverId)))
            ->when($sellerId, fn ($q) => $q->where('owner_id', $sellerId));
        $sellerStock = (int) $sellerStockQuery->sum('quantity');

        $commissionQuery = DB::table('commission_statements')->whereIn('status', ['calculated', 'paid']);
        if ($receiverId) {
            $commissionQuery->where(function ($q) use ($receiverId, $sellerId): void {
                $q->where(function ($receiverQuery) use ($receiverId): void {
                    $receiverQuery->where('beneficiary_type', 'receiver')->where('beneficiary_id', $receiverId);
                })->orWhere(function ($sellerQuery) use ($receiverId): void {
                    $sellerQuery->where('beneficiary_type', 'seller')
                        ->whereIn('beneficiary_id', DB::table('sellers')->select('id')->where('receiver_id', $receiverId));
                });
            });
        }
        if ($sellerId) {
            $commissionQuery->where('beneficiary_type', 'seller')->where('beneficiary_id', $sellerId);
        }
        $commissionTotal = (float) $commissionQuery->sum('commission_amount');

        $metrics = [
            ['label' => 'Tickets reçus', 'value' => number_format($received, 0, ',', ' '), 'hint' => 'Réceptions validées'],
            ['label' => 'Tickets attribués', 'value' => number_format($allocated, 0, ',', ' '), 'hint' => 'Attributions validées'],
            ['label' => 'Tickets vendus', 'value' => number_format($sold, 0, ',', ' '), 'hint' => 'Ventes déclarées validées'],
            ['label' => $user->role === 'seller' ? 'Mon stock restant' : 'Stock receveur', 'value' => number_format(max(0, $stock), 0, ',', ' '), 'hint' => 'Solde issu des mouvements'],
            ['label' => 'Stock vendeur restant', 'value' => number_format(max(0, $sellerStock), 0, ',', ' '), 'hint' => 'Solde réel après retours validés'],
            ['label' => 'Recettes encaissées', 'value' => number_format($paid, 0, ',', ' ').' GNF', 'hint' => 'Versements affectés et validés'],
            ['label' => 'Reste à recouvrer', 'value' => number_format(max(0, $gross - $paid), 0, ',', ' ').' GNF', 'hint' => 'Ventes moins versements affectés'],
            ['label' => 'Commissions calculées', 'value' => number_format($commissionTotal, 0, ',', ' ').' GNF', 'hint' => 'Relevés de commissions calculés ou payés'],
        ];

        return view('dashboard', compact('metrics'));
    }
}
