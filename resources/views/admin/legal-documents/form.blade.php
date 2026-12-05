@extends('layouts.app')
@section('title', 'Nowa wersja dokumentu – Zawodozapis')
@section('content')
<div class="section-head"><div><p class="eyebrow">DOKUMENTY PRAWNE</p><h1>Nowa wersja dokumentu</h1></div><a href="{{ route('admin.legal-documents.index') }}">← Dokumenty</a></div>
<div class="card">
    <form method="post" action="{{ route('admin.legal-documents.store') }}" class="stack form-space">@csrf
        <label>Rodzaj<select name="type">@foreach(\App\Models\LegalDocument::TYPES as $value => $label)<option value="{{ $value }}" @selected(old('type', $document->type) === $value)>{{ $label }}</option>@endforeach</select></label>
        <label>Zakres<select name="event_id"><option value="">Wszystkie zawody (dokument globalny)</option>@foreach($events as $event)<option value="{{ $event->id }}" @selected((string) old('event_id', $document->event_id) === (string) $event->id)>{{ $event->name }}</option>@endforeach</select></label>
        <label>Tytuł<input name="title" required maxlength="255" value="{{ old('title', $document->title) }}"></label>
        <label>Treść <small>zwykły tekst; pusta linia rozdziela akapity</small><textarea name="body" rows="18" required>{{ old('body', $document->body) }}</textarea></label>
        <input type="hidden" name="is_required" value="0">
        <label class="checkbox-line"><input type="checkbox" name="is_required" value="1" @checked(old('is_required', $document->is_required))>Akceptacja wymagana do zapisu (odznacz dla zgód dobrowolnych, np. marketingowej)</label>
        <button class="btn primary" type="submit">Zapisz szkic</button>
        <p class="fine">Szkic nie jest widoczny publicznie. Po sprawdzeniu opublikuj go — poprzednia wersja zostanie zarchiwizowana.</p>
    </form>
</div>
@endsection
