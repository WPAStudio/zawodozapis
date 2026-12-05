@extends('layouts.app')
@section('title', 'Panel – Zawodozapis')
@section('content')
<div class="section-head"><div><p class="eyebrow">PANEL ORGANIZATORA</p><h1>Przegląd systemu</h1></div>@can('admin')<a class="btn primary" href="{{ route('admin.events.create') }}">+ Nowe zawody</a>@endcan</div>
<nav class="tabs">
    @can('admin')<a href="{{ route('admin.events.index') }}">Wydarzenia</a>@endcan
    <a href="{{ route('admin.orders.index') }}">Zamówienia</a>
    <a href="{{ route('admin.orders.index', ['status' => 'pending_payment']) }}">Oczekujące wpłaty</a>
    <a href="{{ route('admin.orders.index', ['status' => 'requires_intervention']) }}">Do wyjaśnienia</a>
</nav>
@if($interventionCount)<div class="notice error"><strong>{{ $interventionCount }}</strong> zamówień wymaga interwencji (np. spóźniona płatność online). <a href="{{ route('admin.orders.index', ['status' => 'requires_intervention']) }}">Sprawdź →</a></div>@endif
@if($refundMinor)<div class="notice">Do ręcznego zwrotu po anulowanych startach: <strong>{{ number_format($refundMinor / 100, 2, ',', ' ') }} zł</strong>.</div>@endif
@can('admin')@if($setupWarnings)<div class="notice"><strong>Przed uruchomieniem publicznych zapisów:</strong><ul>@foreach($setupWarnings as $warning)<li>{!! $warning !!}</li>@endforeach</ul></div>@endif @endcan
<div class="stats">
    <div class="card stat"><small>Wydarzenia</small><strong>{{ $eventsCount }}</strong></div>
    <div class="card stat"><small>Potwierdzone starty</small><strong>{{ $registrationsCount }}</strong></div>
    <div class="card stat"><small>Oczekujące zamówienia</small><strong>{{ $pendingCount }}</strong></div>
    <div class="card stat"><small>Potwierdzone wpłaty</small><strong>{{ number_format($paidMinor / 100, 2, ',', ' ') }} zł</strong></div>
</div>
<div class="card"><h2>Wydarzenia</h2>
    @forelse($events as $event)
        <div class="list-row responsive-row"><div><strong>{{ $event->name }}</strong><p class="muted small">{{ $event->starts_at->format('d.m.Y H:i') }} · {{ $event->status === 'published' ? 'Opublikowane' : 'Szkic' }} · {{ $event->registrations_count }} zawodników · {{ $event->pending_orders_count }} oczekujących wpłat</p></div>
            <div class="actions"><a class="btn quiet" href="{{ route('admin.events.stats', $event) }}">Statystyki</a><a class="btn quiet" href="{{ route('admin.events.start-list', $event) }}">Lista startowa</a><a class="btn quiet" href="{{ route('admin.events.waitlist', $event) }}">Rezerwowa</a>@can('admin')<a class="btn quiet" href="{{ route('admin.competitions.index', $event) }}">Konkurencje</a>@endcan</div></div>
    @empty <p class="muted">Brak wydarzeń.@can('admin') Utwórz pierwsze zawody.@endcan</p> @endforelse
</div>
@endsection
