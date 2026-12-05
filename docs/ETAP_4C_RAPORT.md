# Zawodozapis — Etap 4C

## Zakres

Dodano integrację Autopay Standard Paywall jako trzecią bramkę płatności, bez usuwania Przelewy24, Paynow ani przelewu tradycyjnego.

## Implementacja

- konfiguracja Autopay w panelu administratora: ServiceID, środowisko, klucz wspólny i SHA-256/SHA-512;
- formularz POST do środowiska testowego lub produkcyjnego Autopay;
- identyfikator lokalnej transakcji jest krótkim, unikalnym OrderID;
- kwota jest formatowana z groszy do zapisu dziesiętnego bez floatów;
- endpoint ITN przyjmuje Base64/XML, ogranicza rozmiar, blokuje DOCTYPE/ENTITY i używa parsera `LIBXML_NONET`;
- ITN sprawdza ServiceID, OrderID, kwotę, walutę i hash, a następnie zapisuje zdarzenie idempotentnie po OrderID + RemoteID + status;
- SUCCESS potwierdza płatność tylko raz; późniejsze RemoteID nie obniża statusu opłaconego zamówienia;
- PENDING, SUCCESS i FAILURE mają osobne mapowanie na status płatności;
- callback Autopay zwraca XML `confirmationList` z hash-em potwierdzenia.

## Konfiguracja operatora

Adres ITN należy wpisać w panelu Autopay:

`/platnosci/autopay/itn`

Przed produkcją należy potwierdzić z Autopay właściwą ścieżkę Paywall przypisaną do usługi oraz wykonać test w środowisku testowym z publicznym HTTPS.

## Walidacja

W tym środowisku CLI PHP nie jest dostępne (`php: command not found`), dlatego testy Laravel i cache widoków nie mogły zostać uruchomione w tej sesji. Wcześniejszy stan Etapu 4B miał 15 przechodzących testów i 43 asercje; po uruchomieniu lokalnego PHP należy wykonać:

```bash
php artisan test
php artisan view:cache
npm run build
```

Migracji nie należy uruchamiać bez dostępu do właściwej bazy danych i kopii zapasowej.
