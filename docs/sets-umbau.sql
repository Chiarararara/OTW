-- Sets umbauen: Produktset enthält nur noch die 4 Sets, Bestellung zeigt auf ein Set.
-- Einmal in phpMyAdmin (Datenbank otw, Tab SQL) ausführen.
ALTER TABLE Produktset DROP FOREIGN KEY Produktset_ibfk_1;
ALTER TABLE Produktset DROP FOREIGN KEY Produktset_ibfk_2;
DELETE FROM Produktset_Produkt;
DELETE FROM Produktset;
ALTER TABLE Produktset DROP COLUMN ChallengeID, DROP COLUMN BestellID;
ALTER TABLE Produktset ADD COLUMN Setname VARCHAR(50) NOT NULL AFTER SetID, ADD COLUMN Farbe VARCHAR(30) NOT NULL AFTER Setname;
INSERT INTO Produktset (SetID, Setname, Farbe, Setpreis, Bild) VALUES
 (1, 'Fresh Green Set', 'Fresh Green', 97.60, 'img/sets/otw-set.webp'),
 (2, 'Vanilla Beige Set', 'Vanilla Beige', 94.60, 'img/sets/otw-set.webp'),
 (3, 'Berry Pink Set', 'Berry Pink', 88.60, 'img/sets/otw-set.webp'),
 (4, 'Cloud Grey Set', 'Cloud Grey', 89.60, 'img/sets/otw-set.webp');
INSERT INTO Produktset_Produkt (SetID, ProduktID) VALUES
 (1, 6), (1, 26), (1, 38), (1, 58),
 (2, 1), (2, 21), (2, 41), (2, 61),
 (3, 15), (3, 35), (3, 51), (3, 55),
 (4, 12), (4, 32), (4, 48), (4, 68);
ALTER TABLE Bestellung ADD COLUMN SetID INT NULL AFTER KundenID;
UPDATE Bestellung SET SetID = ((BestellID - 1) MOD 4) + 1;
ALTER TABLE Bestellung MODIFY SetID INT NOT NULL;
ALTER TABLE Bestellung ADD CONSTRAINT fk_bestellung_set FOREIGN KEY (SetID) REFERENCES Produktset (SetID);
