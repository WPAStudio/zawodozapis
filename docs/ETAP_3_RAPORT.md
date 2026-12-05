# Zawodozapis — raport etapu 3

## Zaimplementowane

- Kreator pól formularza dla płatnika, zawodnika i pojedynczego startu.
- Typy: tekst, textarea, liczba, e-mail, telefon, data, lista, radio, checkbox i wielokrotny wybór.
- Opcje wyboru, wartości domyślne, opisy, kolejność, wymagalność, aktywność i reguły min/max.
- Kopiowanie konfiguracji pól między wydarzeniami.
- Walidacja dynamicznych pól po stronie serwera i blokada nieaktywnych/nieznanych pól.
- Zapisywanie odpowiedzi jako migawki definicji pola, dzięki czemu późniejsza edycja konfiguracji nie zmienia historii.
- Publiczne pola płatnika i zawodnika oraz pola pojedynczego startu.
- Panel zgłoszeń: wyszukiwanie, filtry, szczegóły, edycja, historia zmian i eksport CSV.
- Zachowana obsługa grup, limitów, slotów i istniejącego mechanizmu płatności.

## Zmiany bazy

Dodano migrację `2026_10_30_000004_create_registration_form_tables.php` z tabelami `form_fields`, `form_field_options`, `form_answers` i `registration_change_logs`. Migracja nie usuwa istniejących danych.

## Weryfikacja

- `php artisan route:list` — poprawnie.
- `php artisan test` — testy istniejące oraz test dynamicznego pola formularza przechodzą.
- `php artisan view:cache` — poprawnie.
- Składnia PHP — poprawna dla nowych klas.

## Ograniczenia

- `npm run build` wymaga zainstalowanych zależności w `node_modules`; w środowisku bez pakietu `vite` kompilacja nie może zostać wykonana.
- Testy współbieżności blokad MySQL wymagają dostępnej instancji MySQL; testy SQLite sprawdzają logikę transakcyjną, ale nie zastępują testu blokad InnoDB.
- Wersjonowanie dokumentów prawnych i zgód marketingowych pozostaje przygotowane architektonicznie, ale nie jest pełnym modułem tego etapu.

## Rekomendacje

W kolejnym etapie warto dodać wersjonowanie regulaminów i zgód, pełny kreator wieloetapowy z zachowaniem stanu po stronie klienta oraz integracyjny test dwóch równoległych rezerwacji na MySQL/InnoDB.
