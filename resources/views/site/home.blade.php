@extends('layouts.app')
@section('title', 'Nadchodzące zawody – Zawodozapis')
@section('content')
<div class="hero"><p class="eyebrow">ZAWODY STRZELECKIE</p><h1>Twoje kolejne zawody<br><span>zaczynają się tutaj.</span></h1><p>Wybierz wydarzenie, zapisz jednego lub kilku zawodników i otrzymaj potwierdzenie na e-mail.</p></div>
<div class="section-head"><h2>Wydarzenia</h2></div>
<div class="event-grid">
    @forelse($events as $event)
    <article class="card event-card"><div class="date-tile"><strong>{{ $event->starts_at->format('d') }}</strong><span>{{ mb_strtoupper($event->starts_at->translatedFormat('M')) }}</span></div><div><h3>{{ $event->name }}</h3><p class="muted">{{ $event->location_name ?: 'Lokalizacja do ogłoszenia' }}</p><p class="small muted">{{ $event->starts_at->format('d.m.Y H:i') }}</p></div><a class="btn primary" href="{{ route('events.show', $event->slug) }}">Szczegóły i zapisy →</a></article>
    @empty<div class="card"><p class="muted">Brak opublikowanych wydarzeń.</p></div>@endforelse
</div>
@endsection
