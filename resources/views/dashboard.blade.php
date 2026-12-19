@extends('layouts.app')
@section('title', 'Tableau de bord')
@section('body')
<div class="shell">
    <aside class="sidebar">
        <div class="brand">ZONE<span>-TICKET</span></div>
        <div class="tagline">DISTRIBUTION & SUIVI</div>
        <nav class="nav">
            <div class="nav-label">Pilotage</div>
            <a class="active" href="{{ route('dashboard') }}" data-short="TB">▦ &nbsp; <span>Tableau de bord</span></a>
            <div class="nav-label">Opérations</div>
            @if(auth()->user()->role !== 'seller')
                <a href="{{ route('receipts.index') }}" data-short="RC">⇩ &nbsp; <span>Réceptions</span></a>
                <a href="{{ route('allocations.index') }}" data-short="AT">⇧ &nbsp; <span>Attributions</span></a>
                <a href="{{ route('remittances.index') }}" data-short="VR">₲ &nbsp; <span>Versements</span></a>
            @endif
            <a href="{{ route('returns.index') }}" data-short="RT">↩ &nbsp; <span>Retours</span></a>
            <a href="{{ route('sales.index') }}" data-short="VT">◉ &nbsp; <span>Ventes</span></a>
            @if(auth()->user()->role === 'admin')
                <div class="nav-label">Administration</div>
                <a href="{{ route('accounts.index') }}" data-short="CP">♙ &nbsp; <span>Comptes & utilisateurs</span></a>
                <a href="{{ route('suppliers.index') }}" data-short="FO">▤ &nbsp; <span>Fournisseurs</span></a>
                <a href="{{ route('plans.index') }}" data-short="PF">◫ &nbsp; <span>Forfaits & tarifs</span></a>
                <a href="{{ route('commissions.index') }}" data-short="CM">％ &nbsp; <span>Commissions</span></a>
            @endif
        </nav>
    </aside>
    <main class="main">
        <header class="topbar">
            <div><strong>Vue d'ensemble</strong><br><small>Suivi des opérations de distribution</small></div>
            <div style="display:flex;align-items:center;gap:16px"><small>{{ auth()->user()->full_name }}</small><form method="POST" action="{{ route('logout') }}">@csrf<button class="btn" type="submit">Déconnexion</button></form></div>
        </header>
        <section class="content">
            <div class="eyebrow">Pilotage opérationnel</div>
            <h1 class="page-title">Tableau de bord</h1>
            <p class="muted">Indicateurs calculés à partir des opérations validées et des mouvements de stock.</p>
            <div class="grid">
                @foreach($metrics as $metric)
                    <article class="metric">
                        <div class="metric-label">{{ $metric['label'] }}</div>
                        <div class="metric-value">{{ $metric['value'] }}</div>
                        <div class="metric-hint">{{ $metric['hint'] }}</div>
                    </article>
                @endforeach
            </div>
            <div class="notice"><strong>Règle de gestion :</strong> seuls les mouvements et documents validés modifient les stocks et les montants consolidés. Zone-Ticket ne génère aucun code ni ticket WiFi.</div>
            <section class="panel">
                <h2>Cycle de distribution</h2>
                <p class="muted">Réception fournisseur → Attribution aux vendeurs → Déclaration des ventes → Retours éventuels → Versements rapprochés → Calcul des commissions.</p>
            </section>
        </section>
    </main>
</div>
@endsection
