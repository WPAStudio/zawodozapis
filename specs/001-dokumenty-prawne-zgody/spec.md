# Feature Specification: Dokumenty prawne i zgody RODO

**Feature Branch**: `001-dokumenty-prawne-zgody` | **Created**: 2026-12-04 | **Status**: Implemented

## User Scenarios & Testing

### User Story 1 — Zawodnik akceptuje aktualne dokumenty (P1)
Zgłaszający widzi w formularzu checkboxy dla każdego opublikowanego dokumentu (regulamin serwisu, polityka prywatności, regulamin zawodów, opcjonalna zgoda marketingowa) z linkiem do treści. Wymagane muszą być zaznaczone.

**Acceptance**:
1. **Given** opublikowany wymagany regulamin, **When** zgłoszenie bez jego akceptacji, **Then** błąd walidacji i brak zamówienia.
2. **Given** akceptacja wszystkich wymaganych, **When** zgłoszenie, **Then** przy zamówieniu zapisana migawka: typ, wersja, tytuł, hash SHA-256 treści, czas, IP, user-agent.
3. **Given** organizator opublikował nową wersję po otwarciu formularza, **When** zgłoszenie z id starej wersji, **Then** błąd „dokument został zaktualizowany”.
4. **Given** zgoda opcjonalna niezaznaczona, **Then** zapis `accepted=false` (dowód odmowy) i zamówienie powstaje.

### User Story 2 — Organizator wersjonuje dokumenty (P1)
Administrator tworzy nową wersję dokumentu (globalnego lub dla wydarzenia), podgląda i publikuje. Opublikowanej wersji nie można edytować; poprzednia przestaje być aktualna.

### User Story 3 — Publiczny podgląd i historia (P2)
`/dokumenty/{typ}` pokazuje aktualną wersję, `/dokumenty/{typ}/wersja/{n}` archiwalną. Strona zamówienia pokazuje zaakceptowane wersje. Panel zamówienia pokazuje zgody.

### User Story 4 — Anonimizacja danych (P2)
Polecenie `zawodozapis:anonymize` anonimizuje dane osobowe zamówień wydarzeń zakończonych dawniej niż N miesięcy (domyślnie 24), zachowując kwoty i statusy. Administrator może zanonimizować pojedyncze zamówienie na wniosek (art. 17), jeżeli nie jest oczekujące.

### Edge Cases
- Brak opublikowanych dokumentów → formularz działa jak dotąd (pilot), widoczna informacja w `zawodozapis:doctor`.
- Dokument wydarzenia i globalny tego samego typu → oba wymagane.
- Ten sam dokument przesłany dwa razy / nieznane id → ignorowane / błąd.

## Requirements
- **FR-001** Tabela `legal_documents` (type, event_id?, version, title, body, is_required, published_at, superseded_at, created_by). Unikalne (type, event_id, version).
- **FR-002** Tabela `order_consents` z migawką; `restrictOnDelete` do orders.
- **FR-003** Treść opublikowanej wersji jest niezmienna (model blokuje update `body`/`title` po publikacji).
- **FR-004** Akceptacja zapisywana w tej samej transakcji co zamówienie.
- **FR-005** Tylko rola `admin` zarządza dokumentami.
- **FR-006** Anonimizacja zastępuje imię, nazwisko, klub, e-mail, telefon, odpowiedzi formularzy i IP zgód; zapisuje wpis w historii statusów.

## Success Criteria
- 100% zamówień utworzonych przy opublikowanych dokumentach ma komplet migawek.
- Testy: brak akceptacji, nieaktualna wersja, opcjonalna odmowa, niezmienność, anonimizacja.

## Assumptions
- Treść dokumentów to zwykły tekst z akapitami (bez HTML) — bezpieczne renderowanie przez `e()` + `nl2br`.
- Treść prawną przygotowuje organizator/prawnik; system jej nie generuje.
