@extends('layouts.app')
@section('title', 'Logowanie – Zawodozapis')
@section('content')
<div class="auth-wrap">
    <div class="card">
        <p class="eyebrow">STREFA ORGANIZATORA</p>
        <h1>Zaloguj się</h1>
        <p class="muted">Panel organizatora i obsługi zawodów.</p>
        <form method="post" action="{{ route('login.store') }}" class="stack form-space">@csrf
            <label>E-mail<input name="email" type="email" autocomplete="username" required value="{{ old('email') }}"></label>
            <label>Hasło<input name="password" type="password" autocomplete="current-password" required></label>
            <button type="submit" class="btn primary">Zaloguj się</button>
        </form>
        <p class="small"><a href="{{ route('password.request') }}">Nie pamiętasz hasła?</a></p>
        <p class="fine">Konta personelu zakłada administrator. Nie ma publicznej rejestracji.</p>
    </div>
</div>
@endsection
