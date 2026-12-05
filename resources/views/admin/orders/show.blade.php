@extends('layouts.app')
@section('title', 'Zamówienie – Zawodozapis')
@php $money = fn ($minor) => number_format($minor / 100, 2, ',', ' ').' zł'; @endphp
@section('content')
<div class="section-head"><div><p class="eyebrow">ZAMÓWIENIE {{ $order->public_id }}</p><h1>{{ $order->payer_name }}</h1>
    <p class="muted">{{ $order->event->name }} · złożone {{ $order->created_at->format('d.m.Y H:i') }} · <span class="pill status-{{ $order->status }}">{{ $order->statusLabel() }}</span>@if($order->anonymized_at) · zanonimizowane {{ $order->anonymized_at->format('d.m.Y') }}@endif</p></div>
    <a href="{{ route('admin.orders.index') }}">← Zamówienia</a></div>

<div class="card actions">
    @if($order->status === 'pending_payment' && $order->expires_at?->isFuture())
        <form action="{{ route('admin.orders.confirm', $order) }}" method="post" onsubmit="return confirm('Czy wpłata {{ $money($order->total_minor) }} rzeczywiście wpłynęła na konto organizatora?')">@csrf<button type="submit" class="btn primary">Potwierdź wpłatę</button></form>
        <form action="{{ route('admin.orders.cancel', $order) }}" method="post" onsubmit="return confirm('Anulować całe nieopłacone zamówienie?')">@csrf<button type="submit" class="btn danger">Anuluj zamówienie</button></form>
    @endif
    @unless($order->anonymized_at)
        <form action="{{ route('admin.orders.resend', $order) }}" method="post">@csrf<button type="submit" class="btn quiet">Wyślij ponownie link do {{ $order->payer_email }}</button></form>
    @endunless
</div>

<div class="split-layout">
<div>
    <div class="card"><h2>Zawodnicy i starty</h2>
        @foreach($order->registrations as $registration)
            <h3><a href="{{ route('admin.registrations.show', $registration) }}">{{ $registration->first_name }} {{ $registration->last_name }}</a> <small class="muted">{{ $registration->club_name }} · {{ $registration->statusLabel() }}</small></h3>
            @foreach($registration->entries as $entry)
                <div class="list-row responsive-row">
                    <div><strong>{{ $entry->competition->name }}</strong>
                        <p class="muted small">{{ $entry->startSlot ? 'Start '.$entry->startSlot->starts_at->format('d.m H:i').' · ' : '' }}{{ $entry->statusLabel() }} · {{ $money($entry->price_minor) }}
                        @if($entry->status === 'cancelled') · {{ $entry->cancelled_at?->format('d.m.Y H:i') }}: {{ $entry->cancel_reason }}@if($entry->refund_due_minor) · <strong>do zwrotu {{ $money($entry->refund_due_minor) }}</strong>@endif @endif</p></div>
                    @if(($order->status === 'pending_payment' && $entry->status === 'held') || ($order->status === 'paid' && $entry->status === 'confirmed'))
                        <form method="post" action="{{ route('admin.orders.entries.cancel', [$order, $entry]) }}" class="actions" onsubmit="return confirm('{{ $order->status === 'paid' ? 'Anulować opłacony start? Miejsce zostanie zwolnione, a kwota oznaczona do ręcznego zwrotu.' : 'Anulować start? Kwota zamówienia zostanie zmniejszona.' }}')">@csrf
                            <input name="reason" required maxlength="150" placeholder="Powód anulowania"><button class="btn danger" type="submit">Anuluj start</button></form>
                    @endif
                </div>
            @endforeach
        @endforeach
        <div class="total"><span>Do zapłaty / zapłacono</span><strong>{{ $money($order->total_minor) }}</strong></div>
        @php $refund = $order->registrations->flatMap->entries->sum('refund_due_minor'); @endphp
        @if($refund)<p class="notice">Kwota do ręcznego zwrotu: <strong>{{ $money($refund) }}</strong>. Wykonaj zwrot przelewem lub w panelu operatora płatności.</p>@endif
    </div>

    <div class="card"><h2>Historia</h2>
        @foreach($order->statusHistory as $h)
            <p class="small"><strong>{{ $h->created_at->format('d.m.Y H:i') }}</strong> · {{ \App\Models\RegistrationOrder::STATUS_LABELS[$h->to_status] ?? $h->to_status }} · {{ $h->note }} <span class="muted">{{ $h->user?->name ? '— '.$h->user->name : '' }}</span></p>
        @endforeach
    </div>
</div>
<div>
    <div class="card"><h2>Płatnik</h2>
        <p>{{ $order->payer_name }}<br>{{ $order->payer_email }}<br>{{ $order->payer_phone }}</p>
        @foreach($order->answers->where('scope', 'payer') as $answer)<p class="small"><strong>{{ $answer->field_label }}:</strong> {{ $answer->value }}</p>@endforeach
        @if($order->status === 'pending_payment')<p class="small muted">Rezerwacja ważna do {{ $order->expires_at?->format('d.m.Y H:i') }}. Tytuł przelewu: Zawody {{ $order->public_id }}</p>@endif
    </div>
    <div class="card"><h2>Płatności online</h2>
        @forelse($order->payments as $payment)
            <p class="small"><a href="{{ route('admin.payments.show', $payment) }}">{{ $payment->provider }}</a> · {{ $payment->status }} · {{ $money($payment->amount_minor) }} · {{ $payment->created_at->format('d.m.Y H:i') }}</p>
        @empty<p class="muted small">Brak prób płatności online.</p>@endforelse
    </div>
    <div class="card"><h2>Zgody i dokumenty</h2>
        @forelse($order->consents as $consent)
            <p class="small">{{ $consent->accepted ? '✔' : '✘' }} {{ $consent->document_title }} v{{ $consent->document_version }}<br><span class="muted">{{ $consent->decided_at->format('d.m.Y H:i') }} · IP {{ $consent->ip_address ?? '—' }} · <code>{{ substr($consent->content_hash, 0, 12) }}</code></span></p>
        @empty<p class="muted small">Zamówienie złożone bez opublikowanych dokumentów.</p>@endforelse
    </div>
    @can('admin')
        @if(! $order->anonymized_at && ! in_array($order->status, \App\Services\AnonymizationService::BLOCKING_STATUSES, true))
            <div class="card"><h2>RODO</h2><p class="small">Anonimizacja usuwa dane osobowe (płatnik, zawodnicy, odpowiedzi, IP), zachowując kwoty i statusy. Operacji nie można cofnąć.</p>
                <form method="post" action="{{ route('admin.orders.anonymize', $order) }}" class="stack">@csrf
                    <label>Wpisz ANONIMIZUJ<input name="confirm" required autocomplete="off"></label><button class="btn danger" type="submit">Anonimizuj dane</button></form></div>
        @endif
    @endcan
</div>
</div>
@endsection
