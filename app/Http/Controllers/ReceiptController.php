<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'super_admin', 'receiver'], true), 403);
        $receiverId = $user->role === 'receiver'
            ? DB::table('receivers')->where('user_id', $user->id)->value('id')
            : null;

        return view('receipts.index', [
            'suppliers' => DB::table('suppliers')->where('status', 'active')->orderBy('name')->get(),
            'plans' => DB::table('wifi_plans')->where('status', 'active')->orderBy('name')->get(),
            'receivers' => DB::table('receivers')->orderBy('display_name')->get(),
            'receipts' => DB::table('supplier_receipts')
                ->join('suppliers', 'suppliers.id', '=', 'supplier_receipts.supplier_id')
                ->join('receivers', 'receivers.id', '=', 'supplier_receipts.receiver_id')
                ->select('supplier_receipts.*', 'suppliers.name as supplier_name', 'receivers.display_name as receiver_name')
                ->when($receiverId, fn ($q) => $q->where('supplier_receipts.receiver_id', $receiverId))
                ->orderByDesc('supplier_receipts.received_at')->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'receiver'], true), 403);
        $data = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'receiver_id' => ['nullable', 'exists:receivers,id'],
            'received_at' => ['required', 'date'],
            'plan_id' => ['required', 'exists:wifi_plans,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $receiverId = $user->role === 'receiver'
            ? DB::table('receivers')->where('user_id', $user->id)->value('id')
            : $data['receiver_id'];
        abort_unless($receiverId, 422, 'Aucun receveur sélectionné.');

        DB::transaction(function () use ($data, $receiverId, $user): void {
            $id = DB::table('supplier_receipts')->insertGetId([
                'receipt_no' => 'REC-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4)),
                'supplier_id' => $data['supplier_id'],
                'receiver_id' => $receiverId,
                'received_at' => $data['received_at'],
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('supplier_receipt_lines')->insert([
                'receipt_id' => $id, 'plan_id' => $data['plan_id'],
                'quantity' => $data['quantity'], 'unit_cost' => $data['unit_cost'] ?? null,
            ]);
        });

        return back()->with('success', 'Réception enregistrée en brouillon. Validez-la après contrôle des quantités.');
    }

    public function validateReceipt(int $receipt): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'receiver'], true), 403);

        DB::transaction(function () use ($receipt, $user): void {
            $document = DB::table('supplier_receipts')->where('id', $receipt)->lockForUpdate()->first();
            abort_unless($document && $document->status === 'draft', 409, 'Cette réception ne peut plus être validée.');
            if ($user->role === 'receiver') {
                $ownReceiver = DB::table('receivers')->where('user_id', $user->id)->value('id');
                abort_unless((int) $document->receiver_id === (int) $ownReceiver, 403);
            }
            $lines = DB::table('supplier_receipt_lines')->where('receipt_id', $receipt)->get();
            abort_unless($lines->isNotEmpty(), 422, 'La réception ne contient aucune ligne.');

            foreach ($lines as $line) {
                DB::table('inventory_movements')->insert([
                    'reference' => 'IN-'.Str::upper(Str::random(20)),
                    'plan_id' => $line->plan_id,
                    'owner_type' => 'receiver',
                    'owner_id' => $document->receiver_id,
                    'movement_type' => 'supplier_receipt',
                    'quantity' => $line->quantity,
                    'source_type' => 'supplier_receipt',
                    'source_id' => $receipt,
                    'created_by' => $user->id,
                    'created_at' => now(),
                ]);
            }
            DB::table('supplier_receipts')->where('id', $receipt)->update([
                'status' => 'validated', 'validated_by' => $user->id,
                'validated_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Réception validée : le stock du receveur a été crédité.');
    }
}
