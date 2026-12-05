# Feature Specification: Statystyki i operacje organizatora

**Feature Branch**: `003-statystyki-operacje` | **Created**: 2026-12-04 | **Status**: Implemented

## User Scenarios & Testing

### User Story 1 — Statystyki wydarzenia (P1)
`/admin/events/{id}/stats`: dla każdej konkurencji limit, potwierdzone, zarezerwowane, wolne, przychód opłacony i oczekujący; zamówienia wg statusu; płatności wg operatora; zgłoszenia wg dnia (wykres słupkowy CSS). Dashboard pokazuje skrót per wydarzenie.

### User Story 2 — Lista startowa (P1)
`/admin/events/{id}/start-list`: potwierdzone (opcjonalnie także oczekujące) starty pogrupowane wg konkurencji, posortowane wg slotu i nazwiska, z klubem i licencją; widok do druku (CSS `@media print`) i CSV.

### User Story 3 — Szczegóły zamówienia i operacje (P1)
`/admin/orders/{id}`: dane płatnika, zawodnicy, starty, pozycje, płatności, zgody, historia. Akcje:
- **Wyślij ponownie link** do zamówienia (nowy podpisany link 90 dni, e-mail w kolejce, wpis w historii).
- **Anuluj pojedynczy start**: w zamówieniu oczekującym zmniejsza kwotę zamówienia (blokowane, gdy istnieje rozpoczęta płatność online); w opłaconym zwalnia miejsce i zapisuje kwotę do ręcznego zwrotu. Gdy anulowano wszystkie starty zawodnika → zawodnik anulowany. Transakcja z blokadą.
- Lista zamówień: filtry status/wydarzenie/szukaj.

### User Story 4 — Zgubiony link (P2)
Publiczny formularz `/zamowienia/przypomnij`: e-mail → wysyłka linków do wszystkich zamówień z tego adresu z ostatnich 12 miesięcy. Ta sama odpowiedź niezależnie od istnienia zamówień. Limit 3/min.

### User Story 5 — Eksport (P2)
Eksport CSV zgłoszeń respektuje filtry, zawiera wydarzenie, slot, e-mail płatnika i odpowiedzi formularzy; BOM UTF-8 dla Excela; ochrona przed CSV injection (`=+-@` prefiks `'`).

### Edge Cases
- Anulowanie już anulowanego startu → błąd. Anulowanie w wygasłym/anulowanym zamówieniu → błąd.
- Kwota oczekującego zamówienia nie spada poniżej 0; jeśli spada do 0 → zamówienie `paid`? **Nie** — gdy wszystkie starty anulowane, zamówienie `cancelled`.

## Requirements
- **FR-001** Kolumny `competition_entries`: `cancelled_at`, `cancelled_by`, `cancel_reason`, `refund_due_minor`.
- **FR-002** Każda operacja zapisuje `order_status_histories`.
- **FR-003** Dostęp: rola `staff` i `admin`.

## Success Criteria
Testy: anulowanie startu w oczekującym (kwota), w opłaconym (zwrot, miejsce wolne), blokada przy aktywnej płatności, ponowna wysyłka linku, zgubiony link bez enumeracji, CSV injection, lista startowa.
