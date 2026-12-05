@extends('layouts.app')
@section('title', $document->title.' – Zawodozapis')
@section('content')
<div class="order-wrap">
    @if($event)<a class="back-link" href="{{ route('events.show', $event->slug) }}">← {{ $event->name }}</a>@endif
    <p class="eyebrow">{{ $document->typeLabel() }} · wersja {{ $document->version }}</p>
    <h1>{{ $document->title }}</h1>
    <p class="muted small">Obowiązuje od {{ $document->published_at->format('d.m.Y H:i') }}@if($document->superseded_at) do {{ $document->superseded_at->format('d.m.Y H:i') }} (wersja archiwalna)@endif</p>
    @if($document->superseded_at)<div class="notice">To jest archiwalna wersja dokumentu.</div>@endif
    <div class="card legal-body">@include('site._legal-body', ['body' => $document->body])</div>
    @if($versions->count() > 1)
        <div class="card"><h3>Historia wersji</h3>
            @foreach($versions as $v)
                <p class="small"><a href="{{ $event ? route('legal.event', [$event->slug, $document->type, $v->version]) : route('legal.show', [$document->type, $v->version]) }}">Wersja {{ $v->version }}</a> — od {{ $v->published_at->format('d.m.Y') }}{{ $v->superseded_at ? ' do '.$v->superseded_at->format('d.m.Y') : ' (aktualna)' }}</p>
            @endforeach
        </div>
    @endif
</div>
@endsection
