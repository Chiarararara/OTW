-- OTW: Teilnahme wird in Bestellung zusammengelegt (keine 1:1-Beziehung mehr). EINMAL ausfuehren.
-- Vorher exportieren (Sicherung). Dann phpMyAdmin > Datenbank otw > SQL > alles einfuegen > OK.

-- 1) Angaben zur Teilnahme in die Bestellung uebernehmen
ALTER TABLE Bestellung
  ADD COLUMN ChallengeID INT NULL,
  ADD COLUMN Anmeldedatum DATE NULL,
  ADD COLUMN Instagram_Name VARCHAR(50) NULL;
UPDATE Bestellung b JOIN Teilnahme t ON t.BestellID = b.BestellID
   SET b.ChallengeID = t.ChallengeID, b.Anmeldedatum = t.Anmeldedatum, b.Instagram_Name = t.Instagram_Name;
ALTER TABLE Bestellung
  ADD CONSTRAINT uq_kunde_challenge UNIQUE (KundenID, ChallengeID),
  ADD CONSTRAINT fk_bestellung_challenge FOREIGN KEY (ChallengeID) REFERENCES Challenge (ChallengeID),
  ADD CONSTRAINT chk_teilnahme CHECK (ChallengeID IS NULL OR (Anmeldedatum IS NOT NULL AND Instagram_Name IS NOT NULL));

-- 2) Instagram-Beitraege haengen jetzt an der Bestellung
ALTER TABLE SocialMediaBeitrag ADD COLUMN BestellID INT NULL;
UPDATE SocialMediaBeitrag s JOIN Teilnahme t ON t.TeilnahmeID = s.TeilnahmeID SET s.BestellID = t.BestellID;
ALTER TABLE SocialMediaBeitrag DROP FOREIGN KEY fk_beitrag_teilnahme;
ALTER TABLE SocialMediaBeitrag DROP COLUMN TeilnahmeID, MODIFY BestellID INT NOT NULL;
ALTER TABLE SocialMediaBeitrag
  ADD CONSTRAINT fk_beitrag_bestellung FOREIGN KEY (BestellID) REFERENCES Bestellung (BestellID) ON DELETE CASCADE;

-- 3) Alte Tabelle entfernen
DROP TABLE Teilnahme;

-- 4) Historischer Preis ist jetzt Pflicht
ALTER TABLE Bestellposition MODIFY Einzelpreis DECIMAL(8,2) NOT NULL;
