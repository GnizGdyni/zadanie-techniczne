# Zadanie 1 – API rezerwacji sal konferencyjnych

REST API (PHP 8.3, Slim, PostgreSQL). Bez frontendu.

## Struktura

```
bin/          migracje przy starcie
config/       kontener DI, routing, ustawienia
database/     schema SQL + seed biur/sal
docker/       entrypoint kontenera
public/       front controller (index.php)
src/          kod aplikacji
  Domain/           reguły (czas, overlap, anulowanie)
  Application/      use case'y + porty
  Infrastructure/   PDO, zegar systemowy
  Http/             kontrolery, JSON, błędy
tests/        unit + integracja (PHPUnit)
DECISIONS.md  założenia i decyzje
```

## Stack

- PHP 8.3, Slim 4, PHP-DI, PDO
- PostgreSQL 16
- Docker Compose
- PHPUnit

## Uruchomienie

Z katalogu `zadanie-1/`:

```bash
docker compose up --build
```

API: http://localhost:8080

Health check: `GET /health`

## ID z seeda

| Zasób | ID |
|-------|-----|
| Biuro Gdańsk | `11111111-1111-1111-1111-111111111111` |
| Biuro Londyn | `22222222-2222-2222-2222-222222222222` |
| Sala Gdańsk Baltic | `aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaa1` |
| Sala Londyn Thames | `bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbb1` |

## Przykładowe wywołania

```bash
curl -s http://localhost:8080/offices

# starts_at / ends_at muszą mieć strefę czasową (Z albo ±HH:MM)
curl -s -X POST http://localhost:8080/reservations \
  -H "Content-Type: application/json" \
  -d "{\"room_id\":\"aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaa1\",\"starts_at\":\"2027-06-15T09:00:00+02:00\",\"ends_at\":\"2027-06-15T10:00:00+02:00\",\"email\":\"jan@example.com\",\"title\":\"Planning\"}"

curl -s "http://localhost:8080/rooms/aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaa1/availability?date=2027-06-15"

curl -s -X DELETE http://localhost:8080/reservations/{id}
```

Główne endpointy:

- `POST /reservations` – rezerwacja sali
- `GET /rooms/{id}/availability?date=RRRR-MM-DD` – wolne przedziały
- `DELETE /reservations/{id}` – odwołanie (najpóźniej 24 h przed startem)

Dodatkowo (katalog): `GET /offices`, `GET /rooms`.

## Testy

```bash
docker compose exec app vendor/bin/phpunit
```

## Dokumentacja

Założenia, pominięcia, produkcja i stack: [DECISIONS.md](DECISIONS.md).
