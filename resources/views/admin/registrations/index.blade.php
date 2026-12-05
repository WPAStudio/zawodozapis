@extends('layouts.app')
@section('title', 'Zawodnicy – Zawodozapis')
@section('content')
<div class="section-head"><div><p class="eyebrow">PANEL ORGANIZATORA</p><h1>Zgłoszenia zawodników</h1></div><a class="btn quiet" href="{{ route('admin.registrations.export', request()->query()) }}">Eksport CSV (wg filtrów)</a></div>
<form class="card form-grid" method="get">
    <label>Szukaj<input name="search" value="{{ request('search') }}" placeholder="Imię, nazwisko lub klub"></label>
    <label>Wydarzenie<select name="event"><option value="">Wszystkie</option>@foreach($events as $event)<option value="{{ $event->id }}" @selected((string) request('event') === (string) $event->id)>{{ $event->name }}</option>@endforeach</select></label>
    <label>Status<select name="status"><option value="">Wszystkie</option>@foreach(\App\Models\Registration::STATUS_LABELS as $key => $label)<option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>@endforeach</select></label>
    <label>Konkurencja<select name="competition"><option value="">Wszystkie</option>@foreach($competitions as $competition)<option value="{{ $competition->id }}" @selected((string) request('competition') === (string) $competition->id)>{{ $competition->name }} ({{ $competition->event?->name }})</option>@endforeach</select></label>
    <button class="btn primary">Filtruj</button>
</form>
<div class="card"><div class="table-scroll"><table>
    <thead><tr><th>#</th><th>Zawodnik</th><th>Klub</th><th>Wydarzenie</th><th>Konkurencje</th><th>Status</th><th>Zamówienie</th><th>Zapisano</th><th></th></tr></thead>
    <tbody>@forelse($registrations as $registration)
        <tr><td>{{ $registration->id }}</td><td><strong>{{ $registration->first_name }} {{ $registration->last_name }}</strong></td><td>{{ $registration->club_name ?: '—' }}</td>
            <td>{{ $registration->order->event->name }}</td>
            <td>{{ $registration->entries->map(fn ($entry) => $entry->competition->name.($entry->status === 'cancelled' ? ' (anulowany)' : ''))->implode(', ') }}</td>
            <td>{{ $registration->statusLabel() }}</td>
            <td><a href="{{ route('admin.orders.show', $registration->order) }}">{{ $registration->order->statusLabel() }}</a></td>
            <td>{{ $registration->created_at->format('d.m.Y H:i') }}</td>
            <td><a class="btn quiet" href="{{ route('admin.registrations.show', $registration) }}">Szczegóły</a></td></tr>
    @empty<tr><td colspan="9" class="muted">Brak zgłoszeń.</td></tr>@endforelse</tbody>
</table></div>{{ $registrations->links() }}</div>
@endsection
