-- OTW: Bestellung kann Einzelprodukte und Sets enthalten (Tabelle Bestellposition)
-- Einmal ausfuehren: Datenbank otw links anklicken, Reiter SQL, alles einfuegen, OK.
-- Vorher korrekturen.sql ausfuehren (ist schon passiert) und die Datenbank exportieren.

-- 1) Neue Tabelle: Eine Bestellung hat mehrere Positionen, jede Position ein Produkt
CREATE TABLE Bestellposition (
  PositionID INT NOT NULL AUTO_INCREMENT,
  BestellID  INT NOT NULL,
  ProduktID  INT NOT NULL,
  PRIMARY KEY (PositionID),
  CONSTRAINT fk_position_bestellung FOREIGN KEY (BestellID) REFERENCES Bestellung (BestellID) ON DELETE CASCADE,
  CONSTRAINT fk_position_produkt    FOREIGN KEY (ProduktID) REFERENCES Produkt (ProduktID)
);

-- 2) Die bisherigen Set-Bestellungen uebernehmen: ein Set = seine 4 Produkte
INSERT INTO Bestellposition (BestellID, ProduktID)
SELECT b.BestellID, p.ProduktID
  FROM Bestellung b
  JOIN Produkt p ON p.SetID = b.SetID;

-- 3) Bestellung.SetID wird nicht mehr gebraucht
ALTER TABLE Bestellung DROP FOREIGN KEY fk_bestellung_set;
ALTER TABLE Bestellung DROP COLUMN SetID;

-- 4) Beispiel einer Einzelprodukt-Bestellung (Trinkflasche Edelstahl Fresh Green)
INSERT INTO Bestellung (Bestelldatum, Versanddatum, Bestellstatus, KundenID)
VALUES ('2026-12-05', '2026-12-08', 'versendet', 2);
SET @neu = LAST_INSERT_ID();
INSERT INTO Bestellposition (BestellID, ProduktID) VALUES (@neu, 22);
INSERT INTO Bezahlung (Betrag, Bezahldatum, BestellID) VALUES (29.90, '2026-12-05', @neu);
