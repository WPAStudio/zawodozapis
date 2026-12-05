@extends('layouts.app')
@section('title', 'Twoje zgłoszenie – Zawodozapis')
@section('content')
<div class="order-wrap"><p class="eyebrow">POTWIERDZENIE PRZYJĘCIA ZGŁOSZENIA</p><h1>Twoje zgłoszenie</h1>
@if($order->status === 'paid')<div class="notice success"><strong>Zgłoszenie potwierdzone.</strong> Starty zostały zatwierdzone (opłacone lub bezpłatne).</div>
@elseif($order->status === 'pending_payment')<div class="notice"><strong>Oczekujemy na wpłatę.</strong> Miejsca są zarezerwowane do {{ $order->expires_at?->format('d.m.Y H:i') }}.</div>
@else<div class="notice error">Status: {{ $order->statusLabel() }}. W sprawie zgłoszenia skontaktuj się z organizatorem.</div>@endif
<div class="card"><h2>{{ $order->event->name }}</h2><p class="muted">{{ $order->event->starts_at->format('d.m.Y H:i') }} · {{ $order->event->location_name }}</p>
    <p class="small muted">Identyfikator zamówienia: {{ $order->public_id }}</p>
    @foreach($order->registrations as $registration)
    <div class="list-row"><div><strong>{{ $registration->first_name }} {{ $registration->last_name }}</strong><p class="muted small">{{ $registration->club_name }}</p>@foreach($registration->entries as $entry)<p class="muted small">{{ $entry->competition->name }}@if($entry->startSlot) · start {{ $entry->startSlot->starts_at->format('d.m H:i') }}@endif @if($entry->status === 'cancelled')<s>anulowany</s>@endif</p>@endforeach</div><span class="pill">{{ $registration->statusLabel() }}</span></div>
    @endforeach
    <div class="total"><span>Razem</span><strong>{{ number_format($order->total_minor/100,2,',',' ') }} zł</strong></div>
</div>
@if($order->status === 'pending_payment')
@if(\App\Models\PaymentSetting::where('provider', 'przelewy24')->where('enabled', true)->exists())
<div class="card"><h2>Zapłać online</h2><p>Bezpieczna płatność przez Przelewy24.</p><a class="btn primary" href="{{ URL::temporarySignedRoute('payments.start', now()->addHours(2), ['order' => $order->public_id]) }}">Zapłać przez Przelewy24</a></div>
@endif
@if(\App\Models\PaymentSetting::where('provider', 'paynow')->where('enabled', true)->exists())
<div class="card"><h2>Zapłać online</h2><p>Bezpieczna płatność przez Paynow.</p><a class="btn primary" href="{{ URL::temporarySignedRoute('payments.start.provider', now()->addHours(2), ['order' => $order->public_id, 'provider' => 'paynow']) }}">Zapłać przez Paynow</a></div>
@endif
@if(\App\Models\PaymentSetting::where('provider', 'autopay')->where('enabled', true)->exists())
<div class="card"><h2>Zapłać online</h2><p>Bezpieczna płatność przez Autopay.</p><a class="btn primary" href="{{ URL::temporarySignedRoute('payments.start.provider', now()->addHours(2), ['order' => $order->public_id, 'provider' => 'autopay']) }}">Zapłać przez Autopay</a></div>
@endif
<div class="card"><h2>Dane do przelewu</h2>
@if(config('zawodozapis.bank_account'))
    <p>Odbiorca: <strong>{{ config('zawodozapis.organizer_name') }}</strong></p>
    <p>Bank: <strong>{{ config('zawodozapis.bank_name') }}</strong></p>
    <p>Numer rachunku: <strong>{{ config('zawodozapis.bank_account') }}</strong></p>
    <p>Tytuł przelewu: <strong>Zawody {{ $order->public_id }}</strong></p>
@else
    <div class="notice error">Organizator nie skonfigurował jeszcze rachunku bankowego. Nie wykonuj przelewu, dopóki nie uzyskasz danych od organizatora.</div>
@endif
</div>
@endif
@if($order->consents->isNotEmpty())
<div class="card"><h3>Zaakceptowane dokumenty</h3>
@foreach($order->consents as $consent)
    <p class="small">{{ $consent->accepted ? '✔' : '✘' }} {{ $consent->document_title }} (wersja {{ $consent->document_version }}) — {{ $consent->decided_at->format('d.m.Y H:i') }}</p>
@endforeach
<p class="fine">Aby wycofać zgodę dobrowolną lub skorzystać z praw z RODO, skontaktuj się z organizatorem: {{ config('zawodozapis.organizer_name') }}.</p></div>
@endif
<p class="muted small">Zapisz link do tej strony. Zgubiony link możesz odzyskać na stronie <a href="{{ route('order-links.create') }}">Moje zgłoszenia</a>. Link jest prywatny i umożliwia dostęp do danych zgłoszenia. Kopię otrzymasz również pocztą e-mail, jeżeli wysyłka jest skonfigurowana.</p>
</div>
@endsection
