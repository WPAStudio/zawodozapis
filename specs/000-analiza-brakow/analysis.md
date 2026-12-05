# Analiza braków i backlog — Zawodozapis (2026-12-04)

Stan wyjściowy: 26 testów zielonych, 54 trasy. Działają: zapisy grupowe (do 10 osób), limity konkurencji/slotów/wydarzenia z blokadami, kreator formularzy, ręczna płatność, Przelewy24, Paynow, Autopay, panel zgłoszeń, eksport CSV, Docker/staging. Raport 4E: **NO-GO dla produkcji**.

## Luki blokujące produkcję (realizowane teraz)

| # | Luka | Dlaczego blokuje | Spec |
|---|------|------------------|------|
| 1 | Brak wersjonowanych regulaminów, polityki prywatności i zapisu zgód | README zakazuje publicznych zapisów bez dokumentów prawnych; RODO art. 7 ust. 1 wymaga wykazania zgody | 001 |
| 2 | Brak resetu hasła, 2FA, ról personelu i logu bezpieczeństwa | Jedno konto bez 2FA kontroluje pieniądze i dane osobowe | 002 |
| 3 | Brak statystyk wydarzenia, listy startowej, ponownego wysłania linku, anulowania pojedynczego startu, szczegółów zamówienia | Codzienna praca organizatora; zgubiony link = brak dostępu do zamówienia | 003 |
| 4 | Migracje 0003–0007 niewykonane na MySQL, brak testu InnoDB, brak kontroli konfiguracji produkcyjnej | Warunek GO z raportu 4E | 004 |

## Znalezione drobne usterki

- Eksport CSV ignoruje filtry z listy zgłoszeń i nie zawiera odpowiedzi z formularza ani slotu.
- ~~`waitlist_enabled` bez logiki listy rezerwowej~~ — zrealizowane w spec 005.
- `RegistrationController::show` ładuje `entries.competition.startSlot` (relacja nie istnieje na Competition) — naprawić na `entries.startSlot`.
- Strona wydarzenia mówi „wyłącznie przelew tradycyjny” nawet gdy bramki online są włączone.
- Dashboard liczy „potwierdzone wpłaty” z sumy zamówień, także bezpłatnych (0 zł — nieszkodliwe), ale bez rozbicia na wydarzenia.
- Statusy wyświetlane surowo (`pending_payment`) zamiast po polsku.

## Backlog na kolejne etapy (nie w tym etapie)

1. ~~**Lista rezerwowa**~~ — **zrobione** (spec 005): kolejka po wyczerpaniu miejsc, automatyczna oferta z terminem po zwolnieniu miejsca.
2. **Zwroty** — częściowe/pełne przez API bramek (P24 refund, Paynow refunds), dziś tylko ręczna adnotacja.
3. **Kody rabatowe i cenniki pakietowe** (np. 3 konkurencje taniej, zniżka klubowa, early bird).
4. **Edycja zgłoszenia przez zawodnika** (zmiana konkurencji/slotu przed terminem, dopłata/różnica).
5. **Check-in w dniu zawodów** — kod QR w e-mailu, skaner w panelu obsługi, status „obecny”.
6. **Publikacja wyników** i import z systemów sędziowskich (CSV), ranking.
7. **Faktury/rachunki** — dane do faktury w formularzu płatnika, eksport do systemu księgowego.
8. **Przypomnienia e-mail** — o zbliżającym się terminie płatności i dniu zawodów.
9. **Publiczna lista startowa** (z opcją ukrycia nazwisk — zgoda RODO).
10. **CMS** — strona główna organizatora, aktualności, galerie, pliki do pobrania.
11. **Stripe / BLIK bezpośredni**, płatność kartą zagraniczną.
12. **Wielojęzyczność** (EN dla zawodów międzynarodowych).
13. **Weryfikacja licencji PZSS / pozwoleń** (dziś pole tekstowe bez walidacji formatu).
14. **Monitoring** — Sentry/health-checks kolejki, alert przy `requires_intervention`.
15. **API dla sędziów/tablic wyników** (tylko odczyt, token).
