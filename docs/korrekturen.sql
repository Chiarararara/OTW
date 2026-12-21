-- OTW: Korrekturen (einmal ausfuehren: Datenbank otw links anklicken, Reiter SQL, alles einfuegen, OK)

-- 1) Zahlungsbetrag = Preis des bestellten Sets
UPDATE Bezahlung z
  JOIN Bestellung b ON b.BestellID = z.BestellID
  JOIN Produktset s ON s.SetID = b.SetID
   SET z.Betrag = s.Setpreis;

-- 2) Teilnahme: pro Person nur eine Teilnahme pro Challenge
ALTER TABLE Teilnahme ADD CONSTRAINT uq_teilnahme UNIQUE (KundenID, ChallengeID);

-- 3) Teilnahme: eigene Instagram-Namen und Anmeldedaten
UPDATE Teilnahme SET Instagram_Name = 'green.lunch.days', Anmeldedatum = '2026-09-03' WHERE TeilnahmeID = 1;
UPDATE Teilnahme SET Instagram_Name = 'unterwegs.mit.otw',  Anmeldedatum = '2026-09-10' WHERE TeilnahmeID = 2;
UPDATE Teilnahme SET Instagram_Name = 'lunchbox.love', Anmeldedatum = '2026-09-17' WHERE TeilnahmeID = 3;
UPDATE Teilnahme SET Instagram_Name = 'mia.takes.otw',   Anmeldedatum = '2026-09-24' WHERE TeilnahmeID = 4;
UPDATE Teilnahme SET Instagram_Name = 'take.it.further', Anmeldedatum = '2026-10-02' WHERE TeilnahmeID = 5;
UPDATE Teilnahme SET Instagram_Name = 'daily.otw.vibes',   Anmeldedatum = '2026-10-15' WHERE TeilnahmeID = 6;
UPDATE Teilnahme SET Instagram_Name = 'berry.pink.picnic', Anmeldedatum = '2026-10-20' WHERE TeilnahmeID = 7;

-- 4) Set und Produkt: 1:n (ein Produkt gehoert zu hoechstens einem Set)
ALTER TABLE Produkt ADD COLUMN SetID INT NULL;
UPDATE Produkt p
  JOIN Produktset_Produkt sp ON sp.ProduktID = p.ProduktID
   SET p.SetID = sp.SetID;
ALTER TABLE Produkt ADD CONSTRAINT fk_produkt_set FOREIGN KEY (SetID) REFERENCES Produktset (SetID);
DROP TABLE Produktset_Produkt;

-- 5) Eigenes Bild pro Set
UPDATE Produktset SET Bild = 'img/sets/otw-set-fresh-green.webp'  WHERE SetID = 1;
UPDATE Produktset SET Bild = 'img/sets/otw-set-vanilla-beige.webp' WHERE SetID = 2;
UPDATE Produktset SET Bild = 'img/sets/otw-set-berry-pink.webp'   WHERE SetID = 3;
UPDATE Produktset SET Bild = 'img/sets/otw-set-cloud-grey.webp'   WHERE SetID = 4;
