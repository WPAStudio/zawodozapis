# Zawodozapis — Etap 4E: audyt i stabilizacja płatności

## A. Stan środowiska

- PHP MAMP: 8.3.30, dostępne pod `/Applications/MAMP/bin/php/php8.3.30/bin/php`.
- `php artisan test`: **16 testów, 52 asercje — OK**.
- `php artisan view:cache`: **OK**.
- `php artisan route:list`: **54 trasy — OK**.
- `npm run build`: **OK**; Vite zgłasza jedynie opcjonalną paczkę `fontaine`.
- `php artisan migrate:status`: odczyt wykonany na MySQL MAMP. Migracje `0001`–`0002` są wykonane; migracje `0003`–`0007`, w tym formularze i płatności, pozostają **Pending**. Nie uruchamiano żadnej migracji.
- `.env` nie był modyfikowany, nie wykonano `migrate:fresh`.

## B. Audyt Przelewy24

Adapter używa SHA-384, sprawdza Merchant/Pos, session, kwotę, walutę, originAmount i podpis webhooka, a następnie wykonuje TransactionVerify. Zdarzenia są idempotentne przez `payment_events`. Test regresyjny poprawnego webhooka, błędnego podpisu i ponowienia przechodzi.

## C. Audyt Paynow

Adapter używa HMAC-SHA256/Base64, stałego Idempotency-Key dla rejestracji, podpisuje żądania API i wykonuje polling statusu przed potwierdzeniem. Webhooki są walidowane na surowym body, paymentId, externalId i statusie. Test podpisu, rejestracji i potwierdzenia przechodzi.

## D. Audyt Autopay

Naprawiono zgodność hash-u z oficjalnym wektorem: pola są łączone separatorem `|`, a następnie dołączany jest separator i klucz wspólny. Parser ITN korzysta z układu `transactionList/serviceID/transactions/transaction`, ogranicza rozmiar, odrzuca DOCTYPE/ENTITY i używa `LIBXML_NONET`. Walidowane są ServiceID, OrderID, RemoteID, kwota, waluta i hash. `SUCCESS` jest jednorazowy, a późniejsze `FAILURE` nie obniża opłaconego zamówienia.

Kwota ITN różna od kwoty startowej jest odrzucana. Obsługa prowizji płatnika wymaga potwierdzonego kontraktu/operatora dotyczącego `startAmount` i nie została domyślona.

## E. Rezerwacje i MySQL

Kod rezerwacji blokuje wydarzenie, konkurencje i sloty w stałej kolejności w transakcji. Potwierdzenie zamówienia i wygaśnięcie także używają `lockForUpdate`. Testy SQLite potwierdzają logikę biznesową, ale nie zastępują testów blokad InnoDB. Testy współbieżności MySQL wymagają osobnej bazy testowej i dwóch połączeń/transakcji; w tej sesji nie uruchomiono ich z powodu niedostępnego połączenia MAMP.

## F. Testy bezpieczeństwa

Webhooki są wyłączone z CSRF tylko na dedykowanych ścieżkach. Ustawienia operatorów są szyfrowane przez `Crypt`. Trasy administracyjne są za middleware `auth`, a linki klienta do płatności i zamówienia są podpisane. Kwota jest pobierana z serwera, nie z formularza klienta. Nie loguje się sekretów ani surowych podpisów.

## G. Testy sandbox

Checklista znajduje się w [SANDBOX_TEST_PLAN.md](SANDBOX_TEST_PLAN.md). Rzeczywiste testy operatorów wymagają kluczy organizatora, aktywnych usług sandbox i publicznego HTTPS, więc nie deklaruję ich wykonania.

## H. Naprawione błędy

- separator w hash-u Autopay;
- odczyt XML ITN z właściwego węzła `transactions/transaction`;
- routing powrotu P24 wskazujący metodę `paymentReturn`;
- ochrona potwierdzonego zamówienia przed późniejszym FAILURE z innego RemoteID;
- test Autopay obejmujący kwoty, wektor hash-u, ITN i idempotencję.

## I. Pozostałe ryzyka

- brak wykonanych blokad na rzeczywistym MySQL/InnoDB;
- brak rzeczywistych transakcji sandbox operatorów;
- ścieżka Paywall Autopay musi być potwierdzona dla konkretnego ServiceID;
- prowizja płatnika wymaga jawnej konfiguracji i testu `startAmount`.

## J. Rekomendacja

**NO-GO dla produkcji** do czasu wykonania testów MySQL/InnoDB i co najmniej jednego pełnego scenariusza sandbox dla każdej bramki. Po pozytywnym przejściu checklisty, bez zmian w walidacji kwot i webhooków, można wydać rekomendację GO.
