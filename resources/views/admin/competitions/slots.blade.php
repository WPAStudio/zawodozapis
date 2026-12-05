@extends('layouts.app')
@section('title', 'Harmonogram – Zawodozapis')
@section('content')
<div class="section-head"><div><p class="eyebrow">{{ $event->name }} · {{ $competition->name }}</p><h1>Sloty startowe</h1></div><a href="{{ route('admin.competitions.index', $event) }}">← Konkurencje</a></div>
<div class="split-layout">
<div class="card"><h2>Generator slotów</h2><form method="post" action="{{ route('admin.competitions.slots.generate', [$event, $competition]) }}" class="stack">@csrf
<label>Data<input type="date" name="date" required min="{{ $event->starts_at->format('Y-m-d') }}" max="{{ $event->ends_at->format('Y-m-d') }}"></label><label>Od<input type="time" name="starts_at" required></label><label>Do<input type="time" name="ends_at" required></label><label>Długość slotu (min)<input type="number" name="duration" min="1" max="1440" value="30" required></label><label>Miejsc na slot<input type="number" name="capacity" min="1" required></label><button class="btn primary">Wygeneruj</button></form></div>
<div class="card"><h2>Harmonogram</h2>@forelse($competition->slots()->orderBy('starts_at')->get() as $slot)<form method="post" action="{{ route('admin.competitions.slots.update', [$event, $competition, $slot]) }}" class="list-row responsive-row">@csrf @method('PATCH')<div><strong>{{ $slot->starts_at->format('d.m.Y H:i') }}–{{ $slot->ends_at->format('H:i') }}</strong><p class="muted small">Zajęte: {{ $slot->occupied() }}</p></div><label>Miejsca<input name="capacity" type="number" min="{{ $slot->occupied() ?: 1 }}" value="{{ $slot->capacity }}"></label><label class="checkbox-line"><input type="checkbox" name="is_active" value="1" @checked($slot->is_active)>Aktywny</label><button class="btn quiet">Zapisz</button></form>@empty<p class="muted">Brak slotów.</p>@endforelse</div>
</div>
@endsection
