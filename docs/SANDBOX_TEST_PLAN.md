# Plan testów sandbox płatności

## Wspólne przygotowanie

1. Użyć osobnej bazy testowej MySQL/InnoDB i kopii `.env.example`; nie używać danych produkcyjnych.
2. Uruchomić aplikację pod publicznym HTTPS, np. przez tunel developerski zaakceptowany przez organizatora.
3. W panelu aplikacji włączyć tylko operator testowany w danym scenariuszu.
4. Nie commitować kluczy; wpisać je wyłącznie do lokalnego `.env` lub panelu administratora.
5. Po każdym scenariuszu sprawdzić `payments`, `payment_events`, status zamówienia, statusy wpisów oraz kolejkę poczty.

## Przelewy24

- Środowisko: Sandbox Przelewy24.
- Webhook: `POST /platnosci/przelewy24/powiadomienie`.
- Sprawdzić rejestrację, poprawny TransactionVerify, drugi identyczny webhook, błędny `sign`, błędną kwotę oraz wygasłe zamówienie.
- Potwierdzić w panelu operatora zgodność `sessionId`, `orderId`, kwoty i waluty.

## Paynow

- Środowisko: `api.sandbox.paynow.pl`.
- Webhook: `POST /platnosci/paynow/powiadomienie`.
- Sprawdzić podpis HMAC-SHA256/Base64, stały `Idempotency-Key`, status polling GET, kolejność NEW → CONFIRMED oraz ERROR/CANCELLED.
- Powtórzyć webhook i wysłać webhook z innym `modifiedAt`; sprawdzić pojedyncze potwierdzenie i jedną wiadomość e-mail.

## Autopay

- Środowisko: `https://testpay.autopay.eu`.
- Paywall jest wywoływany formularzem POST z `ServiceID`, `OrderID`, `Amount`, `Currency`, `CustomerEmail` i `Hash`.
- ITN: `POST /platnosci/autopay/itn`, parametr `transactions` zawierający Base64/XML.
- Sprawdzić SHA-256 i SHA-512, PENDING → SUCCESS, FAILURE, ponowienie ITN z tym samym RemoteID, drugi RemoteID po SUCCESS, błędny hash, ServiceID, kwotę i walutę.
- Jeżeli konto ma konfigurację prowizji pokrywanej przez płatnika, najpierw uzyskać od Autopay potwierdzenie modelu `startAmount`; bez tego system ma odrzucać kwotę różną od rozpoczętej transakcji.

## Kryterium zaliczenia

Każdy poprawny SUCCESS daje jeden status `paid`, potwierdza miejsca i wysyła jedną wiadomość. Żaden błędny podpis, kwota, waluta, ServiceID ani XML nie może potwierdzić zamówienia.

## Probe InnoDB

Po utworzeniu wyłącznie dedykowanej bazy testowej można uruchomić podstawowy probe blokady:

```bash
MYSQL_TEST_ALLOW=1 MYSQL_TEST_DATABASE=zawodozapis_test \
MYSQL_TEST_HOST=127.0.0.1 MYSQL_TEST_PORT=8889 \
MYSQL_TEST_USERNAME=root MYSQL_TEST_PASSWORD=root \
/Applications/MAMP/bin/php/php8.3.30/bin/php scripts/mysql_concurrency_test.php
```

Probe tworzy i usuwa tylko tabelę `zawodozapis_concurrency_probe` w wskazanej bazie testowej. Nie uruchamiać go na bazie produkcyjnej.
