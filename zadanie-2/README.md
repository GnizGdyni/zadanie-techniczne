# Zadanie 2 – SQL / ERD

Projekt bazy: osoby (Polacy urodzeni po 1900), pokrewienstwo, malzenstwa, przedsiebiorstwa i zatrudnienie.

## Zawartosc folderu

| Plik | Opis |
|------|------|
| `ERD.png` | Diagram ERD (klucze i klucze obce) |
| `01_schemat.sql` | Tabele, FK, CHECK, indeksy |
| `02_dane.sql` | Dane przykladowe |
| `03_zapytania.sql` | Zapytania A, B, C |
| `zrzut_bazy.sql` | Zrzut: schemat + dane (do wczytania od zera) |

## Jak uruchomic

Kolejnosc:

```text
01_schemat.sql
02_dane.sql
03_zapytania.sql
```

Albo jednym plikiem: `zrzut_bazy.sql`, potem `03_zapytania.sql`.

SQL jest w standardzie (m.in. `FETCH FIRST 1 ROW ONLY`). Sprawdzone na PostgreSQL.

## Model (krotko)

- **OSOBY** – imie, nazwisko, data urodzenia, plec; opcjonalnie matka, ojciec, malzonek (1:1 przez `malzonek_id UNIQUE`).
- **PRZEDSIEBIORSTWA** – nazwa + dokladnie jeden prezes (`prezes_id`).
- **ZATRUDNIENIE** – osoba moze pracowac w wielu firmach; typ umowy: `zlecenie` / `umowa o prace`; pensja na umowie.

**Zalozenie:** zarobki osoby = suma `pensja` ze wszystkich jej wierszy w `ZATRUDNIENIE` (nie ma osobnej kolumny w `OSOBY`).

## Indeksy (pod A/B/C)

| Indeks | Kolumny | Po co |
|--------|---------|--------|
| `idx_osoby_matka` | `OSOBY(matka_id)` | A, C – szukanie dzieci/wnukow po matce |
| `idx_osoby_ojciec` | `OSOBY(ojciec_id)` | A, C – to samo po ojcu |
| `idx_osoby_plec` | `OSOBY(plec)` | A – filtr wnuczek |
| `idx_osoby_malzonek` | `OSOBY(malzonek_id)` | C – sklady rodzin |
| `idx_zat_firma_typ` | `ZATRUDNIENIE(id_firmy, typ_umowy)` | B – liczenie per firma i typ |
| `idx_zat_typ` | `ZATRUDNIENIE(typ_umowy)` | B – srednie pensje wg typu |
| `idx_zat_osoba` | `ZATRUDNIENIE(id_osoby)` | C – sumowanie zarobkow osoby |
| `idx_firma_prezes` | `PRZEDSIEBIORSTWA(prezes_id)` | spojnosc / lookup prezesa |

PK (`id_osoby`, `id_firmy`, `id_zatrudnienia`) i UNIQUE (`malzonek_id`) i tak daja indeksy.

## Zapytania – wynik na danych przykladowych

- **A** – Piotr Nowak (najwiecej wnuczek: Kasia, Magda, Ola).
- **B** – srednie liczby pracownikow zlecenie/UoP po firmach oraz srednie pensje tych typow umow.
- **C** – Irena Lis (rodzina 1-pokoleniowa, najnizsze zarobki: 800).

## ERD

Plik `ERD.png`: tabele `OSOBY`, `PRZEDSIEBIORSTWA`, `ZATRUDNIENIE`, PK/FK, relacje 1:N oraz self-reference (matka, ojciec, malzonek).
