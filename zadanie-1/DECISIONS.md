# Decyzje: usługa rezerwacji sal

## Stack technologiczny

| Element | Wybór | Dlaczego |
|---------|--------|----------|
| Język | PHP 8.3+ | Wymaganie zadania; typy i `readonly` bez kombinowania |
| HTTP | Slim 4 + slim/psr7 | Lekki routing i middleware; logika rezerwacji osobno. Laravel/Symfony do trzech endpointów byłby nadmiarem |
| DI | PHP-DI (+ slim-bridge) | Podaje kontrolerom gotowe serwisy (rezerwacje, baza); nie buduję tego ręcznie przy każdym requeście |
| Baza | PostgreSQL 16 + PDO | `TIMESTAMPTZ`, transakcje, `SELECT … FOR UPDATE`; bez ORM = pełna kontrola nad SQL |
| Testy | PHPUnit 11 | Unit + integracja (wyścig rezerwacji, smoke HTTP) |
| Uruchomienie | Docker Compose | Jedno polecenie, jak w wymaganiach |

## Założenia

- Firma ma biura w **Gdańsku** i **Londynie**. Godziny pracy: **8:00–18:00** w czasie lokalnym biura (Polska / Wielka Brytania).
- W bazie czas jest w **UTC**; w odpowiedzi API pokazuję godzinę lokalną biura. Nowe biuro w innej strefie = dopisanie danych do bazy, bez przepisywania logiki.
- Rezerwacja musi zaczynać się i kończyć **tego samego dnia** lokalnego (bez nocnych / wielodniowych spotkań).
- `starts_at` / `ends_at` muszą mieć strefę w stringu (`Z` albo `±HH:MM`). Bez offsetu odrzucam request: inaczej PHP wziąłby domyślną strefę serwera.
- Spotkanie kończące się o 10:00 i kolejne od 10:00: **OK** (brak overlapu). Konflikt tylko przy prawdziwym nachodzeniu.
- Odwołanie najpóźniej **24 h** przed startem (jak w zadaniu). Wartość siedzi przy biurze w bazie (da się zmienić per lokalizacja).
- Nie przyjmuję rezerwacji, które już się skończyły. Weekendy = jak dni robocze (brief milczy o świętach).

Błędy jako JSON + kod HTTP:

| Kod | Kiedy |
|-----|--------|
| **422** | złe dane (brak pól, zły e-mail, poza godzinami) |
| **404** | brak sali / rezerwacji |
| **409** | konflikt (zajęty termin albo za późno na odwołanie) |

## Wiele osób naraz (współbieżność)

Zadanie wymaga, żeby przy jednoczesnych requestach nie wyszły dwie rezerwacje na ten sam czas.

Przy tworzeniu rezerwacji:

1. Transakcja w bazie („albo wszystko, albo nic”).
2. Blokada wybranej sali (`SELECT … FOR UPDATE`), żeby drugi request na tę samą salę poczekał.
3. Sprawdzenie overlapu z istniejącymi rezerwacjami.
4. Zapis albo błąd konfliktu.

Różne sale mogą być rezerwowane równolegle: blokada dotyczy jednej sali, nie całej bazy.

API nie trzyma sesji, więc da się postawić kilka kopii za load balancerem. Przy dużym ruchu wąskim gardłem i tak będzie baza: na popularnej sali requesty ustawią się w kolejkę. To świadoma cena za brak podwójnych rezerwacji (na produkcji: PgBouncer, replica do odczytu, cache slotów).

## Co świadomie pominąłem

- Logowanie i uprawnienia: zadanie mówi, że nie są wymagane.
- Edycja rezerwacji (`PATCH`), cykliczne spotkania, święta.
- Frontend: ma być samo API.
- Rzeczy typowo produkcyjne (mocniejszy constraint w bazie, twardsze reguły czasu, auth, OpenAPI itd.): opisuję niżej.

Chciałem domknąć wymagania zadania czytelnie, a nie rozbudowywać system poza brief.

## Co zrobiłbym inaczej na produkcji

### Baza i spójność

- Constraint overlap w Postgresie (`EXCLUDE USING gist` + `btree_gist` na `room_id` i `tstzrange`): dziś chroni aplikacja; na produkcji baza jako druga linia obrony.
- Soft-delete / status `cancelled` zamiast twardego `DELETE` (historia zostaje).
- Klucz idempotencji przy `POST /reservations`, żeby retry klienta nie dublował rezerwacji.
- Przy dużej historii: partycjonowanie tabeli (np. po miesiącach).
- Przy wielu kopiach API: pula połączeń (np. PgBouncer), ewentualnie replica tylko do odczytu.

### Czas i kalendarz

- Wymagać `starts_at` w przyszłości (dziś odrzucam tylko gdy `ends_at` jest w przeszłości, więc da się zarezerwować slot już trwający).
- Harmonogram per dzień tygodnia, święta, zamknięcia; min/max długość spotkania.
- Spotkania wielodniowe / nocne, jeśli biznes tego potrzebuje.
- Testy zmiany czasu (DST) w CI dla UE i UK.

### Skala, obserwowalność, bezpieczeństwo

- Więcej replik API + zarządzany Postgres; cache wolnych slotów (Redis) czyszczony po create/cancel.
- Limit zapytań per IP / e-mail.
- Logi z ID requestu, metryki (latencja, ile `409`, czas czekania na lock).
- Auth (JWT/OIDC) i role: kto może anulować czyją rezerwację.

### Produkt / API

- `PATCH` rezerwacji z ponownym sprawdzeniem overlapu; lista z filtrami i stronicowaniem.
- Maile o utworzeniu/odwołaniu przez kolejkę, nie synchronicznie w requeście.
- Rezerwacje cykliczne; OpenAPI i testy kontraktu.
- Multi-tenancy, jeśli produkt wyjdzie poza jedną firmę.

### Jakość i operacje

- Postgres w CI; więcej testów brzegowych overlapu i awarii w środku transakcji; test obciążeniowy na jedną salę.
- Środowiska local / staging / prod; backup z możliwością odtworzenia w czasie; migracje bez downtime; feature flagi na reguły biur.

## Jak uruchomić

```bash
# aplikacja
docker compose up --build

# testy (przy działającym stacku)
docker compose exec app vendor/bin/phpunit
```

API: http://localhost:8080
