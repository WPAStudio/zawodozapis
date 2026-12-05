@extends('layouts.app')
@section('title', 'Moje zgłoszenia – Zawodozapis')
@section('content')
<div class="auth-wrap">
    <div class="card">
        <p class="eyebrow">ZGUBIONY LINK</p>
        <h1>Moje zgłoszenia</h1>
        <p class="muted">Podaj adres e-mail użyty przy zgłoszeniu. Wyślemy na niego linki do zgłoszeń z ostatnich 12 miesięcy.</p>
        <form method="post" action="{{ route('order-links.store') }}" class="stack form-space">@csrf
            <label>E-mail<input name="email" type="email" autocomplete="email" required value="{{ old('email') }}"></label>
            <button type="submit" class="btn primary">Wyślij linki</button>
        </form>
        <p class="fine">Ze względów bezpieczeństwa linki wysyłamy wyłącznie na adres podany w zgłoszeniu.</p>
    </div>
</div>
@endsection
