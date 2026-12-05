@extends('layouts.app')
@section('title', 'Zamówienia – Zawodozapis')
@section('content')
<div class="section-head"><div><p class="eyebrow">PANEL ORGANIZATORA</p><h1>Zamówienia i płatności</h1></div><a href="{{ route('admin.dashboard') }}">← Panel</a></div>
<form class="card form-grid" method="get">
    <label>Szukaj<input name="search" value="{{ request('search') }}" placeholder="Płatnik, e-mail, nazwisko, nr"></label>
    <label>Wydarzenie<select name="event"><option value="">Wszystkie</option>@foreach($events as $event)<option value="{{ $event->id }}" @selected((string) request('event') === (string) $event->id)>{{ $event->name }}</option>@endforeach</select></label>
    <label>Status<select name="status"><option value="">Wszystkie</option>@foreach(\App\Models\RegistrationOrder::STATUS_LABELS as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach</select></label>
    <button class="btn primary">Filtruj</button>
</form>
<div class="card">
    @forelse($orders as $order)
        <div class="list-row responsive-row">
            <div><strong>{{ $order->payer_name }}</strong>
                <p class="muted small">{{ $order->event->name }} · {{ $order->created_at->format('d.m.Y H:i') }} · {{ $order->payer_email }}</p>
                <p class="muted small">{{ $order->registrations->map(fn ($r) => $r->first_name.' '.$r->last_name)->join(', ') }}</p></div>
            <div class="right-text"><strong>{{ number_format($order->total_minor / 100, 2, ',', ' ') }} zł</strong>
                <span class="pill status-{{ $order->status }}">{{ $order->statusLabel() }}</span>
                <a class="btn quiet" href="{{ route('admin.orders.show', $order) }}">Szczegóły</a></div>
        </div>
    @empty<p class="muted">Brak zamówień.</p>@endforelse
    {{ $orders->links() }}
</div>
@endsection
