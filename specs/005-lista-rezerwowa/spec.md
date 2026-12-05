# Feature Specification: Lista rezerwowa

**Feature Branch**: `005-lista-rezerwowa` | **Created**: 2026-12-04 | **Status**: Implemented

## User Scenarios & Testing

### User Story 1 — Zapis na listę rezerwową (P1)
Gdy konkurencja z włączoną listą rezerwową (`waitlist_enabled`) nie ma wolnych miejsc, a zapisy są otwarte, strona zawodów pokazuje formularz „Zapisz na listę rezerwową” (imię, nazwisko, klub, e-mail, telefon, akceptacja polityki prywatności, jeśli opublikowana). Osoba dostaje e-mail z prywatnym linkiem do statusu (pozycja w kolejce, rezygnacja).

**Acceptance**:
1. Konkurencja ma wolne miejsca → zapis na listę odrzucony („są wolne miejsca, zapisz się normalnie”).
2. Lista wyłączona → 404/odmowa.
3. Ta sama osoba (e-mail + imię + nazwisko) czeka już w tej konkurencji → odmowa duplikatu.

### User Story 2 — Automatyczna oferta (P1)
Gdy zwolni się miejsce (wygaśnięcie lub anulowanie zamówienia, anulowanie startu, zwiększenie limitu), system w ciągu minuty oferuje je pierwszej czekającej osobie: status `offered`, termin `offer_expires_at` (domyślnie `ZAWODOZAPIS_WAITLIST_OFFER_HOURS=24`, nie później niż zamknięcie zapisów), e-mail z linkiem. Oferowane miejsce wlicza się do obłożenia — zwykły formularz go nie zajmie.

### User Story 3 — Przyjęcie oferty (P1)
Link prowadzi do formularza zgłoszenia z danymi z listy, zablokowaną konkurencją, wyborem godziny (jeśli wymagana), polami organizatora i zgodami. Zgłoszenie tworzy zwykłe zamówienie (`pending_payment` lub `paid` gdy bezpłatne) z rezerwacją wg standardowych zasad płatności. Wpis listy → `accepted`, powiązany z zamówieniem.

**Acceptance**: po terminie → odmowa i oferta przechodzi dalej; drugi raz → odmowa; oferta zarezerwowała miejsce nawet przy pełnej konkurencji.

### User Story 4 — Rezygnacja i obsługa (P2)
Osoba może zrezygnować z listy lub z oferty (miejsce przechodzi dalej). Personel widzi listę rezerwową wydarzenia (kolejność, status, termin oferty), może usunąć wpis lub ręcznie przetworzyć kolejkę. Statystyki pokazują liczbę czekających.

### Edge Cases
- Zapisy zamknięte → brak nowych ofert; aktywne oferty wygasają normalnie.
- Konkurencja bez limitu → lista niepotrzebna (formularz nieaktywny).
- Wyścig: dwa procesy przetwarzające kolejkę → blokada wiersza konkurencji; każda wolna pozycja oferowana raz.
- Limit ogólny wydarzenia (`events.capacity`) nadal sprawdzany przy przyjęciu oferty.

## Requirements
- **FR-001** Tabela `waitlist_entries` (public_id, event_id, competition_id, imię, nazwisko, klub, e-mail, telefon, status, offered_at, offer_expires_at, order_id, privacy_document_id, ip, timestamps) z `restrictOnDelete`.
- **FR-002** `Competition::occupied*()` wliczają aktywne oferty.
- **FR-003** `RegistrationService::createManualOrder` przyjmuje `waitlist_entry` w kontekście: w transakcji blokuje wpis, sprawdza ofertę i nie liczy własnej rezerwacji do limitu.
- **FR-004** `WaitlistService::process()` (harmonogram co minutę oraz po operacjach zwalniających miejsca) wygasza przeterminowane oferty i składa nowe.
- **FR-005** Dane z listy podlegają anonimizacji razem z wydarzeniem (retencja).

## Success Criteria
Testy: zapis tylko przy pełnej konkurencji, duplikat, oferta po zwolnieniu, oferta blokuje zwykły zapis, przyjęcie przy pełnej konkurencji, wygaśnięcie → kolejna osoba, rezygnacja, termin nieprzekraczający zamknięcia zapisów, rola obsługi widzi listę.

## Assumptions
- Lista prowadzona na poziomie konkurencji (nie pojedynczego slotu); godzinę startu wybiera się przy przyjęciu oferty spośród slotów z wolnymi miejscami.
- Jedna osoba = jeden wpis = jedno miejsce (bez grup na liście rezerwowej).
