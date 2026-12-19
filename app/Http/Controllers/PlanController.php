<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        return view('plans.index', ['plans' => DB::table('wifi_plans')->orderBy('name')->paginate(15)]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $data = $request->validate(['code' => ['required','string','max:50','unique:wifi_plans,code'], 'name' => ['required','string','max:120'], 'duration_label' => ['nullable','string','max:80'], 'sale_price' => ['required','numeric','min:0'], 'currency' => ['required','in:GNF']]);
        DB::table('wifi_plans')->insert($data + ['status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        return back()->with('success', 'Forfait enregistré.');
    }

    public function update(Request $request, int $plan): RedirectResponse
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $data = $request->validate(['name' => ['required','string','max:120'], 'duration_label' => ['nullable','string','max:80'], 'sale_price' => ['required','numeric','min:0'], 'status' => ['required','in:active,inactive']]);
        DB::table('wifi_plans')->where('id', $plan)->update($data + ['updated_at' => now()]);
        return back()->with('success', 'Forfait mis à jour.');
    }
}
