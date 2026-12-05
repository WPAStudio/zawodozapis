@extends('layouts.app')
@section('title', 'Statystyki – '.$event->name)
@php $money = fn ($minor) => number_format($minor / 100, 2, ',', ' ').' zł'; @endphp
@section('content')
<div class="section-head"><div><p class="eyebrow">STATYSTYKI</p><h1>{{ $event->name }}</h1><p class="muted">{{ $event->starts_at->format('d.m.Y H:i') }} · {{ $event->location_name }}</p></div>
    <div class="actions"><a class="btn quiet" href="{{ route('admin.events.start-list', $event) }}">Lista startowa</a><a class="btn quiet" href="{{ route('admin.events.waitlist', $event) }}">Lista rezerwowa</a><a class="btn quiet" href="{{ route('admin.orders.index', ['event' => $event->id]) }}">Zamówienia</a></div></div>
<div class="stats">
    <div class="card stat"><small>Zawodnicy</small><strong>{{ $stats['participants'] }}</strong>@if($event->capacity)<small>z {{ $event->capacity }}</small>@endif</div>
    <div class="card stat"><small>Starty potwierdzone</small><strong>{{ $stats['totals']['confirmed'] }}</strong><small>+ {{ $stats['totals']['held'] }} rezerwacji</small></div>
    <div class="card stat"><small>Wpływy potwierdzone</small><strong>{{ $money($stats['totals']['paid_minor']) }}</strong></div>
    <div class="card stat"><small>Oczekujące</small><strong>{{ $money($stats['totals']['pending_minor']) }}</strong>@if($stats['totals']['refund_minor'])<small>do zwrotu: {{ $money($stats['totals']['refund_minor']) }}</small>@endif</div>
</div>
<div class="card"><h2>Konkurencje</h2><div class="table-scroll"><table>
    <thead><tr><th>Konkurencja</th><th>Cena</th><th>Potw.</th><th>Rezerw.</th><th>Wolne</th><th>Obłożenie</th><th>Wpływy</th><th>Oczekujące</th><th>Anul.</th><th>Rezerwowa</th></tr></thead>
    <tbody>@foreach($stats['competitions'] as $row)
        <tr><td><strong>{{ $row['competition']->name }}</strong>@unless($row['competition']->is_active) <small class="muted">(nieaktywna)</small>@endunless</td>
            <td>{{ $money($row['competition']->price_minor) }}</td><td>{{ $row['confirmed'] }}</td><td>{{ $row['held'] }}</td>
            <td>{{ $row['free'] ?? '∞' }}</td>
            <td>@if($row['fill'] !== null)<div class="bar" title="{{ $row['fill'] }}%"><span style="width: {{ $row['fill'] }}%"></span></div><small>{{ $row['fill'] }}%</small>@else — @endif</td>
            <td>{{ $money($row['paid_minor']) }}</td><td>{{ $money($row['pending_minor']) }}</td><td>{{ $row['cancelled'] }}</td><td>@if($row['competition']->waitlist_enabled){{ $row['waiting'] }}@if($row['offered']) <small>+{{ $row['offered'] }} oferta</small>@endif @else — @endif</td></tr>
    @endforeach</tbody>
</table></div></div>
<div class="split-layout">
    <div class="card"><h2>Zamówienia wg statusu</h2>
        @forelse($stats['orders'] as $status => $row)
            <div class="list-row"><span>{{ \App\Models\RegistrationOrder::STATUS_LABELS[$status] ?? $status }}</span><span>{{ $row->c }} · {{ $money((int) $row->total) }}</span></div>
        @empty<p class="muted">Brak zamówień.</p>@endforelse
        <h3>Płatności online</h3>
        @forelse($stats['payments'] as $row)
            <div class="list-row"><span>{{ $row->provider }} · {{ $row->status }}</span><span>{{ $row->c }} · {{ $money((int) $row->total) }}</span></div>
        @empty<p class="muted small">Brak płatności online.</p>@endforelse
    </div>
    <div class="card"><h2>Zgłoszenia wg dnia</h2>
        @forelse($stats['daily'] as $day)
            <div class="day-row"><span class="small">{{ \Illuminate\Support\Carbon::parse($day['day'])->format('d.m') }}</span><div class="bar"><span style="width: {{ (int) round(100 * $day['count'] / $stats['daily_max']) }}%"></span></div><span class="small">{{ $day['count'] }}</span></div>
        @empty<p class="muted">Brak danych.</p>@endforelse
    </div>
</div>
@endsection
