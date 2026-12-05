@extends('layouts.app')
@section('title', 'Ustaw hasło – Zawodozapis')
@section('content')
<div class="auth-wrap">
    <div class="card">
        <p class="eyebrow">STREFA ORGANIZATORA</p>
        <h1>Ustaw nowe hasło</h1>
        <form method="post" action="{{ route('password.update') }}" class="stack form-space">@csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label>E-mail<input name="email" type="email" autocomplete="username" required value="{{ old('email', $email) }}"></label>
            <label>Nowe hasło <small>minimum 12 znaków</small><input name="password" type="password" autocomplete="new-password" minlength="12" required></label>
            <label>Powtórz hasło<input name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required></label>
            <button type="submit" class="btn primary">Zapisz hasło</button>
        </form>
    </div>
</div>
@endsection
