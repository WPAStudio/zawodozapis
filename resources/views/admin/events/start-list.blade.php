@extends('layouts.app')
@section('title', 'Lista startowa – '.$event->name)
@section('content')
<div class="section-head no-print"><div><p class="eyebrow">LISTA STARTOWA</p><h1>{{ $event->name }}</h1></div>
    <div class="actions">
        <a class="btn quiet" href="{{ route('admin.events.start-list', [$event, 'pending' => $withPending ? null : 1]) }}">{{ $withPending ? 'Tylko potwierdzone' : 'Pokaż także rezerwacje' }}</a>
        <a class="btn quiet" href="{{ route('admin.events.start-list.csv', [$event, 'pending' => $withPending ? 1 : null]) }}">CSV</a>
        <button class="btn primary" type="button" onclick="window.print()">Drukuj</button>
    </div></div>
<p class="print-only"><strong>{{ $event->name }}</strong> · {{ $event->starts_at->format('d.m.Y') }} · stan na {{ now()->format('d.m.Y H:i') }}</p>
@foreach($groups as $group)
    <section class="card start-list">
        <h2>{{ $group['competition']->name }} <small class="muted">({{ $group['entries']->count() }}{{ $group['competition']->capacity ? ' / '.$group['competition']->capacity : '' }})</small></h2>
        @if($group['entries']->isEmpty())<p class="muted">Brak zawodników.</p>@else
        <table><thead><tr><th>Lp.</th><th>Godzina</th><th>Nazwisko i imię</th><th>Klub</th><th>Licencja</th>@if($withPending)<th>Status</th>@endif<th class="sign">Podpis / wynik</th></tr></thead>
            <tbody>@foreach($group['entries'] as $i => $entry)
                <tr><td>{{ $i + 1 }}</td><td>{{ $entry->startSlot?->starts_at?->format('H:i') ?? '—' }}</td>
                    <td><strong>{{ $entry->registration->last_name }}</strong> {{ $entry->registration->first_name }}</td>
                    <td>{{ $entry->registration->club_name }}</td><td>{{ $licenses[$entry->registration_id] ?? '' }}</td>
                    @if($withPending)<td>{{ $entry->statusLabel() }}</td>@endif<td class="sign"></td></tr>
            @endforeach</tbody></table>
        @endif
    </section>
@endforeach
@endsection
