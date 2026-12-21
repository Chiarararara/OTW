-- OTW Umbau (ein Skript, einmal ausfuehren): phpMyAdmin > Datenbank otw > SQL > alles einfuegen > OK
-- Vorher in phpMyAdmin unter Exportieren eine Sicherung machen.

-- ===== Teil A: die 4 Sets =====
ALTER TABLE Produktset DROP FOREIGN KEY Produktset_ibfk_1;
ALTER TABLE Produktset DROP FOREIGN KEY Produktset_ibfk_2;
DELETE FROM Produktset_Produkt;
DELETE FROM Produktset;
ALTER TABLE Produktset DROP COLUMN ChallengeID, DROP COLUMN BestellID;
ALTER TABLE Produktset ADD COLUMN Setname VARCHAR(50) NOT NULL AFTER SetID, ADD COLUMN Farbe VARCHAR(30) NOT NULL AFTER Setname;
INSERT INTO Produktset (SetID, Setname, Farbe, Setpreis, Bild) VALUES
 (1,'Fresh Green Set','Fresh Green',97.60,'img/sets/otw-set.webp'),
 (2,'Vanilla Beige Set','Vanilla Beige',94.60,'img/sets/otw-set.webp'),
 (3,'Berry Pink Set','Berry Pink',88.60,'img/sets/otw-set.webp'),
 (4,'Cloud Grey Set','Cloud Grey',89.60,'img/sets/otw-set.webp');
INSERT INTO Produktset_Produkt (SetID, ProduktID) VALUES
 (1,6),(1,26),(1,38),(1,58),(2,1),(2,21),(2,41),(2,61),(3,15),(3,35),(3,51),(3,55),(4,12),(4,32),(4,48),(4,68);
ALTER TABLE Bestellung ADD COLUMN SetID INT NULL AFTER KundenID;
UPDATE Bestellung SET SetID = ((BestellID - 1) MOD 4) + 1;
ALTER TABLE Bestellung MODIFY SetID INT NOT NULL;
ALTER TABLE Bestellung ADD CONSTRAINT fk_bestellung_set FOREIGN KEY (SetID) REFERENCES Produktset (SetID);

-- ===== Teil B: Teilnahme (Kunde nimmt an Challenge teil) =====
CREATE TABLE Teilnahme (
  TeilnahmeID    INT NOT NULL AUTO_INCREMENT,
  KundenID       INT NOT NULL,
  ChallengeID    INT NOT NULL,
  Anmeldedatum   DATE NULL,
  Instagram_Name VARCHAR(50) NULL,
  PRIMARY KEY (TeilnahmeID),
  CONSTRAINT fk_teilnahme_kunde FOREIGN KEY (KundenID) REFERENCES Kunde (KundenID),
  CONSTRAINT fk_teilnahme_challenge FOREIGN KEY (ChallengeID) REFERENCES Challenge (ChallengeID)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO Teilnahme (KundenID, ChallengeID, Anmeldedatum, Instagram_Name)
SELECT k.KundenID, k.ChallengeID, c.Anmeldedatum, c.Instagram_Name
  FROM Kunde k JOIN Challenge c ON c.ChallengeID = k.ChallengeID
 ORDER BY k.KundenID;

-- Instagram-Beitraege gehoeren zu einer Teilnahme (Testdaten: zur ersten Teilnahme der Challenge)
ALTER TABLE SocialMediaBeitrag ADD COLUMN TeilnahmeID INT NULL;
UPDATE SocialMediaBeitrag s
   SET s.TeilnahmeID = (SELECT MIN(t.TeilnahmeID) FROM Teilnahme t WHERE t.ChallengeID = s.ChallengeID);
ALTER TABLE SocialMediaBeitrag DROP FOREIGN KEY SocialMediaBeitrag_ibfk_1;
ALTER TABLE SocialMediaBeitrag DROP COLUMN ChallengeID;
ALTER TABLE SocialMediaBeitrag MODIFY TeilnahmeID INT NOT NULL;
ALTER TABLE SocialMediaBeitrag ADD CONSTRAINT fk_beitrag_teilnahme FOREIGN KEY (TeilnahmeID) REFERENCES Teilnahme (TeilnahmeID) ON DELETE CASCADE;

ALTER TABLE Kunde DROP FOREIGN KEY Kunde_ibfk_1;
ALTER TABLE Kunde DROP COLUMN ChallengeID;
ALTER TABLE Challenge DROP COLUMN Anmeldedatum, DROP COLUMN Bezahlt, DROP COLUMN Instagram_Name;

-- ===== Teil C: Bezahlung gehoert zur Bestellung =====
ALTER TABLE Bezahlung ADD COLUMN BestellID INT NULL;
UPDATE Bezahlung z SET z.BestellID = (SELECT MIN(b.BestellID) FROM Bestellung b WHERE b.KundenID = z.KundenID);
ALTER TABLE Bezahlung DROP FOREIGN KEY fk_bezahlung_kunde;
ALTER TABLE Bezahlung DROP COLUMN KundenID;
ALTER TABLE Bezahlung MODIFY BestellID INT NOT NULL;
ALTER TABLE Bezahlung ADD CONSTRAINT fk_bezahlung_bestellung FOREIGN KEY (BestellID) REFERENCES Bestellung (BestellID);
ALTER TABLE Bestellung DROP COLUMN Bezahlt;
