# Implementation Plan: Lista rezerwowa

## Summary
`WaitlistEntry` + migracja; `WaitlistService` (join, process/offer/expire, withdraw, remove); rozszerzenie liczenia obłożenia o aktywne oferty; parametr `waitlist_entry` w `createManualOrder`; `Site\WaitlistController` (join, show, accept, withdraw — podpisane linki); `Admin\WaitlistController`; `WaitlistMail`; harmonogram co minutę; wywołanie `process()` po zdarzeniach zwalniających miejsca (`DB::afterCommit`).

## Constitution Check
I ✔ (wpisy nie są usuwane — status `removed`) · III ✔ (oferty pod blokadą wiersza konkurencji; przyjęcie w transakcji zamówienia) · IV ✔ (osobny status wpisu) · V ✔ (podpisane linki, limit prób) · VI ✔ (polityka prywatności, anonimizacja) · VII ✔ (`WaitlistTest` + przypadek MySQL).

## Lock order
event → competitions → waitlist_entries → slots (createManualOrder); competition → waitlist_entries (process). Brak cyklu.
