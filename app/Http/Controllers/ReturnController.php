<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReturnController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'super_admin', 'receiver', 'seller'], true), 403);
        $sellerId = $user->role === 'seller' ? DB::table('sellers')->where('user_id', $user->id)->value('id') : null;
        $receiverId = $user->role === 'receiver' ? DB::table('receivers')->where('user_id', $user->id)->value('id') : null;

        $sellers = DB::table('sellers')->join('users', 'users.id', '=', 'sellers.user_id')
            ->select('sellers.*', 'users.full_name')->where('sellers.status', 'active')
            ->when($receiverId, fn ($q) => $q->where('sellers.receiver_id', $receiverId))
            ->when($sellerId, fn ($q) => $q->where('sellers.id', $sellerId))->orderBy('users.full_name')->get();

        $returns = DB::table('seller_returns')->join('sellers', 'sellers.id', '=', 'seller_returns.seller_id')
            ->join('users', 'users.id', '=', 'sellers.user_id')
            ->select('seller_returns.*', 'users.full_name as seller_name')
            ->when($receiverId, fn ($q) => $q->where('seller_returns.receiver_id', $receiverId))
            ->when($sellerId, fn ($q) => $q->where('seller_returns.seller_id', $sellerId))
            ->orderByDesc('seller_returns.returned_at')->paginate(20);

        return view('returns.index', [
            'sellers' => $sellers,
            'plans' => DB::table('wifi_plans')->where('status', 'active')->orderBy('name')->get(),
            'returns' => $returns,
            'stock' => DB::table('inventory_movements')->select('plan_id', DB::raw('SUM(quantity) as quantity'))
                ->where('owner_type', 'seller')->when($sellerId, fn ($q) => $q->where('owner_id', $sellerId))
                ->groupBy('plan_id')->get()->keyBy('plan_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'receiver', 'seller'], true), 403);
        $data = $request->validate([
            'seller_id' => ['nullable', 'exists:sellers,id'],
            'returned_at' => ['required', 'date'],
            'plan_id' => ['required', 'exists:wifi_plans,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'reason' => ['required', 'string', 'max:255'],
        ]);
        $sellerId = $user->role === 'seller'
            ? DB::table('sellers')->where('user_id', $user->id)->value('id')
            : $data['seller_id'];
        $seller = DB::table('sellers')->where('id', $sellerId)->first();
        abort_unless($seller && $seller->status === 'active', 422, 'Vendeur invalide ou inactif.');
        if ($user->role === 'receiver') {
            $ownReceiver = DB::table('receivers')->where('user_id', $user->id)->value('id');
            abort_unless((int) $seller->receiver_id === (int) $ownReceiver, 403);
        }

        DB::transaction(function () use ($data, $seller, $user): void {
            $stock = (int) DB::table('inventory_movements')->where('owner_type', 'seller')
                ->where('owner_id', $seller->id)->where('plan_id', $data['plan_id'])->lockForUpdate()->sum('quantity');
            abort_unless($stock >= (int) $data['quantity'], 422, 'Stock vendeur insuffisant pour ce retour.');
            $id = DB::table('seller_returns')->insertGetId([
                'return_no' => 'RET-'.now()->format('YmdHis').'-'.Str::upper(Str::random(4)),
                'seller_id' => $seller->id, 'receiver_id' => $seller->receiver_id,
                'returned_at' => $data['returned_at'], 'reason' => $data['reason'],
                'status' => 'draft', 'created_by' => $user->id,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('seller_return_lines')->insert([
                'return_id' => $id, 'plan_id' => $data['plan_id'], 'quantity' => $data['quantity'],
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Retour enregistré en brouillon. Le stock sera transféré après validation du receveur.');
    }

    public function validateReturn(int $return): RedirectResponse
    {
        $user = auth()->user();
        abort_unless(in_array($user->role, ['admin', 'super_admin', 'receiver'], true), 403);
        DB::transaction(function () use ($return, $user): void {
            $document = DB::table('seller_returns')->where('id', $return)->lockForUpdate()->first();
            abort_unless($document && $document->status === 'draft', 409, 'Ce retour ne peut plus être validé.');
            if ($user->role === 'receiver') {
                $ownReceiver = DB::table('receivers')->where('user_id', $user->id)->value('id');
                abort_unless((int) $document->receiver_id === (int) $ownReceiver, 403);
            }
            $lines = DB::table('seller_return_lines')->where('return_id', $return)->get();
            abort_unless($lines->isNotEmpty(), 422, 'Aucune ligne de retour.');
            foreach ($lines as $line) {
                $stock = (int) DB::table('inventory_movements')->where('owner_type', 'seller')
                    ->where('owner_id', $document->seller_id)->where('plan_id', $line->plan_id)
                    ->lockForUpdate()->sum('quantity');
                abort_unless($stock >= (int) $line->quantity, 422, 'Le stock vendeur a changé. Retour impossible.');
                DB::table('inventory_movements')->insert([
                    ['reference' => 'ROUT-'.Str::upper(Str::random(20)), 'plan_id' => $line->plan_id,
                        'owner_type' => 'seller', 'owner_id' => $document->seller_id,
                        'movement_type' => 'seller_return', 'quantity' => -$line->quantity,
                        'source_type' => 'seller_return', 'source_id' => $return,
                        'created_by' => $user->id, 'created_at' => now()],
                    ['reference' => 'RIN-'.Str::upper(Str::random(20)), 'plan_id' => $line->plan_id,
                        'owner_type' => 'receiver', 'owner_id' => $document->receiver_id,
                        'movement_type' => 'seller_return', 'quantity' => $line->quantity,
                        'source_type' => 'seller_return', 'source_id' => $return,
                        'created_by' => $user->id, 'created_at' => now()],
                ]);
            }
            DB::table('seller_returns')->where('id', $return)->update([
                'status' => 'validated', 'validated_by' => $user->id,
                'validated_at' => now(), 'updated_at' => now(),
            ]);
        });
        return back()->with('success', 'Retour validé : le stock a été transféré du vendeur au receveur.');
    }
}
