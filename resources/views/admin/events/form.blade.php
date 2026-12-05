@extends('layouts.app')
@section('title', ($event->exists ? 'Edycja zawodów' : 'Nowe zawody') . ' – Zawodozapis')
@section('content')
<div class="section-head"><div><p class="eyebrow">PANEL ORGANIZATORA</p><h1>{{ $event->exists ? 'Edytuj zawody' : 'Nowe zawody' }}</h1></div><a href="{{ route('admin.events.index') }}">← Lista wydarzeń</a></div>
<form class="card form-grid" method="post" action="{{ $event->exists ? route('admin.events.update', $event) : route('admin.events.store') }}">
    @csrf @if($event->exists) @method('PUT') @endif
    <label class="full">Nazwa zawodów *<input name="name" required maxlength="255" value="{{ old('name', $event->name) }}" placeholder="np. Długi Kogut 2027"></label>
    <label>Skrócona nazwa<input name="short_name" maxlength="100" value="{{ old('short_name', $event->short_name) }}"></label>
    <label class="full">Slug w adresie URL *<input name="slug" required maxlength="255" value="{{ old('slug', $event->slug) }}" placeholder="dlugi-kogut-2027"><small>Litery, cyfry, myślniki. Bez spacji.</small></label>
    <label>Start zawodów *<input name="starts_at" required type="datetime-local" value="{{ old('starts_at', $event->starts_at?->format('Y-m-d\TH:i')) }}"></label>
    <label>Koniec zawodów *<input name="ends_at" required type="datetime-local" value="{{ old('ends_at', $event->ends_at?->format('Y-m-d\TH:i')) }}"></label>
    <label>Otwarcie zapisów<input name="registration_opens_at" type="datetime-local" value="{{ old('registration_opens_at', $event->registration_opens_at?->format('Y-m-d\TH:i')) }}"></label>
    <label>Zamknięcie zapisów<input name="registration_closes_at" type="datetime-local" value="{{ old('registration_closes_at', $event->registration_closes_at?->format('Y-m-d\TH:i')) }}"></label>
    <label>Nazwa lokalizacji<input name="location_name" maxlength="255" value="{{ old('location_name', $event->location_name) }}" placeholder="np. Strzelnica Czapla"></label>
    <label>Adres lokalizacji<input name="location_address" maxlength="1000" value="{{ old('location_address', $event->location_address) }}"></label>
    <label>Link do mapy<input name="map_url" type="url" maxlength="1000" value="{{ old('map_url', $event->map_url) }}"></label>
    <label>Organizator<input name="organizer_name" maxlength="255" value="{{ old('organizer_name', $event->organizer_name) }}"></label>
    <label>Ogólny limit zawodników<input name="capacity" type="number" min="1" value="{{ old('capacity', $event->capacity) }}"></label>
    <label class="full">Opis zawodów<textarea name="description" rows="6" maxlength="15000">{{ old('description', $event->description) }}</textarea></label>
    <div class="full actions"><button class="btn primary" type="submit">Zapisz zawody</button></div>
</form>
@if($event->exists && $event->status !== 'published')
<form method="post" class="section-spacer" action="{{ route('admin.events.publish', $event) }}">@csrf <button type="submit" class="btn">Opublikuj i włącz zapisy</button></form>
@endif
@if($event->exists && $event->status === 'published')
<div class="actions section-spacer">
    <form method="post" action="{{ route('admin.events.unpublish', $event) }}">@csrf <button class="btn quiet" type="submit">Wycofaj publikację</button></form>
    <form method="post" action="{{ route('admin.events.cancel', $event) }}" onsubmit="return confirm('Anulować zawody? Historia zgłoszeń pozostanie zachowana.')">@csrf <button class="btn quiet" type="submit">Anuluj zawody</button></form>
</div>
@endif
@endsection
