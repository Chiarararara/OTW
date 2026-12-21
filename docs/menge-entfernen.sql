-- Spalte Menge aus Produktset_Produkt entfernen (in phpMyAdmin, Tab SQL).
-- Erst ausführen, NACHDEM die neue index.php auf Plesk deployed ist.
ALTER TABLE Produktset_Produkt DROP COLUMN Menge;
