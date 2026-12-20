@extends('layouts.app')
@section('title', 'Changer le mot de passe')
@section('body')
<div class="login-wrap">
    <form class="login-card" method="POST" action="{{ route('password.change.update') }}">
        @csrf
        <div class="brand" style="color:#10213d">ZONE<span>-TICKET</span></div>
        <h1 style="font-size:22px;margin-top:26px">Sécurisez votre compte</h1>
        <p class="muted">Vous devez remplacer votre mot de passe temporaire avant de continuer.</p>
        @if($errors->any())<div class="notice" role="alert">{{ $errors->first() }}</div>@endif
        <label for="current_password" class="muted">Mot de passe temporaire</label>
        <input class="field" id="current_password" name="current_password" type="password" required autocomplete="current-password">
        <label for="password" class="muted">Nouveau mot de passe (12 caractères minimum)</label>
        <input class="field" id="password" name="password" type="password" minlength="12" required autocomplete="new-password">
        <label for="password_confirmation" class="muted">Confirmer le nouveau mot de passe</label>
        <input class="field" id="password_confirmation" name="password_confirmation" type="password" minlength="12" required autocomplete="new-password">
        <button class="btn" style="width:100%">Enregistrer le nouveau mot de passe</button>
    </form>
</div>
@endsection
