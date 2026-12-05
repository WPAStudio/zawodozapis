@extends('layouts.app')
@section('title', 'Log bezpieczeństwa – Zawodozapis')
@section('content')
<div class="section-head"><div><p class="eyebrow">USTAWIENIA</p><h1>Log bezpieczeństwa</h1></div></div>
@include('admin._settings-tabs')
<div class="card">
    <form class="actions filters">
        <select name="type"><option value="">Wszystkie zdarzenia</option>@foreach(\App\Models\SecurityEvent::LABELS as $value => $label)<option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>@endforeach</select>
        <input name="email" placeholder="E-mail" value="{{ request('email') }}">
        <button class="btn quiet">Filtruj</button>
    </form>
    <div class="table-scroll"><table>
        <thead><tr><th>Czas</th><th>Zdarzenie</th><th>Konto</th><th>Wykonał</th><th>IP</th><th>Szczegóły</th></tr></thead>
        <tbody>@forelse($events as $event)
            <tr @class(['row-alert' => in_array($event->type, ['login_failed', 'login_blocked', 'two_factor_challenge_failed'])])>
                <td>{{ $event->created_at->format('d.m.Y H:i:s') }}</td><td>{{ $event->label() }}</td>
                <td>{{ $event->user?->name ?? $event->email ?? '—' }}</td><td>{{ $event->actor?->name ?? '—' }}</td>
                <td>{{ $event->ip_address }}</td>
                <td class="small muted">{{ $event->metadata ? json_encode($event->metadata, JSON_UNESCAPED_UNICODE) : '' }}</td>
            </tr>
        @empty<tr><td colspan="6" class="muted">Brak zdarzeń.</td></tr>@endforelse</tbody>
    </table></div>
    {{ $events->links() }}
</div>
@endsection
