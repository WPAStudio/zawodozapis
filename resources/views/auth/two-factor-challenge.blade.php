@extends('layouts.app')
@section('title', 'Weryfikacja dwuskładnikowa – Zawodozapis')
@section('content')
<div class="auth-wrap">
    <div class="card">
        <p class="eyebrow">KROK 2 Z 2</p>
        <h1>Kod z aplikacji</h1>
        <p class="muted">Wpisz 6-cyfrowy kod z aplikacji uwierzytelniającej (np. Google Authenticator, Aegis, 1Password).</p>
        <form method="post" action="{{ route('two-factor.verify') }}" class="stack form-space">@csrf
            <label>Kod<input name="code" inputmode="numeric" pattern="[0-9 ]*" autocomplete="one-time-code" maxlength="7" autofocus></label>
            <button type="submit" class="btn primary">Zweryfikuj</button>
        </form>
        <details class="competition-details">
            <summary><span>Nie masz dostępu do telefonu?</span></summary>
            <form method="post" action="{{ route('two-factor.verify') }}" class="stack form-space detail-body">@csrf
                <label>Kod odzyskiwania<input name="recovery_code" autocomplete="off" maxlength="40" placeholder="xxxxx-xxxxx"></label>
                <button type="submit" class="btn quiet">Użyj kodu odzyskiwania</button>
                <p class="fine">Każdy kod odzyskiwania działa tylko raz.</p>
            </form>
        </details>
    </div>
</div>
@endsection
