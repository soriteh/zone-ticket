@extends('layouts.app')
@section('title', 'Connexion')
@section('body')
<div class="login-wrap">
    <form class="login-card" method="POST" action="{{ route('login.store') }}">
        @csrf
        <div class="brand" style="color:#10213d">ZONE<span>-TICKET</span></div>
        <p class="muted">Gestion de distribution WiFi physique</p>
        <h1 style="font-size:22px;margin-top:30px">Connexion</h1>
        @if($errors->any())<div class="notice" role="alert">{{ $errors->first() }}</div>@endif
        <label for="email" class="muted">Adresse e-mail</label>
        <input class="field" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        <label for="password" class="muted">Mot de passe</label>
        <input class="field" id="password" name="password" type="password" required autocomplete="current-password">
        <label class="muted" style="display:flex;align-items:center;gap:8px;margin:12px 0 20px"><input type="checkbox" name="remember" value="1"> Se souvenir de moi</label>
        <button class="btn" style="width:100%">Se connecter</button>
    </form>
</div>
@endsection
