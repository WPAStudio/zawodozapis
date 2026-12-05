# Zawodozapis

System zapisów na zawody strzeleckie — osobna instalacja dla każdego organizatora. Zawodnicy zapisują się bez zakładania konta, organizator prowadzi wydarzenia, płatności i listy startowe w panelu.

[![Buy Me a Coffee](https://img.shields.io/badge/Buy%20me%20a%20coffee-FFDD00?style=for-the-badge&logo=buymeacoffee&logoColor=black)](https://buymeacoffee.com/TWOJA_NAZWA)

> Status: wersja pilotażowa / staging. Przed uruchomieniem produkcyjnym przeczytaj [docs/ETAP_5_RAPORT.md](docs/ETAP_5_RAPORT.md) (sekcja „Nadal do zrobienia przed GO”).

## Funkcje

**Dla zawodników**
- Lista wydarzeń i strona zawodów z konkurencjami, cenami i zajętością miejsc.
- Zgłoszenie grupowe (do 10 osób w jednym zamówieniu), wybór wielu konkurencji i slotów startowych.
- Formularze z dodatkowymi polami definiowanymi przez organizatora.
- Akceptacja wersjonowanych regulaminów i polityki prywatności z zapisem dowodu zgody (RODO).
- Dostęp do zamówienia przez podpisany link z e-maila; odzyskiwanie zgubionych linków.
- **Lista rezerwowa** — automatyczna oferta z terminem po zwolnieniu miejsca.

**Płatności**
- Przelew tradycyjny potwierdzany ręcznie.
- Bramki online: Przelewy24, Paynow, Autopay (weryfikacja podpisów, idempotentne webhooki).
- Automatyczne wygasanie nieopłaconych rezerwacji.

**Dla organizatora**
- Wydarzenia, konkurencje, limity (konkurencja / slot / wydarzenie), kreator formularzy.
- Statystyki wydarzenia, lista startowa (druk i CSV), eksport zgłoszeń.
- Szczegóły zamówienia: anulowanie pojedynczego startu, ponowne wysłanie linku, anonimizacja.
- Role `admin` i `staff`, 2FA (TOTP + kody odzyskiwania), reset hasła, log zdarzeń bezpieczeństwa.
- Komenda diagnostyczna `php artisan zawodozapis:doctor`.

## Zasady techniczne

- Ceny w groszach (integer), kwotę liczy wyłącznie backend.
- Rezerwacja miejsc atomowo: transakcje i `lockForUpdate()`; test wyścigu na MySQL/InnoDB.
- Osobne statusy zamówienia, płatności, zgłoszenia i startu.
- Brak kaskadowego usuwania opłaconej historii; tylko addytywne migracje.

## Stos

Laravel 13, PHP 8.3+, MySQL 8 (testy: SQLite in-memory + osobny zestaw na MySQL), Blade, kolejka i harmonogram Laravel, Docker (staging).

## Uruchomienie lokalne

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan zawodozapis:admin   # tworzy konto administratora
php artisan serve
```

Potrzebne są też procesy w tle:

```bash
php artisan queue:work
php artisan schedule:work
```

Konfiguracja aplikacji: `config/zawodozapis.php` i zmienne `ZAWODOZAPIS_*` w `.env.example`.

## Testy

```bash
php artisan test                              # SQLite
vendor/bin/phpunit -c phpunit.mysql.xml       # MySQL, baza *_test
```

## Wdrożenie

Staging w Dockerze: [docs/DEPLOYMENT_DOCKER_UBUNTU.md](docs/DEPLOYMENT_DOCKER_UBUNTU.md). Plan testów bramek w trybie sandbox: [docs/SANDBOX_TEST_PLAN.md](docs/SANDBOX_TEST_PLAN.md).

## Dokumentacja projektu

- Zasady dla współpracowników i agentów: [AGENTS.md](AGENTS.md)
- Specyfikacje funkcji (Spec Kit): [specs/](specs/)
- Raporty etapów: [docs/](docs/)

## Wsparcie

Jeśli projekt Ci się przydał, możesz postawić kawę: [buymeacoffee.com/TWOJA_NAZWA](https://buymeacoffee.com/TWOJA_NAZWA) ☕
