@extends('layouts.app')
@section('title', 'Konkurencje – Zawodozapis')
@section('content')
<div class="section-head"><div><p class="eyebrow">{{ $event->name }}</p><h1>Konkurencje</h1></div><a href="{{ route('admin.events.index') }}">← Wydarzenia</a></div>
<div class="split-layout">
    <div class="card"><h2>Dodaj konkurencję</h2>
        <form method="post" action="{{ route('admin.competitions.store', $event) }}" class="stack">@csrf
            <label>Nazwa *<input name="name" required value="{{ old('name') }}" placeholder="Karabin .22 LR – 300 m"></label>
            <label>Kod *<input name="code" required value="{{ old('code') }}" placeholder="K22-300"></label>
            <label>Cena (zł) *<input name="price_pln" type="number" min="0" max="100000" step="0.01" required value="{{ old('price_pln', '50.00') }}"></label>
            <label>Limit (puste = bez limitu)<input name="capacity" type="number" min="1" value="{{ old('capacity') }}"></label>
            <label>Opis<textarea name="description" rows="3">{{ old('description') }}</textarea></label>
            <label>Regulamin / zasady<textarea name="rules" rows="3">{{ old('rules') }}</textarea></label>
            <label class="checkbox-line"><input type="checkbox" name="start_time_required" value="1">Wymagaj wyboru godziny startu</label>
            <label class="checkbox-line"><input type="checkbox" name="allows_multiple_starts" value="1">Pozwól na wielokrotny start</label>
            <label class="checkbox-line"><input type="checkbox" name="waitlist_enabled" value="1">Prowadź listę rezerwową</label>
            <label class="checkbox-line"><input type="checkbox" name="is_active" value="1" checked>Aktywna</label>
            <button type="submit" class="btn primary">Dodaj konkurencję</button>
        </form>
    </div>
    <div class="card"><h2>Lista konkurencji</h2>
        @forelse($competitions as $competition)
                <details class="competition-details"><summary><span><strong>{{ $competition->name }}</strong><small>{{ $competition->code }} · {{ number_format($competition->price_minor/100, 2, ',', ' ') }} zł · {{ $competition->occupied() }} / {{ $competition->capacity ?? '∞' }} · {{ $competition->is_active ? 'aktywna' : 'nieaktywna' }}</small></span><span>Edytuj ▾</span></summary>
                <form method="post" action="{{ route('admin.competitions.update', [$event, $competition]) }}" class="stack form-space">@csrf @method('PATCH')
                    <label>Nazwa<input name="name" value="{{ $competition->name }}" required></label>
                    <label>Kod<input name="code" value="{{ $competition->code }}" required></label>
                    <label>Cena (zł)<input name="price_pln" type="number" min="0" step="0.01" value="{{ number_format($competition->price_minor/100, 2, '.', '') }}" required></label>
                    <label>Limit<input name="capacity" type="number" min="1" value="{{ $competition->capacity }}"></label>
                    <label>Opis<textarea name="description" rows="2">{{ $competition->description }}</textarea></label>
                    <label>Regulamin / zasady<textarea name="rules" rows="2">{{ $competition->rules }}</textarea></label>
                    <label class="checkbox-line"><input type="checkbox" name="start_time_required" value="1" @checked($competition->start_time_required)>Wymagaj wyboru godziny startu</label>
                    <label class="checkbox-line"><input type="checkbox" name="allows_multiple_starts" value="1" @checked($competition->allows_multiple_starts)>Pozwól na wielokrotny start</label>
                    <label class="checkbox-line"><input type="checkbox" name="waitlist_enabled" value="1" @checked($competition->waitlist_enabled)>Prowadź listę rezerwową</label>
                    <label class="checkbox-line"><input type="checkbox" name="is_active" value="1" @checked($competition->is_active)>Aktywna</label>
                    <button class="btn primary" type="submit">Zapisz</button>
                </form>
                <div class="actions form-space"><a class="btn quiet" href="{{ route('admin.competitions.slots', [$event, $competition]) }}">Harmonogram</a><form method="post" action="{{ route('admin.competitions.duplicate', [$event, $competition]) }}">@csrf<button class="btn quiet">Duplikuj</button></form><form method="post" action="{{ route('admin.competitions.toggle', [$event, $competition]) }}">@csrf<button class="btn quiet">{{ $competition->is_active ? 'Dezaktywuj' : 'Aktywuj' }}</button></form></div>
            </details>
        @empty <p class="muted">Dodaj pierwszą konkurencję.</p> @endforelse
        @if($event->status !== 'published')<form method="post" class="section-spacer" action="{{ route('admin.events.publish', $event) }}">@csrf<button type="submit" class="btn primary">Opublikuj zawody</button></form>@endif
    </div>
</div>
@endsection
