@extends('layouts.app')
@section('title', 'Reset hasła – Zawodozapis')
@section('content')
<div class="auth-wrap">
    <div class="card">
        <p class="eyebrow">STREFA ORGANIZATORA</p>
        <h1>Nie pamiętasz hasła?</h1>
        <p class="muted">Podaj adres e-mail konta. Wyślemy link do ustawienia nowego hasła.</p>
        <form method="post" action="{{ route('password.email') }}" class="stack form-space">@csrf
            <label>E-mail<input name="email" type="email" autocomplete="username" required value="{{ old('email') }}"></label>
            <button type="submit" class="btn primary">Wyślij link</button>
        </form>
        <p class="small"><a href="{{ route('login') }}">← Wróć do logowania</a></p>
    </div>
</div>
@endsection
