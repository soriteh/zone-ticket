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
            <a href="#" data-short="FO">▤ &nbsp; <span>Fournisseurs</span></a>
            <a href="#" data-short="RC">⇩ &nbsp; <span>Réceptions</span></a>
            <a href="#" data-short="VD">⇄ &nbsp; <span>Vendeurs & attributions</span></a>
            <a href="#" data-short="VE">▣ &nbsp; <span>Ventes</span></a>
            <a href="#" data-short="VS">↗ &nbsp; <span>Versements</span></a>
            <div class="nav-label">Gestion</div>
            <a href="#" data-short="PF">◫ &nbsp; <span>Forfaits & tarifs</span></a>
            <a href="#" data-short="CM">％ &nbsp; <span>Commissions</span></a>
            <a href="#" data-short="RP">▥ &nbsp; <span>Rapports</span></a>
            <a href="#" data-short="AU">⌕ &nbsp; <span>Journal d'audit</span></a>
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
            <p class="muted">Indicateurs consolidés des réceptions, attributions, ventes et encaissements.</p>
            <div class="grid">
                @foreach($metrics as $metric)
                    <article class="metric">
                        <div class="metric-label">{{ $metric['label'] }}</div>
                        <div class="metric-value">{{ $metric['value'] }}</div>
                        <div class="metric-hint">{{ $metric['hint'] }}</div>
                    </article>
                @endforeach
            </div>
            <div class="notice"><strong>Important :</strong> les valeurs sont des indicateurs de présentation tant que les modules opérationnels et leur connexion à la base de données ne sont pas activés. Zone-Ticket ne génère aucun code ni ticket WiFi.</div>
            <section class="panel">
                <h2>Cycle de distribution</h2>
                <p class="muted">Réception fournisseur → Attribution aux vendeurs → Déclaration des ventes → Versements rapprochés → Calcul des commissions.</p>
            </section>
        </section>
    </main>
</div>
@endsection
