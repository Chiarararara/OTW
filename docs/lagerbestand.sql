-- Lagerbestand zur Tabelle Produkt hinzufügen (einmal in phpMyAdmin ausführen)
-- Tab "SQL" der Datenbank öffnen, einfügen, "OK" klicken.
ALTER TABLE Produkt
  ADD COLUMN Lagerbestand INT NOT NULL DEFAULT 0 AFTER Preis;

-- Startwert: von jedem Produkt 25 Stück an Lager
UPDATE Produkt SET Lagerbestand = 25;
