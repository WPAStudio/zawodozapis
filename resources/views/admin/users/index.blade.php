@extends('layouts.app')
@section('title', 'Użytkownicy – Zawodozapis')
@section('content')
<div class="section-head"><div><p class="eyebrow">USTAWIENIA</p><h1>Użytkownicy panelu</h1></div><a class="btn primary" href="{{ route('admin.users.create') }}">+ Nowe konto</a></div>
@include('admin._settings-tabs')
<div class="card"><div class="table-scroll"><table>
    <thead><tr><th>Imię i nazwisko</th><th>E-mail</th><th>Rola</th><th>2FA</th><th>Status</th><th>Ostatnie logowanie</th><th></th></tr></thead>
    <tbody>@foreach($users as $user)
        <tr>
            <td>{{ $user->name }}</td><td>{{ $user->email }}</td><td>{{ $user->roleLabel() }}</td>
            <td>{!! $user->hasTwoFactorEnabled() ? '<span class="pill ok">włączone</span>' : '<span class="pill warn">brak</span>' !!}</td>
            <td>{{ $user->is_active ? 'Aktywne' : 'Zablokowane' }}</td>
            <td>{{ $user->last_login_at?->format('d.m.Y H:i') ?? '—' }}</td>
            <td class="actions"><a class="btn quiet" href="{{ route('admin.users.edit', $user) }}">Edytuj</a>
                @if($user->is_active)<form method="post" action="{{ route('admin.users.reset', $user) }}">@csrf <button class="btn quiet" type="submit">Wyślij link hasła</button></form>@endif
            </td>
        </tr>
    @endforeach</tbody>
</table></div></div>
<div class="card note-card"><h3>Role</h3>
    <p><strong>Administrator</strong> — pełny dostęp: wydarzenia, konkurencje, formularze, płatności, dokumenty prawne, konta i log bezpieczeństwa.</p>
    <p><strong>Obsługa zawodów</strong> — zamówienia, zawodnicy, potwierdzanie wpłat, anulowanie startów, listy startowe i statystyki.</p>
</div>
@endsection
