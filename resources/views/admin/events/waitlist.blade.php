@extends('layouts.app')
@section('title', 'Lista rezerwowa – '.$event->name)
@section('content')
<div class="section-head"><div><p class="eyebrow">LISTA REZERWOWA</p><h1>{{ $event->name }}</h1></div>
    <div class="actions">
        <a class="btn quiet" href="{{ route('admin.events.waitlist', [$event, 'all' => $showAll ? null : 1]) }}">{{ $showAll ? 'Tylko aktywne' : 'Pokaż całą historię' }}</a>
        <form method="post" action="{{ route('admin.events.waitlist.process', $event) }}">@csrf <button class="btn primary" type="submit">Przetwórz kolejkę teraz</button></form>
        <a class="btn quiet" href="{{ route('admin.events.stats', $event) }}">Statystyki</a>
    </div></div>
<p class="muted small">Kolejka przetwarza się automatycznie co minutę oraz po każdym anulowaniu lub zwiększeniu limitu. Oferta rezerwuje miejsce na {{ config('zawodozapis.waitlist_offer_hours') }} godz.</p>
@foreach($event->competitions as $competition)
    @php $rows = $entries->get($competition->id, collect()); @endphp
    @continue(! $competition->waitlist_enabled && $rows->isEmpty())
    <section class="card">
        <h2>{{ $competition->name }} <small class="muted">({{ $competition->occupied() }} / {{ $competition->capacity ?? '∞' }}{{ $competition->waitlist_enabled ? '' : ' · lista wyłączona' }})</small></h2>
        @if($rows->isEmpty())<p class="muted">Nikt nie czeka.</p>@else
        <div class="table-scroll"><table>
            <thead><tr><th>#</th><th>Zawodnik</th><th>Kontakt</th><th>Zapisano</th><th>Status</th><th></th></tr></thead>
            <tbody>@foreach($rows as $i => $row)
                <tr><td>{{ $row->status === 'waiting' ? $row->position() : '—' }}</td>
                    <td><strong>{{ $row->last_name }}</strong> {{ $row->first_name }}<br><small class="muted">{{ $row->club_name }}</small></td>
                    <td class="small">{{ $row->email }}<br>{{ $row->phone }}</td>
                    <td class="small">{{ $row->created_at->format('d.m.Y H:i') }}</td>
                    <td><span class="pill waitlist-{{ $row->status }}">{{ $row->statusLabel() }}</span>
                        @if($row->status === 'offered')<br><small>do {{ $row->offer_expires_at->format('d.m H:i') }}</small>@endif
                        @if($row->order)<br><a class="small" href="{{ route('admin.orders.show', $row->order) }}">zamówienie →</a>@endif</td>
                    <td>@if(in_array($row->status, ['waiting', 'offered'], true))
                        <form method="post" action="{{ route('admin.waitlist.remove', $row) }}" onsubmit="return confirm('Usunąć z listy rezerwowej?{{ $row->status === 'offered' ? ' Miejsce przejdzie na kolejną osobę.' : '' }}')">@csrf <button class="btn quiet" type="submit">Usuń</button></form>
                    @endif</td></tr>
            @endforeach</tbody>
        </table></div>
        @endif
    </section>
@endforeach
@endsection
