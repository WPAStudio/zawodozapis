@extends('layouts.app')
@section('title', ($user->exists ? 'Edycja konta' : 'Nowe konto').' – Zawodozapis')
@section('content')
<div class="section-head"><div><p class="eyebrow">USTAWIENIA</p><h1>{{ $user->exists ? 'Edycja konta' : 'Nowe konto personelu' }}</h1></div><a href="{{ route('admin.users.index') }}">← Użytkownicy</a></div>
<div class="card">
    <form method="post" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="stack form-space">@csrf
        @if($user->exists) @method('PUT') @endif
        <label>Imię i nazwisko<input name="name" required maxlength="255" value="{{ old('name', $user->name) }}"></label>
        <label>E-mail<input name="email" type="email" required maxlength="255" value="{{ old('email', $user->email) }}"></label>
        <label>Rola<select name="role">@foreach(\App\Models\User::ROLES as $value => $label)<option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>@endforeach</select></label>
        @if($user->exists)
            <input type="hidden" name="is_active" value="0">
            <label class="checkbox-line"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))>Konto aktywne (odznacz, aby zablokować logowanie)</label>
        @else
            <p class="fine">Nowa osoba otrzyma e-mail z linkiem do ustawienia hasła (ważny 60 minut). Hasła nie przekazujemy innymi kanałami.</p>
        @endif
        <button class="btn primary" type="submit">Zapisz</button>
    </form>
</div>
@endsection
