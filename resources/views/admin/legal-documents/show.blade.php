@extends('layouts.app')
@section('title', $document->title.' – Zawodozapis')
@section('content')
<div class="section-head"><div><p class="eyebrow">{{ $document->typeLabel() }} · v{{ $document->version }} · {{ $document->event?->name ?? 'globalny' }}</p><h1>{{ $document->title }}</h1>
    <p class="muted small">{{ $document->isPublished() ? 'Opublikowano '.$document->published_at->format('d.m.Y H:i') : 'Szkic' }} · {{ $document->is_required ? 'wymagana akceptacja' : 'zgoda dobrowolna' }} · autor: {{ $document->author?->name ?? '—' }} · SHA-256: <code>{{ substr($document->contentHash(), 0, 16) }}…</code></p></div>
    <a href="{{ route('admin.legal-documents.index') }}">← Dokumenty</a></div>
@unless($document->isPublished())
    <div class="card actions">
        <form method="post" action="{{ route('admin.legal-documents.publish', $document) }}" onsubmit="return confirm('Opublikować? Treści nie będzie można już zmienić.')">@csrf <button class="btn primary" type="submit">Opublikuj tę wersję</button></form>
        <a class="btn quiet" href="{{ route('admin.legal-documents.create', ['from' => $document->id]) }}">Popraw (nowy szkic)</a>
        <form method="post" action="{{ route('admin.legal-documents.destroy', $document) }}" onsubmit="return confirm('Usunąć szkic?')">@csrf @method('DELETE') <button class="btn danger" type="submit">Usuń szkic</button></form>
    </div>
@endunless
<div class="card legal-body">@include('site._legal-body', ['body' => $document->body])</div>
@endsection
