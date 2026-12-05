<!doctype html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Zawodozapis')</title>
    <link rel="stylesheet" href="{{ asset('css/zawodozapis.css') }}">
</head>
<body>
<header class="header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}"><span class="brand-icon">◎</span> ZAWODOZAPIS</a>
        <nav class="nav" aria-label="Menu główne">
            <a href="{{ route('home') }}">Zawody</a>
            @auth
                @can('staff')
                    <a href="{{ route('admin.dashboard') }}">Panel</a>
                    <a href="{{ route('admin.orders.index') }}">Zamówienia</a>
                    <a href="{{ route('admin.registrations.index') }}">Zawodnicy</a>
                    <a href="{{ route('admin.payments.index') }}">Płatności</a>
                @endcan
                @can('admin')
                    <a href="{{ route('admin.users.index') }}">Ustawienia</a>
                @endcan
                <a href="{{ route('profile.show') }}" title="Mój profil">{{ auth()->user()->name }}</a>
                <form method="post" action="{{ route('logout') }}" class="inline-form">@csrf <button type="submit" class="link-button">Wyloguj</button></form>
            @else
                <a href="{{ route('order-links.create') }}">Moje zgłoszenia</a>
                <a href="{{ route('login') }}">Organizator</a>
            @endauth
        </nav>
    </div>
</header>
<main class="container main">
    @if(session('success'))<div class="notice success" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="notice error" role="alert">{{ session('error') }}</div>@endif
    @if($errors->any())
        <div class="notice error" role="alert"><strong>Sprawdź formularz:</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>
<footer class="footer"><div class="container footer-inner">
    <span>© {{ date('Y') }} {{ config('zawodozapis.organizer_name') }}</span>
    <span class="footer-links">
        <a href="{{ route('legal.show', 'terms') }}">Regulamin</a>
        <a href="{{ route('legal.show', 'privacy') }}">Polityka prywatności</a>
        <a href="{{ route('order-links.create') }}">Zgubiony link do zgłoszenia</a>
    </span>
</div></footer>
@stack('scripts')
</body>
</html>
