-- OTW: Anpassungen nach Feedback. EINMAL ausfuehren.
-- Vorher exportieren (Sicherung). Dann phpMyAdmin > Datenbank otw > Reiter SQL > alles einfuegen > OK.
-- Ersetzt testdaten-challenge.sql (ist hier in Teil 1 enthalten).

-- ===== 1) Testdaten an die Challenge-Regeln anpassen =====
UPDATE Teilnahme SET Anmeldedatum = '2026-09-02' WHERE TeilnahmeID IN (1, 2);
UPDATE Teilnahme SET Anmeldedatum = '2026-11-11' WHERE TeilnahmeID = 3;
UPDATE Teilnahme SET Anmeldedatum = '2026-11-12' WHERE TeilnahmeID = 4;
UPDATE Teilnahme SET Anmeldedatum = '2026-11-18' WHERE TeilnahmeID = 5;
UPDATE Teilnahme SET Anmeldedatum = '2026-12-02' WHERE TeilnahmeID = 6;
DELETE FROM Teilnahme WHERE TeilnahmeID = 7;  -- ohne Bestellung
INSERT INTO Bezahlung (Betrag, Bezahldatum, Bezahlart, BestellID)
SELECT 20.00, '2026-12-02', 'Twint', 8 FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM Bezahlung WHERE BestellID = 8);
UPDATE SocialMediaBeitrag SET TeilnahmeID = 1, Veroeffentlicht_am = '2026-09-08' WHERE BeitragID = 1;
UPDATE SocialMediaBeitrag SET TeilnahmeID = 2, Veroeffentlicht_am = '2026-09-09' WHERE BeitragID = 3;
UPDATE SocialMediaBeitrag SET TeilnahmeID = 4, Veroeffentlicht_am = '2026-11-18' WHERE BeitragID = 4;
UPDATE SocialMediaBeitrag SET TeilnahmeID = 5, Veroeffentlicht_am = '2026-11-24' WHERE BeitragID = 6;

-- ===== 2) Teilnahme gehoert zu genau einer Bestellung =====
ALTER TABLE Teilnahme ADD COLUMN BestellID INT NULL;
UPDATE Teilnahme SET BestellID = ELT(TeilnahmeID, 1, 2, 4, 5, 6, 8) WHERE TeilnahmeID BETWEEN 1 AND 6;
ALTER TABLE Teilnahme MODIFY BestellID INT NOT NULL;
ALTER TABLE Teilnahme
  ADD CONSTRAINT uq_teilnahme_bestellung UNIQUE (BestellID),
  ADD CONSTRAINT fk_teilnahme_bestellung FOREIGN KEY (BestellID) REFERENCES Bestellung (BestellID);

-- ===== 3) Preis zum Bestellzeitpunkt speichern =====
ALTER TABLE Bestellposition ADD COLUMN Einzelpreis DECIMAL(8,2) NULL;
UPDATE Bestellposition bp JOIN Produkt p ON p.ProduktID = bp.ProduktID SET bp.Einzelpreis = p.Preis;

-- ===== 4) Ungueltige Werte auch in der Datenbank verhindern =====
ALTER TABLE Produkt ADD CONSTRAINT chk_produkt_preis CHECK (Preis > 0);
ALTER TABLE Bezahlung ADD CONSTRAINT chk_betrag CHECK (Betrag > 0);
