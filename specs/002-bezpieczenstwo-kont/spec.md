# Feature Specification: Bezpieczeństwo kont personelu

**Feature Branch**: `002-bezpieczenstwo-kont` | **Created**: 2026-12-04 | **Status**: Implemented

## User Scenarios & Testing

### User Story 1 — Reset hasła (P1)
Personel podaje e-mail, dostaje link (60 min) i ustawia nowe hasło (min. 12 znaków). Odpowiedź jest identyczna dla istniejącego i nieistniejącego e-maila. Limit prób.

### User Story 2 — 2FA TOTP (P1)
Użytkownik w profilu włącza 2FA: skanuje kod QR, potwierdza kodem, otrzymuje 8 kodów odzyskiwania (jednorazowych, przechowywanych jako hash). Logowanie z 2FA wymaga drugiego kroku (kod lub kod odzyskiwania). Wyłączenie wymaga hasła. Gdy `ZAWODOZAPIS_REQUIRE_2FA=true`, użytkownik bez 2FA jest kierowany do konfiguracji przed wejściem do panelu.

**Acceptance**: błędny kod → odmowa i wpis w logu; kod odzyskiwania działa raz; sesja nie jest uwierzytelniona przed drugim krokiem.

### User Story 3 — Role (P1)
Role: `admin` (wszystko) i `staff` (obsługa: zgłoszenia, zamówienia, potwierdzanie wpłat, listy startowe, statystyki). `staff` nie ma dostępu do wydarzeń/konkurencji/formularzy, ustawień płatności, dokumentów prawnych, użytkowników i logu bezpieczeństwa (403). Admin zarządza kontami w panelu: tworzy konto (wysyłany link ustawienia hasła), zmienia rolę, blokuje. Nie można zablokować/zdegradować ostatniego aktywnego admina ani siebie.

### User Story 4 — Log zdarzeń bezpieczeństwa (P2)
Zapis: logowanie udane/nieudane, wylogowanie, blokada konta, 2FA włączone/wyłączone/błędny kod/kod odzyskiwania, reset i zmiana hasła, utworzenie/zmiana/blokada użytkownika, zmiana ustawień płatności, publikacja dokumentu. Admin przegląda log z filtrem.

### Edge Cases
- Zablokowane konto nie loguje się i nie resetuje hasła skutecznie; aktywna sesja zostaje przerwana.
- Polecenie konsolowe `zawodozapis:admin` tworzy rolę `admin`.

## Requirements
- **FR-001** Kolumny users: `role` (default `admin` dla istniejących), `is_active`, `two_factor_secret` (zaszyfrowany cast), `two_factor_recovery_codes` (zaszyfrowany JSON hashy), `two_factor_confirmed_at`, `last_login_at`.
- **FR-002** Tabela `security_events` (user_id?, type, email?, ip, user_agent, metadata json, created_at).
- **FR-003** Gates `admin`, `staff`; middleware `can:` na grupach tras.
- **FR-004** TOTP przez `pragmarx/google2fa`, QR przez `bacon/bacon-qr-code` (SVG inline); okno ±1 krok; ochrona przed ponownym użyciem tego samego kodu (zapamiętany ostatni timestamp).
- **FR-005** Limity: login 5/min, 2FA 5/min, reset 3/min.

## Success Criteria
- Testy: reset, 2FA challenge (poprawny, błędny, recovery jednorazowy), role 403, ostatni admin, log zdarzeń.
