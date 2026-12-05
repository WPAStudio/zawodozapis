# Zawodozapis — raport etapu 4B

## Zaimplementowane

- Adapter Paynow API v3 zgodny ze wspólnym kontraktem `PaymentGateway`.
- Rejestracja płatności przez `/v3/payments`, przekierowanie na `redirectUrl`, status polling oraz webhook.
- HMAC-SHA256/Base64 dla Paynow, podpis obejmujący uporządkowane `headers`, `parameters` i `body`.
- `Api-Key`, `Signature` i `Idempotency-Key`; ponowienia tej samej operacji zachowują klucz idempotencji.
- Szyfrowanie Api-Key i Signature-Key w bazie.
- Konfiguracja Przelewy24, Paynow i płatności ręcznej w jednym ekranie.
- Wybór operatora na stronie zamówienia bez zmiany kwoty.
- Historia prób i zdarzeń obu operatorów, idempotentne webhooki oraz obsługa dodatkowych potwierdzeń.
- Zachowana integracja Przelewy24 i płatności ręcznych.

## Migracje

Dodano `2026_10_30_000006_add_paynow_payment_identifiers.php` z `provider_payment_id` i `idempotency_key`. Istniejące dane pozostają zachowane.

## Weryfikacja

- `php artisan test` — 15 testów zaliczonych, w tym wektor podpisu Paynow, Http fake, webhook, duplikat i potwierdzenie po status polling.
- `php artisan view:cache` — poprawnie.
- `php artisan route:list` — poprawnie, 53 trasy.
- `npm run build` — poprawnie; Vite zgłasza tylko opcjonalne ostrzeżenie dotyczące `fontaine`.

## Konfiguracja Paynow Sandbox

1. Utwórz konto Sandbox Paynow.
2. W panelu Paynow pobierz `Api-Key` i `Signature-Key`.
3. W Zawodozapis → Ustawienia → Płatności wybierz Paynow, środowisko Sandbox i zapisz klucze.
4. Ustaw w panelu Paynow adres powiadomień: `POST /platnosci/paynow/powiadomienie`.
5. Udostępnij ten adres przez publiczny HTTPS — `127.0.0.1` nie odbierze webhooka.
6. Wykonaj testową płatność; nie używaj środowiska Sandbox produkcyjnie.

Oficjalne źródła: [Paynow Integration](https://docs.paynow.pl/pl/docs/v3/integration) i [Create a payment](https://docs.paynow.pl/pl/docs/reference/v3/send-payment-request).

## Ograniczenia

- Paynow v3 nie udostępnia dedykowanego `TestAccess`; panel informuje o tym i weryfikacja następuje podczas rejestracji płatności.
- Test współbieżności InnoDB oraz `migrate:status` wymagają dostępnej lokalnej bazy MySQL. W tym środowisku połączenie z `127.0.0.1:8889` jest blokowane.
- Nie implementowano zwrotów, Autopay ani Stripe.
