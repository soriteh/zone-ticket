<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        return view('suppliers.index', ['suppliers' => DB::table('suppliers')->orderBy('name')->paginate(15)]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $data = $request->validate(['name' => ['required','string','max:160'], 'phone' => ['nullable','string','max:40'], 'email' => ['nullable','email','max:190'], 'address' => ['nullable','string','max:255']]);
        DB::table('suppliers')->insert($data + ['status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('success', 'Fournisseur enregistré.');
    }

    public function update(Request $request, int $supplier): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $data = $request->validate(['name' => ['required','string','max:160'], 'phone' => ['nullable','string','max:40'], 'email' => ['nullable','email','max:190'], 'address' => ['nullable','string','max:255'], 'status' => ['required','in:active,inactive']]);
        DB::table('suppliers')->where('id', $supplier)->update($data + ['updated_at' => now()]);
        return back()->with('success', 'Fournisseur mis à jour.');
    }
}
