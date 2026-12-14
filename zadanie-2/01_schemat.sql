-- Zadanie 2: schemat (standard SQL)
--
-- Zalozienie: zarobki osoby = suma pensji ze wszystkich jej umow w ZATRUDNIENIE
-- (nie ma osobnej kolumny zarobkow w OSOBY).

CREATE TABLE OSOBY (
    id_osoby INT PRIMARY KEY,
    imie VARCHAR(50) NOT NULL,
    nazwisko VARCHAR(50) NOT NULL,
    data_urodzenia DATE NOT NULL,
    plec CHAR(1) NOT NULL,
    matka_id INT,
    ojciec_id INT,
    malzonek_id INT UNIQUE,
    CONSTRAINT chk_osoby_plec CHECK (plec IN ('K', 'M')),
    CONSTRAINT chk_osoby_urodzenie CHECK (data_urodzenia > DATE '1900-12-31'),
    CONSTRAINT chk_osoby_nie_soba CHECK (
        matka_id IS DISTINCT FROM id_osoby
        AND ojciec_id IS DISTINCT FROM id_osoby
        AND malzonek_id IS DISTINCT FROM id_osoby
    ),
    CONSTRAINT chk_osoby_rodzice_rozni CHECK (
        matka_id IS NULL
        OR ojciec_id IS NULL
        OR matka_id <> ojciec_id
    ),
    FOREIGN KEY (matka_id) REFERENCES OSOBY(id_osoby),
    FOREIGN KEY (ojciec_id) REFERENCES OSOBY(id_osoby),
    FOREIGN KEY (malzonek_id) REFERENCES OSOBY(id_osoby)
);

CREATE TABLE PRZEDSIEBIORSTWA (
    id_firmy INT PRIMARY KEY,
    nazwa VARCHAR(100) NOT NULL,
    prezes_id INT NOT NULL,
    FOREIGN KEY (prezes_id) REFERENCES OSOBY(id_osoby)
);

CREATE TABLE ZATRUDNIENIE (
    id_zatrudnienia INT PRIMARY KEY,
    id_osoby INT NOT NULL,
    id_firmy INT NOT NULL,
    typ_umowy VARCHAR(20) NOT NULL,
    pensja DECIMAL(10, 2) NOT NULL,
    CONSTRAINT chk_zat_typ_umowy CHECK (typ_umowy IN ('zlecenie', 'umowa o prace')),
    CONSTRAINT chk_zat_pensja CHECK (pensja >= 0),
    FOREIGN KEY (id_osoby) REFERENCES OSOBY(id_osoby),
    FOREIGN KEY (id_firmy) REFERENCES PRZEDSIEBIORSTWA(id_firmy)
);

-- Indeksy pod zapytania A / B / C (uzasadnienie w README.md)
CREATE INDEX idx_osoby_matka    ON OSOBY(matka_id);
CREATE INDEX idx_osoby_ojciec   ON OSOBY(ojciec_id);
CREATE INDEX idx_osoby_plec     ON OSOBY(plec);
CREATE INDEX idx_osoby_malzonek ON OSOBY(malzonek_id);
CREATE INDEX idx_zat_firma_typ  ON ZATRUDNIENIE(id_firmy, typ_umowy);
CREATE INDEX idx_zat_typ        ON ZATRUDNIENIE(typ_umowy);
CREATE INDEX idx_zat_osoba      ON ZATRUDNIENIE(id_osoby);
CREATE INDEX idx_firma_prezes   ON PRZEDSIEBIORSTWA(prezes_id);
