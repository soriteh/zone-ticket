@extends('layouts.app')
@section('title', 'Retours de tickets')
@section('body')
<div class="shell"><aside class="sidebar"><div class="brand">ZONE<span>-TICKET</span></div><div class="tagline">DISTRIBUTION & SUIVI</div><nav class="nav">
<a href="{{ route('dashboard') }}" data-short="TB">▦ &nbsp; <span>Tableau de bord</span></a>
@if(auth()->user()->role !== 'seller')<a href="{{ route('receipts.index') }}" data-short="RC">⇩ &nbsp; <span>Réceptions</span></a><a href="{{ route('allocations.index') }}" data-short="AT">⇧ &nbsp; <span>Attributions</span></a><a href="{{ route('remittances.index') }}" data-short="VR">₲ &nbsp; <span>Versements</span></a>@endif
<a class="active" href="{{ route('returns.index') }}" data-short="RT">↩ &nbsp; <span>Retours</span></a><a href="{{ route('sales.index') }}" data-short="VT">◉ &nbsp; <span>Ventes</span></a></nav></aside>
<main class="main"><header class="topbar"><strong>Retours de tickets</strong><form method="POST" action="{{ route('logout') }}">@csrf<button class="btn">Déconnexion</button></form></header><section class="content">
<div class="eyebrow">Mouvement inverse de stock</div><h1 class="page-title">Retours vendeurs</h1><p class="muted">Le retour est d'abord enregistré en brouillon. Seule sa validation par le receveur ou l'administrateur transfère les tickets du vendeur vers le receveur.</p>
@if(session('success'))<div class="notice">{{ session('success') }}</div>@endif @if($errors->any())<div class="notice">{{ $errors->first() }}</div>@endif
<div class="panel"><h2>Enregistrer un retour</h2><form method="POST" action="{{ route('returns.store') }}" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px">@csrf
@if(auth()->user()->role !== 'seller')<label class="muted">Vendeur<select class="field" name="seller_id" required><option value="">Sélectionner</option>@foreach($sellers as $seller)<option value="{{ $seller->id }}">{{ $seller->full_name }} ({{ $seller->seller_code }})</option>@endforeach</select></label>@endif
<label class="muted">Date du retour<input class="field" type="datetime-local" name="returned_at" value="{{ now()->format('Y-m-d\\TH:i') }}" required></label>
<label class="muted">Forfait<select class="field" name="plan_id" required><option value="">Sélectionner</option>@foreach($plans as $plan)<option value="{{ $plan->id }}">{{ $plan->name }} — stock vendeur : {{ $stock[$plan->id]->quantity ?? 0 }}</option>@endforeach</select></label>
<label class="muted">Quantité<input class="field" type="number" name="quantity" min="1" required></label>
<label class="muted">Motif<input class="field" type="text" name="reason" maxlength="255" required></label><button class="btn" style="grid-column:1/-1">Enregistrer le retour</button></form></div>
<div class="panel"><h2>Historique des retours</h2><div style="overflow:auto"><table style="width:100%;border-collapse:collapse;font-size:13px"><thead><tr><th style="text-align:left;padding:12px">Référence</th><th style="text-align:left">Vendeur</th><th style="text-align:left">Date</th><th style="text-align:left">Motif</th><th>État</th><th>Action</th></tr></thead><tbody>@forelse($returns as $item)<tr style="border-top:1px solid #edf0f5"><td style="padding:12px">{{ $item->return_no }}</td><td>{{ $item->seller_name }}</td><td>{{ $item->returned_at }}</td><td>{{ $item->reason }}</td><td>{{ $item->status }}</td><td>@if($item->status === 'draft' && auth()->user()->role !== 'seller')<form method="POST" action="{{ route('returns.validate',$item->id) }}">@csrf @method('PATCH')<button class="btn">Valider</button></form>@else — @endif</td></tr>@empty<tr><td colspan="6" style="padding:14px">Aucun retour enregistré.</td></tr>@endforelse</tbody></table></div>{{ $returns->links() }}</div>
</section></main></div>
@endsection
