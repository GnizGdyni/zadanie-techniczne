-- Zadanie 2: dane przykladowe (uruchomic po 01_schemat.sql)
-- Pokrywa: malzenstwa, rodzicow/dzieci/wnuki, wiele umow, prezesa, samotna osobe (Irena).

INSERT INTO OSOBY (id_osoby, imie, nazwisko, data_urodzenia, plec, matka_id, ojciec_id, malzonek_id) VALUES
(1,  'Jan',      'Kowalski',   DATE '1940-01-10', 'M', NULL, NULL, NULL),
(2,  'Anna',     'Kowalska',   DATE '1942-03-15', 'K', NULL, NULL, NULL),
(3,  'Piotr',    'Nowak',      DATE '1938-05-20', 'M', NULL, NULL, NULL),
(4,  'Maria',    'Nowak',      DATE '1941-07-25', 'K', NULL, NULL, NULL);

INSERT INTO OSOBY (id_osoby, imie, nazwisko, data_urodzenia, plec, matka_id, ojciec_id, malzonek_id) VALUES
(5,  'Tomasz',   'Kowalski',   DATE '1965-02-01', 'M', 2, 1, NULL),
(6,  'Ewa',      'Kowalska',   DATE '1967-09-12', 'K', 4, 3, NULL),
(7,  'Adam',     'Nowak',      DATE '1970-11-30', 'M', 4, 3, NULL),
(8,  'Zofia',    'Nowak',      DATE '1972-04-18', 'K', NULL, NULL, NULL);

INSERT INTO OSOBY (id_osoby, imie, nazwisko, data_urodzenia, plec, matka_id, ojciec_id, malzonek_id) VALUES
(9,  'Kasia',    'Kowalska',   DATE '1990-06-05', 'K', 6, 5, NULL),
(10, 'Magda',    'Kowalska',   DATE '1992-08-14', 'K', 6, 5, NULL),
(11, 'Marek',    'Kowalski',   DATE '1994-01-22', 'M', 6, 5, NULL),
(12, 'Ola',      'Nowak',      DATE '1995-12-03', 'K', 8, 7, NULL),
(13, 'Paweł',    'Nowak',      DATE '1998-03-09', 'M', 8, 7, NULL);

INSERT INTO OSOBY (id_osoby, imie, nazwisko, data_urodzenia, plec, matka_id, ojciec_id, malzonek_id) VALUES
(14, 'Irena',    'Lis',        DATE '1980-10-10', 'K', NULL, NULL, NULL);

-- Malzenstwa (oba kierunki)
UPDATE OSOBY SET malzonek_id = 2 WHERE id_osoby = 1;
UPDATE OSOBY SET malzonek_id = 1 WHERE id_osoby = 2;
UPDATE OSOBY SET malzonek_id = 4 WHERE id_osoby = 3;
UPDATE OSOBY SET malzonek_id = 3 WHERE id_osoby = 4;
UPDATE OSOBY SET malzonek_id = 6 WHERE id_osoby = 5;
UPDATE OSOBY SET malzonek_id = 5 WHERE id_osoby = 6;
UPDATE OSOBY SET malzonek_id = 8 WHERE id_osoby = 7;
UPDATE OSOBY SET malzonek_id = 7 WHERE id_osoby = 8;

INSERT INTO PRZEDSIEBIORSTWA (id_firmy, nazwa, prezes_id) VALUES
(1, 'TechPol',   5),
(2, 'BudMax',    7),
(3, 'HandelSA',  1);

INSERT INTO ZATRUDNIENIE (id_zatrudnienia, id_osoby, id_firmy, typ_umowy, pensja) VALUES
(1,  5,  1, 'umowa o prace', 12000.00),
(2,  6,  1, 'umowa o prace',  9000.00),
(3,  7,  2, 'umowa o prace', 11000.00),
(4,  9,  1, 'zlecenie',       3000.00),
(5,  9,  2, 'zlecenie',       2500.00),
(6, 10,  1, 'umowa o prace',  7000.00),
(7, 11,  3, 'zlecenie',       2800.00),
(8, 12,  2, 'umowa o prace',  6500.00),
(9, 13,  3, 'zlecenie',       2200.00),
(10, 1,  3, 'umowa o prace', 15000.00),
(11, 2,  3, 'umowa o prace',  4000.00),
(12, 3,  2, 'umowa o prace',  3500.00),
(13, 4,  2, 'zlecenie',       2000.00),
(14, 14, 3, 'zlecenie',        800.00),
(15, 8,  2, 'umowa o prace',  5000.00);
