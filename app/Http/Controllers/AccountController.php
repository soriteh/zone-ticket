<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        return view('accounts.index', [
            'receivers' => DB::table('receivers')->join('users', 'users.id', '=', 'receivers.user_id')
                ->select('receivers.*', 'users.email', 'users.status', 'users.full_name')
                ->orderBy('users.full_name')->get(),
            'sellers' => DB::table('sellers')->join('users', 'users.id', '=', 'sellers.user_id')
                ->join('receivers', 'receivers.id', '=', 'sellers.receiver_id')
                ->select('sellers.*', 'users.email', 'users.status', 'users.full_name', 'receivers.display_name as receiver_name')
                ->orderBy('users.full_name')->get(),
        ]);
    }

    public function storeReceiver(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        DB::transaction(function () use ($data): void {
            $userId = DB::table('users')->insertGetId([
                'full_name' => $data['full_name'], 'email' => Str::lower($data['email']),
                'password' => Hash::make($data['password']), 'role' => 'receiver',
                'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('receivers')->insert([
                'user_id' => $userId, 'display_name' => $data['full_name'],
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
        return back()->with('success', 'Compte receveur créé.');
    }

    public function storeSeller(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $data = $request->validate([
            'receiver_id' => ['required', 'exists:receivers,id'],
            'full_name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);
        DB::transaction(function () use ($data): void {
            $userId = DB::table('users')->insertGetId([
                'full_name' => $data['full_name'], 'email' => Str::lower($data['email']),
                'password' => Hash::make($data['password']), 'role' => 'seller',
                'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('sellers')->insert([
                'receiver_id' => $data['receiver_id'], 'user_id' => $userId,
                'seller_code' => 'VEN-'.Str::upper(Str::random(8)),
                'phone' => $data['phone'] ?? null, 'status' => 'active',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });
        return back()->with('success', 'Compte vendeur créé et rattaché au receveur.');
    }

    public function toggle(int $user): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        abort_if((int) auth()->id() === $user, 422, 'Vous ne pouvez pas désactiver votre propre compte.');
        $target = DB::table('users')->where('id', $user)->first();
        abort_unless($target && in_array($target->role, ['receiver', 'seller'], true), 404);
        DB::table('users')->where('id', $user)->update([
            'status' => $target->status === 'active' ? 'inactive' : 'active',
            'updated_at' => now(),
        ]);
        return back()->with('success', 'Statut du compte mis à jour.');
    }
}
