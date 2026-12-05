# Implementation Plan: Dokumenty prawne i zgody RODO

## Summary
Nowe tabele `legal_documents` i `order_consents`; `LegalDocumentService` (aktualne dokumenty dla wydarzenia, walidacja akceptacji, zapis migawki w transakcji `RegistrationService`); panel admina `admin/legal-documents`; publiczne `/dokumenty/...`; komenda i akcja anonimizacji (`AnonymizationService`).

## Technical Context
Laravel 13, PHP 8.3, MySQL 8 / SQLite (testy). Bez nowych zależności.

## Constitution Check
I ✔ (restrictOnDelete, migawka) · III ✔ (zapis zgód w tej samej transakcji) · V ✔ (tylko admin) · VI ✔ (wersjonowanie, hash, anonimizacja) · VII ✔ (testy w `LegalConsentTest`).

## Project Structure
- `database/migrations/2026_12_04_000001_create_legal_documents_tables.php`
- `app/Models/{LegalDocument,OrderConsent}.php`
- `app/Services/{LegalDocumentService,AnonymizationService}.php`
- `app/Http/Controllers/Admin/LegalDocumentController.php`, `app/Http/Controllers/Site/LegalDocumentController.php`
- `app/Console/Commands/AnonymizeCommand.php`
- `resources/views/admin/legal-documents/*`, `resources/views/site/legal-document.blade.php`, zmiany w `site/event`, `site/order`
- `tests/Feature/LegalConsentTest.php`
