# Zawodozapis — Etap 5: zgody RODO, bezpieczeństwo kont, operacje, gotowość produkcyjna

Prowadzone metodą Spec Kit: konstytucja w `.specify/memory/constitution.md`, analiza braków w `specs/000-analiza-brakow/analysis.md`, specyfikacje, plany i zadania w `specs/001`–`004`.

## 1. Dokumenty prawne i zgody (spec 001)
- Wersjonowane dokumenty: regulamin serwisu, polityka prywatności/RODO, regulamin zawodów (per wydarzenie), zgoda na wizerunek, zgoda marketingowa. Panel: **Ustawienia → Dokumenty prawne** (tylko admin). Szkic → publikacja; opublikowanej wersji nie można zmienić ani usunąć (blokada w modelu).
- Formularz zapisu pokazuje checkboxy aktualnych wersji; wymagane są walidowane **w tej samej transakcji** co rezerwacja. Nowa wersja opublikowana w trakcie wypełniania formularza → komunikat „dokument został zaktualizowany”.
- Przy zamówieniu zapisujemy migawkę każdej decyzji (także odmowy zgody dobrowolnej): typ, wersja, tytuł, SHA-256 treści, czas, IP, user-agent (`order_consents`).
- Publiczne strony `/dokumenty/{typ}` i `/dokumenty/{typ}/{wersja}`, linki w stopce.
- Anonimizacja: akcja w szczegółach zamówienia (admin, potwierdzenie „ANONIMIZUJ”) i `php artisan zawodozapis:anonymize` (harmonogram: 1. dnia miesiąca). Kwoty, statusy i dowód zgody (wersja + hash) zostają. Zamówienia oczekujące/wymagające interwencji są pomijane. **Uwaga:** surowe payloady webhooków w `payment_events` nie są anonimizowane (dowód rozliczenia) — mogą zawierać e-mail płatnika.

## 2. Bezpieczeństwo kont (spec 002)
- Role: **Administrator** (pełny dostęp) i **Obsługa zawodów** (zamówienia, zawodnicy, wpłaty, listy startowe, statystyki). Istniejące konta po migracji są administratorami.
- Zarządzanie kontami w panelu (tylko admin): nowe konto dostaje link do ustawienia hasła; blokada konta; ochrona przed usunięciem ostatniego aktywnego admina i przed odebraniem uprawnień samemu sobie.
- Reset hasła (60 min, min. 12 znaków, ta sama odpowiedź dla nieistniejących kont).
- 2FA TOTP (`pragmarx/google2fa`, QR `bacon/bacon-qr-code`), sekret szyfrowany, 8 jednorazowych kodów odzyskiwania (hash), blokada ponownego użycia kodu, 5 prób na logowanie. `ZAWODOZAPIS_REQUIRE_2FA=true` wymusza konfigurację przed wejściem do panelu.
- Log bezpieczeństwa: logowania, blokady, 2FA, hasła, konta, zmiany ustawień płatności (bez sekretów), publikacje dokumentów, anonimizacje.
- Limity: osobne kubełki dla logowania (e-mail+IP), 2FA, resetu hasła i odzyskiwania linków (wcześniej `throttle:5,1` miał wspólny licznik dla wszystkich tras z danego IP).

## 3. Statystyki i operacje (spec 003)
- Statystyki wydarzenia: obłożenie konkurencji, wpływy potwierdzone/oczekujące, zwroty, zamówienia wg statusu, płatności wg operatora, zgłoszenia wg dnia.
- Lista startowa: wg konkurencji, slotu i nazwiska, z licencją PZSS; wydruk (CSS print) i CSV.
- Szczegóły zamówienia: zawodnicy, starty, płatności, zgody, historia; ponowna wysyłka linku; **anulowanie pojedynczego startu** (oczekujące → zmniejszenie kwoty, blokada przy trwającej płatności online; opłacone → zwolnienie miejsca i kwota do ręcznego zwrotu).
- Publiczny formularz „Moje zgłoszenia” (zgubiony link) bez ujawniania, czy adres ma zamówienia.
- Eksport CSV zgłoszeń z filtrami, odpowiedziami formularza, BOM UTF-8 i ochroną przed CSV injection.

## 4. Gotowość produkcyjna (spec 004)
- `php artisan zawodozapis:doctor` — kontrola konfiguracji (HTTPS, debug, kolejka, poczta, InnoDB, migracje, admini, 2FA, dokumenty, zaległe zadania).
- Nagłówki bezpieczeństwa (HSTS, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy); `https` wymuszone w produkcji.
- `phpunit.mysql.xml` + `MysqlConcurrencyTest`: 6 procesów walczy o ostatnie miejsce na MySQL/InnoDB.
- Zaktualizowano `laravel/framework` 13.39 → 13.45 i pakiety Symfony: `composer audit` — 0 podatności (wcześniej 29, w tym 1 „high”).

## Poprawione błędy
- Potwierdzenie wpłaty (ręczne i przez P24/Paynow/Autopay) przywracało status `confirmed` anulowanym zawodnikom — teraz zmienia tylko `pending`.
- `admin/registrations/{id}` ładował nieistniejącą relację `competition.startSlot`.
- Eksport CSV ignorował filtry i był podatny na CSV injection.
- Komunikaty `session('error')` nie były wyświetlane w layoucie.
- Strona zawodów twierdziła „wyłącznie przelew” mimo włączonych bramek.

## Weryfikacja (2026-12-04)
- `php artisan test` (SQLite): **56 testów, 55 OK, 1 pominięty** (test MySQL).
- `vendor/bin/phpunit -c phpunit.mysql.xml` (MySQL 8.0 MAMP, baza `zawodozapis_test`): **56/56 OK**. Kontrola negatywna: po usunięciu `lockForUpdate()` test wyścigu zawodzi (nadsprzedaż), po przywróceniu przechodzi.
- `php artisan migrate` na `zawodozapis_dev` po kopii `backups/zawodozapis_dev-2026-12-04-pre-etap5.sql.gz` — 3 nowe migracje wykonane, wszystkie addytywne.
- `php artisan route:list` — 90 tras; `php artisan view:cache` — OK; `zawodozapis:doctor` (dev) — 0 błędów krytycznych.
- Ręczny przegląd w przeglądarce na bazie demo: formularz ze zgodami, panel, statystyki, szczegóły zamówienia, konfiguracja 2FA.

## Lista rezerwowa (spec 005)
- Zapis na listę tylko przy pełnej konkurencji z `waitlist_enabled` (lub gdy ktoś już czeka); ochrona przed duplikatami, zgoda na politykę prywatności, limit 10/min.
- Zwolnienie miejsca (anulowanie zamówienia/startu, wygaśnięcie, zwiększenie limitu) → oferta dla pierwszej osoby w kolejce z terminem `ZAWODOZAPIS_WAITLIST_OFFER_HOURS` (domyślnie 24 h, nie dłużej niż zamknięcie zapisów). Aktywna oferta rezerwuje miejsce — liczy się do zajętości.
- Przyjęcie oferty przez podpisany link tworzy zamówienie w tej samej transakcji z blokadą (konkurencja → wpis listy); oferta jednorazowa. Wygasła/odrzucona oferta przechodzi na następną osobę.
- Harmonogram co minutę (`zawodozapis:expire-and-waitlist`) wygasza oferty i zamyka listy zakończonych wydarzeń; anonimizacja obejmuje wpisy listy.
- Panel: `/admin/events/{id}/waitlist` (staff), ręczne przetworzenie i usunięcie wpisu; kolumna w statystykach.
- Testy: `tests/Feature/WaitlistTest.php` — 11 testów. Łącznie **67 testów** (SQLite 66 OK + 1 pominięty; MySQL 67/67).

## Nadal do zrobienia przed GO
- Treść regulaminu i polityki prywatności (organizator/prawnik) i ich publikacja.
- Testy sandbox każdej bramki płatności z publicznym HTTPS (`docs/SANDBOX_TEST_PLAN.md`).
- SMTP z SPF/DKIM/DMARC, `ZAWODOZAPIS_REQUIRE_2FA=true`, `zawodozapis:doctor` zielony na stagingu.
- Backlog kolejnych funkcji: `specs/000-analiza-brakow/analysis.md`.
