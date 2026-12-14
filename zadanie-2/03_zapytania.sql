-- Zadanie 2: zapytania A, B, C (po 01_schemat.sql i 02_dane.sql)
-- Standard SQL (FETCH FIRST ... ROW ONLY).

-- ---------------------------------------------------------------------------
-- A. Imie i nazwisko osoby z najwieksza liczba wnucząt plci zenskiej
-- Na danych przykladowych: Piotr Nowak (3: Kasia, Magda, Ola).
-- ---------------------------------------------------------------------------
SELECT p.imie, p.nazwisko
FROM OSOBY p
JOIN OSOBY c
  ON c.matka_id = p.id_osoby OR c.ojciec_id = p.id_osoby
JOIN OSOBY g
  ON (g.matka_id = c.id_osoby OR g.ojciec_id = c.id_osoby)
 AND g.plec = 'K'
GROUP BY p.id_osoby, p.imie, p.nazwisko
ORDER BY COUNT(DISTINCT g.id_osoby) DESC
FETCH FIRST 1 ROW ONLY;


-- ---------------------------------------------------------------------------
-- B. Srednia liczba pracownikow na zlecenie / na UoP we wszystkich firmach
--     oraz srednia pensja dla tych typow umow.
-- ---------------------------------------------------------------------------
SELECT
  AVG(liczba_zlecenie) AS sr_liczba_zlecenie,
  AVG(liczba_uop)      AS sr_liczba_uop,
  (SELECT AVG(pensja) FROM ZATRUDNIENIE WHERE typ_umowy = 'zlecenie')
                       AS sr_pensja_zlecenie,
  (SELECT AVG(pensja) FROM ZATRUDNIENIE WHERE typ_umowy = 'umowa o prace')
                       AS sr_pensja_uop
FROM (
  SELECT
    p.id_firmy,
    COUNT(DISTINCT CASE WHEN z.typ_umowy = 'zlecenie' THEN z.id_osoby END)
      AS liczba_zlecenie,
    COUNT(DISTINCT CASE WHEN z.typ_umowy = 'umowa o prace' THEN z.id_osoby END)
      AS liczba_uop
  FROM PRZEDSIEBIORSTWA p
  LEFT JOIN ZATRUDNIENIE z ON z.id_firmy = p.id_firmy
  GROUP BY p.id_firmy
) t;


-- ---------------------------------------------------------------------------
-- C. Rodzina co najwyzej 2-pokoleniowa z najmniejszymi zarobkami;
--    imie i nazwisko dowolnej osoby z tej rodziny.
--
-- Rodzina 1-pokoleniowa: osoba X + ewentualny malzonek.
-- Rodzina 2-pokoleniowa: powyzsze + wszystkie dzieci (z malzonkami)
--                        ALBO + rodzice.
-- Zarobki rodziny = suma zarobkow czlonkow (zarobki osoby = suma pensji).
-- Na danych przykladowych: Irena Lis (samotna, 800).
-- ---------------------------------------------------------------------------
WITH zarobki AS (
  SELECT o.id_osoby, COALESCE(SUM(z.pensja), 0) AS pensja
  FROM OSOBY o
  LEFT JOIN ZATRUDNIENIE z ON z.id_osoby = o.id_osoby
  GROUP BY o.id_osoby
),
rodziny_1 AS (
  SELECT o.id_osoby AS id_rep, '1' AS typ, o.id_osoby AS czlonek_id
  FROM OSOBY o
  WHERE o.malzonek_id IS NULL OR o.id_osoby < o.malzonek_id
  UNION
  SELECT o.id_osoby, '1', o.malzonek_id
  FROM OSOBY o
  WHERE o.malzonek_id IS NOT NULL AND o.id_osoby < o.malzonek_id
),
rodziny_2_dzieci AS (
  SELECT r.id_rep, '2d' AS typ, r.czlonek_id
  FROM rodziny_1 r
  UNION
  SELECT r.id_rep, '2d', d.id_osoby
  FROM rodziny_1 r
  JOIN OSOBY d ON d.matka_id = r.czlonek_id OR d.ojciec_id = r.czlonek_id
  UNION
  SELECT r.id_rep, '2d', d.malzonek_id
  FROM rodziny_1 r
  JOIN OSOBY d
    ON (d.matka_id = r.czlonek_id OR d.ojciec_id = r.czlonek_id)
   AND d.malzonek_id IS NOT NULL
),
rodziny_2_rodzice AS (
  SELECT r.id_rep, '2r' AS typ, r.czlonek_id
  FROM rodziny_1 r
  UNION
  SELECT r.id_rep, '2r', o.matka_id
  FROM rodziny_1 r
  JOIN OSOBY o ON o.id_osoby = r.czlonek_id
  WHERE o.matka_id IS NOT NULL
  UNION
  SELECT r.id_rep, '2r', o.ojciec_id
  FROM rodziny_1 r
  JOIN OSOBY o ON o.id_osoby = r.czlonek_id
  WHERE o.ojciec_id IS NOT NULL
),
wszystkie AS (
  SELECT * FROM rodziny_1
  UNION ALL
  SELECT * FROM rodziny_2_dzieci
  UNION ALL
  SELECT * FROM rodziny_2_rodzice
),
sumy AS (
  SELECT w.id_rep, w.typ, SUM(z.pensja) AS suma_zarobkow
  FROM (SELECT DISTINCT id_rep, typ, czlonek_id FROM wszystkie) w
  JOIN zarobki z ON z.id_osoby = w.czlonek_id
  GROUP BY w.id_rep, w.typ
)
SELECT o.imie, o.nazwisko
FROM sumy s
JOIN OSOBY o ON o.id_osoby = s.id_rep
ORDER BY s.suma_zarobkow ASC
FETCH FIRST 1 ROW ONLY;
