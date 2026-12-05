# Feature Specification: Gotowość produkcyjna (MySQL/InnoDB)

**Feature Branch**: `004-gotowosc-produkcyjna` | **Created**: 2026-12-04 | **Status**: Implemented (część wymagająca MySQL — patrz raport)

## User Scenarios & Testing

### User Story 1 — Diagnostyka instalacji (P1)
`php artisan zawodozapis:doctor` sprawdza: APP_KEY, APP_DEBUG=false i HTTPS w produkcji, kolejka ≠ sync, mailer ≠ log/array w produkcji, dane rachunku, połączenie DB i silnik InnoDB, wykonane migracje, opublikowane dokumenty prawne, admini z 2FA, co najmniej jeden aktywny admin, harmonogram. Zwraca kod ≠ 0 przy błędach krytycznych.

### User Story 2 — Testy na MySQL (P1)
`phpunit.mysql.xml` uruchamia cały zestaw na dedykowanej bazie `zawodozapis_test`. Test `MysqlConcurrencyTest` (pomijany poza MySQL) uruchamia dwa procesy rezerwujące ostatnie miejsce przez `RegistrationService` i sprawdza, że powstaje dokładnie jedna rezerwacja.

### User Story 3 — Wymuszenie HTTPS (P1)
W `production` URL-e generowane są jako `https`, nagłówki bezpieczeństwa (HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy) są dodawane przez middleware.

### User Story 4 — Migracje na dev MySQL (P2)
Po backupie `mysqldump` wykonane są oczekujące migracje na `zawodozapis_dev` (tylko lokalnie, za zgodą użytkownika).

## Requirements
- **FR-001** Komenda `zawodozapis:doctor`.
- **FR-002** Middleware `SecurityHeaders`, `URL::forceScheme('https')` w production.
- **FR-003** `phpunit.mysql.xml` + `tests/Feature/MysqlConcurrencyTest.php`.

## Success Criteria
`zawodozapis:doctor` zielony na stagingu; MySQL test przechodzi.
