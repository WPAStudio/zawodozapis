# Zawodozapis – zasady dla agentów kodujących

Pracujemy nad polskim systemem zapisów na zawody strzeleckie. Każda instalacja jest osobna i korzysta z odrębnej bazy MySQL. Użytkownicy publiczni nie mają kont; zgłaszający mogą zapłacić za kilku zawodników jednym zamówieniem. PHP 8.3+, Laravel 13, MySQL 8, Blade + CSS + mały vanilla JS.

## Zasady obowiązkowe

1. Nigdy nie usuwaj historii opłaconych zamówień i startów przez kaskadowe usuwanie.
2. Wszystkie ceny w bazie przechowuj jako integer w groszach; tylko backend oblicza kwotę do zapłaty.
3. Zmiany liczby miejsc muszą być atomowe. Rezerwacje twórz w transakcji DB z blokadą wierszy konkurencji; nigdy nie polegaj wyłącznie na JS.
4. Oddziel status zamówienia, płatności, rejestracji i startu. Stan opłacenia można nadać dopiero po wiarygodnej weryfikacji.
5. Zachowaj CSRF, walidację wejść, polityki autoryzacji, limit prób; nigdy nie wykonuj raw SQL z wejścia użytkownika.
6. W `APP_ENV=production` wymagaj HTTPS, `APP_DEBUG=false`, poprawnej kolejki, backupów i konfiguracji SMTP.
7. Nie wprowadzaj publicznego endpointu tworzenia kont administracyjnych.
8. Nie implementuj płatności bramkowych bez zweryfikowania dokumentacji API, podpisów webhook i idempotencji.
9. Dla każdego nowego procesu dodawaj testy pozytywne, negatywne i testy przekroczenia limitu.
10. Jeżeli implementujesz 2FA, preferuj dobrze utrzymywaną bibliotekę lub Laravel Fortify zamiast własnej kryptografii.
11. Zrealizowane: 2FA/role, kreator formularzy, dokumenty prawne i zgody, sloty, bramki P24/Paynow/Autopay, statystyki i eksporty, lista rezerwowa (aktywna oferta rezerwuje miejsce — licz ją w zajętości). Backlog: `specs/000-analiza-brakow/analysis.md`.
12. Pracujemy metodą Spec Kit: zasady w `.specify/memory/constitution.md`, każda funkcja w `specs/NNN-nazwa/` (spec → plan → tasks).
13. Opublikowanych dokumentów prawnych i zapisanych zgód (`order_consents`) nie wolno zmieniać — nowa treść to nowa wersja.
14. Trasy panelu chroni `can:staff` lub `can:admin`; nowe operacje konfiguracyjne tylko dla `admin`. Zdarzenia bezpieczeństwa zapisuj przez `SecurityLog` (bez sekretów).

## Weryfikacja przed commitem

- `php artisan test`
- `php artisan route:list`
- `php artisan migrate:status`
- `php artisan zawodozapis:doctor`
- `vendor/bin/phpunit -c phpunit.mysql.xml` (dedykowana baza `*_test`)
- Przegląd migracji, potwierdzenie braku destrukcyjnych zmian.
- Kontrola scenariuszy: ostatnie miejsce, podwójny webhook, spóźniona płatność, anulowanie pojedynczego startu.
