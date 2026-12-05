@extends('layouts.app')
@section('title', 'Powrót z płatności – Zawodozapis')
@section('content')
<div class="card">
    <h1>Oczekiwanie na potwierdzenie płatności</h1>
    <p>Powrót z operatora nie oznacza jeszcze zaksięgowania wpłaty. Poczekaj na potwierdzenie płatności.</p>
    @if($orderUrl)
        <a class="btn primary" href="{{ $orderUrl }}">Wróć do zgłoszenia</a>
    @else
        <p>Aby sprawdzić zgłoszenie, otwórz prywatny link otrzymany po zapisie lub w wiadomości e-mail. Jeśli link wygasł, skontaktuj się z organizatorem.</p>
    @endif
</div>
@endsection
