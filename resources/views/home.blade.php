@extends('layouts.app')
@section('title', 'Accueil')
@section('body')
<style>
    .public-page{background:#f5f8fc;color:#14243d;min-height:100vh}
    .public-nav{height:76px;display:flex;align-items:center;justify-content:space-between;padding:0 clamp(20px,6vw,90px);background:#fff;border-bottom:1px solid #e8edf4}
    .public-nav .brand{margin:0;color:#10213d}.public-links{display:flex;align-items:center;gap:26px}.public-links a{font-size:13px;color:#52627a;text-decoration:none;font-weight:650}.public-links a:hover{color:#075bb8}
    .hero{padding:90px clamp(22px,8vw,120px) 84px;background:radial-gradient(circle at 80% 20%,#dcecff 0,transparent 32%),linear-gradient(135deg,#f7faff,#edf4fc);display:grid;grid-template-columns:1.15fr .85fr;align-items:center;gap:55px}
    .hero h1{font-size:clamp(38px,5vw,64px);line-height:1.06;letter-spacing:-2px;margin:16px 0 20px;color:#10213d;max-width:760px}.hero h1 span{color:#075bb8}.hero p{font-size:16px;line-height:1.8;color:#65748b;max-width:610px}.hero-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:28px}.hero-btn{display:inline-flex;align-items:center;justify-content:center;padding:14px 20px;border-radius:9px;text-decoration:none;font-size:13px;font-weight:750}.hero-btn.primary{background:#075bb8;color:#fff;box-shadow:0 10px 24px #075bb82b}.hero-btn.secondary{background:#fff;color:#17345a;border:1px solid #dce5f0}
    .hero-visual{background:#10213d;border-radius:22px;padding:28px;color:#fff;box-shadow:0 25px 65px #10213d25;position:relative;overflow:hidden}.hero-visual:after{content:'';position:absolute;width:240px;height:240px;border:1px solid #ffffff18;border-radius:50%;right:-85px;top:-95px;box-shadow:0 0 0 30px #ffffff08,0 0 0 60px #ffffff05}.visual-top{font-size:11px;color:#a9bad4;letter-spacing:1.4px;text-transform:uppercase}.visual-title{font-size:22px;font-weight:750;margin:14px 0 24px}.flow-step{display:flex;align-items:center;gap:13px;padding:13px;margin:9px 0;background:#ffffff0d;border:1px solid #ffffff12;border-radius:11px}.flow-number{width:32px;height:32px;display:grid;place-items:center;background:#ff8615;color:#fff;border-radius:9px;font-weight:800;font-size:12px}.flow-step strong{font-size:13px;display:block}.flow-step small{font-size:11px;color:#a9bad4}
    .section{padding:72px clamp(22px,8vw,120px)}.section.white{background:#fff}.section-head{text-align:center;max-width:700px;margin:0 auto 34px}.section-head h2{font-size:30px;color:#10213d;margin:8px 0 12px}.section-head p{color:#748198;font-size:14px;line-height:1.7}.feature-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:17px}.feature{padding:23px;background:#fff;border:1px solid #e7edf5;border-radius:14px}.feature-icon{width:42px;height:42px;display:grid;place-items:center;background:#eaf3ff;color:#075bb8;border-radius:11px;font-size:19px;font-weight:800}.feature h3{font-size:15px;margin:17px 0 8px}.feature p{font-size:12px;color:#77849a;line-height:1.7;margin:0}.process-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.process{padding:19px;border-left:3px solid #ff8615;background:#f6f8fb;border-radius:0 10px 10px 0}.process b{font-size:12px;color:#075bb8}.process h3{font-size:14px;margin:8px 0}.process p{font-size:11px;line-height:1.6;color:#748198;margin:0}.public-footer{background:#10213d;color:#b6c4d8;padding:30px clamp(22px,8vw,120px);display:flex;justify-content:space-between;gap:15px;flex-wrap:wrap;font-size:11px}.public-footer strong{color:#fff}
    @media(max-width:850px){.hero{grid-template-columns:1fr;padding-top:65px}.hero-visual{max-width:600px}.feature-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.process-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.public-links{gap:14px}}
    @media(max-width:560px){.public-nav{height:66px}.public-links a:not(.hero-btn){display:none}.hero{padding:54px 20px}.hero h1{letter-spacing:-1px}.hero-visual{padding:20px}.section{padding:55px 20px}.feature-grid,.process-grid{grid-template-columns:1fr}.section-head h2{font-size:25px}.public-footer{display:block;line-height:2}}
</style>
<div class="public-page">
    <header class="public-nav">
        <div class="brand">ZONE<span>-TICKET</span></div>
        <nav class="public-links" aria-label="Navigation principale">
            <a href="#fonctionnalites">Fonctionnalités</a><a href="#fonctionnement">Fonctionnement</a>
            <a class="hero-btn primary" href="{{ route('login') }}">Accéder à l'application</a>
        </nav>
    </header>
    <main>
        <section class="hero">
            <div>
                <div class="eyebrow">Gestion intelligente de distribution</div>
                <h1>Maîtrisez toute votre <span>distribution WiFi.</span></h1>
                <p>Zone-Ticket centralise le suivi des tickets WiFi physiques, depuis la réception des lots jusqu'aux ventes, versements, retours et commissions. Une visibilité claire pour l'administrateur, les receveurs et les vendeurs.</p>
                <div class="hero-actions"><a class="hero-btn primary" href="{{ route('login') }}">Se connecter à Zone-Ticket →</a><a class="hero-btn secondary" href="#fonctionnement">Découvrir le fonctionnement</a></div>
            </div>
            <div class="hero-visual">
                <div class="visual-top">Zone-Ticket · Gestion opérationnelle</div>
                <div class="visual-title">Un circuit de distribution maîtrisé</div>
                <div class="flow-step"><div class="flow-number">01</div><div><strong>Réception des tickets</strong><small>Suivi des lots reçus du fournisseur</small></div></div>
                <div class="flow-step"><div class="flow-number">02</div><div><strong>Attribution aux vendeurs</strong><small>Transfert et contrôle des quantités</small></div></div>
                <div class="flow-step"><div class="flow-number">03</div><div><strong>Ventes & versements</strong><small>Déclarations et paiements partiels</small></div></div>
                <div class="flow-step"><div class="flow-number">04</div><div><strong>Commissions & rapports</strong><small>Calculs distincts et suivi financier</small></div></div>
            </div>
        </section>
        <section class="section white" id="fonctionnalites">
            <div class="section-head"><div class="eyebrow">Une plateforme centralisée</div><h2>Les opérations essentielles, au même endroit</h2><p>Un espace de travail organisé par rôle, avec des opérations tracées et des stocks mis à jour uniquement après validation.</p></div>
            <div class="feature-grid">
                <article class="feature"><div class="feature-icon">▤</div><h3>Gestion des fournisseurs</h3><p>Enregistrez les fournisseurs, les réceptions et les lots remis aux receveurs.</p></article>
                <article class="feature"><div class="feature-icon">⇧</div><h3>Attributions & stocks</h3><p>Suivez les quantités confiées à chaque vendeur et les stocks disponibles.</p></article>
                <article class="feature"><div class="feature-icon">◉</div><h3>Déclarations des ventes</h3><p>Centralisez les ventes déclarées et leur validation par le receveur.</p></article>
                <article class="feature"><div class="feature-icon">₲</div><h3>Versements partiels</h3><p>Rapprochez les paiements des ventes et suivez les soldes restant dus.</p></article>
                <article class="feature"><div class="feature-icon">％</div><h3>Commissions distinctes</h3><p>Calculez séparément les commissions des vendeurs et des receveurs.</p></article>
                <article class="feature"><div class="feature-icon">↩</div><h3>Retours des invendus</h3><p>Réintégrez les tickets invendus après contrôle et validation du retour.</p></article>
            </div>
        </section>
        <section class="section" id="fonctionnement">
            <div class="section-head"><div class="eyebrow">Traçabilité de bout en bout</div><h2>Comment fonctionne Zone-Ticket ?</h2><p>Chaque étape est enregistrée dans un circuit cohérent afin de conserver un historique fiable des quantités et des paiements.</p></div>
            <div class="process-grid">
                <article class="process"><b>ÉTAPE 01</b><h3>Fournisseur → Receveur</h3><p>Le lot est enregistré puis validé pour créditer le stock du receveur.</p></article>
                <article class="process"><b>ÉTAPE 02</b><h3>Receveur → Vendeur</h3><p>Les quantités sont attribuées et débitées du stock du receveur.</p></article>
                <article class="process"><b>ÉTAPE 03</b><h3>Ventes & règlements</h3><p>Les ventes sont déclarées, validées et rapprochées des versements.</p></article>
                <article class="process"><b>ÉTAPE 04</b><h3>Commissions & bilan</h3><p>Les commissions sont calculées selon les règles propres à chaque bénéficiaire.</p></article>
            </div>
        </section>
    </main>
    <footer class="public-footer"><div><strong>ZONE-TICKET</strong> — Distribution & suivi des tickets WiFi physiques</div><div>© {{ date('Y') }} Zone-Ticket. Tous droits réservés.</div></footer>
</div>
@endsection
