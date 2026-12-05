# Zawodozapis Constitution

Polski system zapisów na zawody strzeleckie. Każdy organizator ma osobną instalację, bazę MySQL, `.env` i domenę. Stos: PHP 8.3+, Laravel 13, MySQL 8 (InnoDB), Blade + statyczny CSS + mały vanilla JS.

## Core Principles

### I. Integralność historii finansowej (NON-NEGOTIABLE)
Opłacone zamówienia, starty, płatności, zgody i historie statusów nigdy nie są usuwane kaskadowo. Klucze obce używają `restrictOnDelete`. Korekty tworzą nowe wpisy historii zamiast nadpisywać stare. Dane osobowe można anonimizować, ale wiersze finansowe pozostają.

### II. Pieniądze tylko w groszach, liczone tylko na serwerze
Wszystkie kwoty to `unsigned bigint` w groszach. Kwotę do zapłaty oblicza wyłącznie backend z cen zapisanych w momencie zgłoszenia. Żadnych floatów w obliczeniach.

### III. Atomowa pojemność
Rezerwacje, potwierdzenia, anulowania i wygaśnięcia działają w transakcji DB z `lockForUpdate()` w stałej kolejności (wydarzenie → konkurencje → sloty → wpisy). Walidacja JS jest tylko wygodą.

### IV. Rozdzielone statusy i wiarygodna weryfikacja
Status zamówienia, płatności, zawodnika i startu to osobne pola. `paid` nadaje tylko zweryfikowany webhook z podpisem albo uprawniony człowiek. Webhooki są idempotentne.

### V. Bezpieczeństwo domyślnie
CSRF, walidacja wejścia, autoryzacja per rola, limity prób, podpisane URL-e dla zawodników bez kont. Brak publicznej rejestracji kont personelu. Sekrety operatorów szyfrowane `Crypt`. Zdarzenia bezpieczeństwa są logowane. Produkcja wymaga HTTPS, `APP_DEBUG=false`, kolejki, SMTP i backupów.

### VI. Zgodność z RODO i prawem konsumenckim
Zgody i akceptacje regulaminów są wersjonowane i zapisywane jako migawka (wersja, hash treści, czas, IP) przy zamówieniu. Dane osobowe przechowujemy tylko tak długo, jak to potrzebne, i dajemy narzędzie do anonimizacji.

### VII. Testy dla każdego procesu
Każdy nowy proces ma testy pozytywne, negatywne i graniczne (limit, ponowienie, wyścig). Testy domyślnie na SQLite w pamięci; blokady weryfikowane osobno na MySQL/InnoDB.

## Ograniczenia techniczne

- Bez nowych zależności frontendowych; Node tylko dla opcjonalnego Vite.
- Kryptografia (TOTP, hasła) wyłącznie z utrzymywanych bibliotek (`pragmarx/google2fa`, hasher Laravel).
- Migracje są addytywne; bez `migrate:fresh` na danych rzeczywistych.
- Interfejs i komunikaty po polsku.

## Workflow

Każda funkcja: `specs/NNN-nazwa/spec.md` → `plan.md` → `tasks.md` → implementacja → `php artisan test`, `php artisan route:list`, `php artisan view:cache`, przegląd migracji.

## Governance

Konstytucja ma pierwszeństwo przed innymi wskazówkami. Zmiany wymagają aktualizacji `AGENTS.md` i podbicia wersji.

**Version**: 1.0.0 | **Ratified**: 2026-12-04 | **Last Amended**: 2026-12-04
