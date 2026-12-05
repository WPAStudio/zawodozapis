<nav class="tabs">
    <a href="{{ route('admin.users.index') }}" @class(['active' => request()->routeIs('admin.users.*')])>Użytkownicy</a>
    <a href="{{ route('admin.legal-documents.index') }}" @class(['active' => request()->routeIs('admin.legal-documents.*')])>Dokumenty prawne</a>
    <a href="{{ route('admin.settings.payments.edit') }}">Płatności</a>
    <a href="{{ route('admin.security-events.index') }}" @class(['active' => request()->routeIs('admin.security-events.*')])>Log bezpieczeństwa</a>
</nav>
