# Implementation Plan: Statystyki i operacje organizatora

## Summary
`EventStatsService` (agregaty zapytaniami SQL), `Admin\EventReportController` (stats, start-list, start-list.csv), rozbudowa `Admin\OrderController` (index z filtrami, show, resendLink, cancelEntry, anonymize), `RegistrationService::cancelEntry`, `Site\OrderLinkController` (zgubiony link), `OrderLinksMail`, `CsvWriter` z ochroną przed injection.

## Constitution Check
I ✔ (anulowanie = status, nie usuwanie) · II ✔ (kwoty w groszach) · III ✔ (blokady w cancelEntry) · VII ✔ (`AdminOperationsTest`).

## Project Structure
- `database/migrations/2026_12_04_000003_add_cancellation_to_competition_entries.php`
- `app/Services/{EventStatsService,CsvWriter}.php`, `app/Mail/OrderLinksMail.php`
- `app/Http/Controllers/Admin/EventReportController.php`, `app/Http/Controllers/Site/OrderLinkController.php`
- widoki `admin/events/stats`, `admin/events/start-list`, `admin/orders/*`, `site/order-links`, `emails/order-links`
