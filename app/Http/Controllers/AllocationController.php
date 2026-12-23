<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AllocationController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'super_admin', 'receiver'], true), 403);
        $receiverId = $user->role === 'receiver'
            ? DB::table('receivers')->where('user_id', $user->id)->value('id')
            : null;

        return view('allocations.index', [
            'sellers' => DB::table('sellers')->join('users', 'users.id', '=', 'sellers.user_id')
                ->select('sellers.*', 'users.full_name')->where('sellers.status', 'active')
                ->when($receiverId, fn ($q) => $q->where('sellers.receiver_id', $receiverId))
                ->orderBy('users.full_name')->get(),
            'plans' => DB::table('wifi_plans')->where('status', 'active')->orderBy('name')->get(),
            'allocations' => DB::table('seller_allocations')
                ->join('sellers', 'sellers.id', '=', 'seller_allocations.seller_id')
                ->join('users', 'users.id', '=', 'sellers.user_id')
                ->select('seller_allocations.*', 'users.full_name as seller_name')
                ->when($receiverId, fn ($q) => $q->where('seller_allocations.receiver_id', $receiverId))
                ->orderByDesc('seller_allocations.allocated_at')->paginate(15),
            'stock' => DB::table('inventory_movements')->select('plan_id', DB::raw('SUM(quantity) as quantity'))
                ->where('owner_type', 'receiver')->when($receiverId, fn ($q) => $q->where('owner_id', $receiverId))
                ->groupBy('plan_id')->get()->keyBy('plan_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'receiver'], true), 403);
        $data = $request->validate([
            'receiver_id' => ['nullable', 'exists:receivers,id'],
            'seller_id' => ['required', 'exists:sellers,id'],
            'allocated_at' => ['required', 'date'],
            'plan_id' => ['required', 'exists:wifi_plans,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $receiverId = $user->role === 'receiver'
            ? DB::table('receivers')->where('user_id', $user->id)->value('id')
            : $data['receiver_id'];
        abort_unless($receiverId, 422, 'Veuillez sélectionner un receveur.');
        $seller = DB::table('sellers')->where('id', $data['seller_id'])->first();
        abort_unless($seller && (int) $seller->receiver_id === (int) $receiverId && $seller->status === 'active', 422, 'Ce vendeur ne dépend pas de ce receveur ou est inactif.');

        DB::transaction(function () use ($data, $receiverId, $user): void {
            $id = DB::table('seller_allocations')->insertGetId([
                'allocation_no' => 'ATT-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4)),
                'receiver_id' => $receiverId, 'seller_id' => $data['seller_id'],
                'allocated_at' => $data['allocated_at'], 'status' => 'draft',
                'notes' => $data['notes'] ?? null, 'created_by' => $user->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('seller_allocation_lines')->insert([
                'allocation_id' => $id, 'plan_id' => $data['plan_id'], 'quantity' => $data['quantity'],
            ]);
        });

        return back()->with('success', 'Attribution enregistrée en brouillon. La validation vérifiera le stock disponible.');
    }

    public function validateAllocation(int $allocation): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'receiver'], true), 403);

        DB::transaction(function () use ($allocation, $user): void {
            $document = DB::table('seller_allocations')->where('id', $allocation)->lockForUpdate()->first();
            abort_unless($document && $document->status === 'draft', 409, 'Cette attribution ne peut plus être validée.');
            if ($user->role === 'receiver') {
                $ownReceiver = DB::table('receivers')->where('user_id', $user->id)->value('id');
                abort_unless((int) $document->receiver_id === (int) $ownReceiver, 403);
            }
            $lines = DB::table('seller_allocation_lines')->where('allocation_id', $allocation)->get();
            abort_unless($lines->isNotEmpty(), 422, 'Aucune ligne dans cette attribution.');

            foreach ($lines as $line) {
                $stock = (int) DB::table('inventory_movements')->where('owner_type', 'receiver')
                    ->where('owner_id', $document->receiver_id)->where('plan_id', $line->plan_id)
                    ->lockForUpdate()->sum('quantity');
                abort_unless($stock >= (int) $line->quantity, 422, 'Stock insuffisant pour le forfait demandé.');

                DB::table('inventory_movements')->insert([
                    ['reference' => 'OUT-'.Str::upper(Str::random(20)), 'plan_id' => $line->plan_id,
                        'owner_type' => 'receiver', 'owner_id' => $document->receiver_id,
                        'movement_type' => 'seller_allocation', 'quantity' => -$line->quantity,
                        'source_type' => 'seller_allocation', 'source_id' => $allocation,
                        'created_by' => $user->id, 'created_at' => now()],
                    ['reference' => 'SELL-'.Str::upper(Str::random(20)), 'plan_id' => $line->plan_id,
                        'owner_type' => 'seller', 'owner_id' => $document->seller_id,
                        'movement_type' => 'seller_allocation', 'quantity' => $line->quantity,
                        'source_type' => 'seller_allocation', 'source_id' => $allocation,
                        'created_by' => $user->id, 'created_at' => now()],
                ]);
            }
            DB::table('seller_allocations')->where('id', $allocation)->update([
                'status' => 'validated', 'validated_by' => $user->id,
                'validated_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Attribution validée : le stock a été transféré du receveur au vendeur.');
    }
}
