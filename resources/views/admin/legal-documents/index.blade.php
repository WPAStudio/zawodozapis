@extends('layouts.app')
@section('title', 'Dokumenty prawne – Zawodozapis')
@section('content')
<div class="section-head"><div><p class="eyebrow">USTAWIENIA</p><h1>Dokumenty prawne i zgody</h1></div><a class="btn primary" href="{{ route('admin.legal-documents.create') }}">+ Nowy dokument</a></div>
@include('admin._settings-tabs')
<div class="card note-card"><p>Każda zmiana treści tworzy <strong>nową wersję</strong>. Opublikowanych wersji nie można edytować ani usuwać — przy każdym zamówieniu zapisujemy, którą wersję i z jakim skrótem treści (SHA-256) zaakceptował zgłaszający. Dokumenty globalne obowiązują we wszystkich zawodach; dokument przypisany do wydarzenia — tylko w nim.</p>
<p class="small muted">Treść regulaminu i klauzuli RODO przygotowuje organizator (najlepiej z prawnikiem). System nie generuje treści prawnych.</p></div>
@forelse($documents as $versions)
    @php $latest = $versions->first(); $current = $versions->first(fn ($d) => $d->published_at && ! $d->superseded_at); @endphp
    <div class="card">
        <div class="section-head"><div><h2>{{ $latest->typeLabel() }}</h2><p class="muted small">{{ $latest->event?->name ?? 'Wszystkie zawody' }} · {{ $current ? 'aktualna wersja '.$current->version : 'brak opublikowanej wersji' }}{{ $current && $current->is_required ? ' · wymagana akceptacja' : ($current ? ' · opcjonalna' : '') }}</p></div>
            <a class="btn quiet" href="{{ route('admin.legal-documents.create', ['from' => $latest->id]) }}">Nowa wersja</a></div>
        @foreach($versions as $doc)
            <div class="list-row"><div><strong>v{{ $doc->version }} — {{ $doc->title }}</strong>
                <p class="muted small">@if($doc->superseded_at) Archiwalna (do {{ $doc->superseded_at->format('d.m.Y H:i') }}) @elseif($doc->published_at) Opublikowana {{ $doc->published_at->format('d.m.Y H:i') }} @else Szkic @endif</p></div>
                <a href="{{ route('admin.legal-documents.show', $doc) }}">Podgląd →</a></div>
        @endforeach
    </div>
@empty
    <div class="card"><p class="muted">Brak dokumentów. Opublikuj co najmniej regulamin serwisu i politykę prywatności przed uruchomieniem publicznych zapisów.</p></div>
@endforelse
@endsection
