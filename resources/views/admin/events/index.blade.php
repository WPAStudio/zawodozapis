@extends('layouts.app')
@section('title', 'Wydarzenia – Zawodozapis')

@section('content')
<div class="section-head">
    <div>
        <p class="eyebrow">PANEL ORGANIZATORA</p>
        <h1>Wydarzenia</h1>
    </div>
    <a class="btn primary" href="{{ route('admin.events.create') }}">+ Nowe zawody</a>
</div>

<div class="card">
    @forelse($events as $event)
        <div class="list-row responsive-row">
            <div>
                <strong>{{ $event->name }}</strong>
                <p class="muted small">
                    {{ $event->starts_at->format('d.m.Y H:i') }}–{{ $event->ends_at->format('d.m.Y H:i') }} · {{ $event->status }} · {{ $event->orders_count }} zgłoszeń · {{ $event->competitions_count }} konkurencji
                </p>
            </div>

            <div class="actions">
                <a class="btn quiet" href="{{ route('admin.events.edit', $event) }}">Edytuj</a>
                <a class="btn quiet" href="{{ route('admin.competitions.index', $event) }}">Konkurencje</a>
                <a class="btn quiet" href="{{ route('admin.form-fields.index', $event) }}">Formularz</a>
                <a class="btn quiet" href="{{ route('admin.events.stats', $event) }}">Statystyki</a>
                <a class="btn quiet" href="{{ route('admin.events.start-list', $event) }}">Lista startowa</a>
                <a class="btn quiet" href="{{ route('admin.events.waitlist', $event) }}">Lista rezerwowa</a>
                <form method="post" action="{{ route('admin.events.copy', $event) }}">@csrf <button class="btn quiet" type="submit">Kopiuj</button></form>

                @if($event->status === 'published')
                    <form method="post" action="{{ route('admin.events.toggle-registrations', $event) }}">
                        @csrf
                        <button type="submit" class="btn quiet">
                            {{ $event->registration_enabled ? 'Wstrzymaj zapisy' : 'Wznów zapisy' }}
                        </button>
                    </form>
                @endif

                @if($event->status === 'published')
                    <a class="btn quiet" href="{{ route('events.show', $event->slug) }}" target="_blank" rel="noopener">Podgląd ↗</a>
                @endif
            </div>
        </div>
    @empty
        <p class="muted">Brak wydarzeń.</p>
    @endforelse

    {{ $events->links() }}
</div>
@endsection
