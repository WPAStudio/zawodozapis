@extends('layouts.app')
@section('title', 'Mój profil – Zawodozapis')
@section('content')
<div class="section-head"><div><p class="eyebrow">KONTO</p><h1>{{ $user->name }}</h1><p class="muted">{{ $user->email }} · {{ $user->roleLabel() }}</p></div></div>
<div class="split-layout">
    <div class="card">
        <h2>Uwierzytelnianie dwuskładnikowe (2FA)</h2>
        @if($user->hasTwoFactorEnabled())
            <div class="notice success">Włączone od {{ $user->two_factor_confirmed_at->format('d.m.Y H:i') }}. Pozostałe kody odzyskiwania: {{ count($user->two_factor_recovery_codes ?? []) }}.</div>
            @if($recoveryCodes)
                <div class="notice"><strong>Zapisz kody odzyskiwania w bezpiecznym miejscu.</strong> Nie zobaczysz ich ponownie. Każdy działa jeden raz.
                    <ul class="code-list">@foreach($recoveryCodes as $code)<li><code>{{ $code }}</code></li>@endforeach</ul>
                </div>
            @endif
            <form method="post" action="{{ route('profile.two-factor.recovery') }}" class="stack form-space">@csrf
                <label>Hasło<input name="password" type="password" autocomplete="current-password" required></label>
                <button class="btn quiet" type="submit">Wygeneruj nowe kody odzyskiwania</button>
            </form>
            @unless(config('zawodozapis.require_two_factor'))
                <form method="post" action="{{ route('profile.two-factor.disable') }}" class="stack form-space" onsubmit="return confirm('Wyłączyć 2FA? Konto będzie chronione tylko hasłem.')">@csrf @method('DELETE')
                    <label>Hasło<input name="password" type="password" autocomplete="current-password" required></label>
                    <button class="btn danger" type="submit">Wyłącz 2FA</button>
                </form>
            @endunless
        @elseif($setupSecret)
            <p>1. Zeskanuj kod w aplikacji uwierzytelniającej.</p>
            <div class="qr">{!! $qrCode !!}</div>
            <p class="small muted">Nie możesz zeskanować? Wpisz klucz ręcznie: <code>{{ trim(chunk_split($setupSecret, 4, ' ')) }}</code></p>
            <p>2. Wpisz kod z aplikacji, aby potwierdzić.</p>
            <form method="post" action="{{ route('profile.two-factor.confirm') }}" class="stack form-space">@csrf
                <label>Kod<input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required></label>
                <button class="btn primary" type="submit">Potwierdź i włącz</button>
            </form>
        @else
            <p>Drugi składnik chroni panel nawet po wycieku hasła. Do potwierdzenia logowania używasz kodu z aplikacji w telefonie.</p>
            @if(config('zawodozapis.require_two_factor'))<div class="notice">W tej instalacji 2FA jest obowiązkowe dla całego personelu.</div>@endif
            <form method="post" action="{{ route('profile.two-factor.start') }}">@csrf <button class="btn primary" type="submit">Włącz 2FA</button></form>
        @endif
    </div>
    <div class="card">
        <h2>Zmiana hasła</h2>
        <form method="post" action="{{ route('profile.password') }}" class="stack form-space">@csrf @method('PUT')
            <label>Obecne hasło<input name="current_password" type="password" autocomplete="current-password" required></label>
            <label>Nowe hasło <small>minimum 12 znaków</small><input name="password" type="password" autocomplete="new-password" minlength="12" required></label>
            <label>Powtórz nowe hasło<input name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required></label>
            <button class="btn primary" type="submit">Zmień hasło</button>
        </form>
        <p class="fine">Ostatnie logowanie: {{ $user->last_login_at?->format('d.m.Y H:i') ?? '—' }}</p>
    </div>
</div>
@endsection
