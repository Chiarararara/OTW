-- OTW: Challenge-Testdaten an die Regeln anpassen
-- phpMyAdmin > Datenbank otw > Reiter SQL > alles einfuegen > OK. Vorher exportieren (Sicherung).
START TRANSACTION;

-- Anmeldung = Tag der Set-Bestellung
UPDATE Teilnahme SET Anmeldedatum = '2026-09-02' WHERE TeilnahmeID IN (1, 2);
UPDATE Teilnahme SET Anmeldedatum = '2026-11-11' WHERE TeilnahmeID = 3;
UPDATE Teilnahme SET Anmeldedatum = '2026-11-12' WHERE TeilnahmeID = 4;
UPDATE Teilnahme SET Anmeldedatum = '2026-11-18' WHERE TeilnahmeID = 5;
UPDATE Teilnahme SET Anmeldedatum = '2026-12-02' WHERE TeilnahmeID = 6;

-- Leon Graf hat keine Bestellung: Teilnahme entfernen (der Kunde bleibt)
DELETE FROM Teilnahme WHERE TeilnahmeID = 7;

-- Jonas Steiner: CHF 20 Anmeldegebuehr nachtragen
INSERT INTO Bezahlung (Betrag, Bezahldatum, Bezahlart, BestellID)
SELECT 20.00, '2026-12-02', 'Twint', 8 FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM Bezahlung WHERE BestellID = 8);

-- Beitraege auf vier Teilnahmen verteilen, innerhalb von 7 Tagen nach Erhalt des Sets
UPDATE SocialMediaBeitrag SET TeilnahmeID = 1, Veroeffentlicht_am = '2026-09-08' WHERE BeitragID = 1;
UPDATE SocialMediaBeitrag SET TeilnahmeID = 2, Veroeffentlicht_am = '2026-09-09' WHERE BeitragID = 3;
UPDATE SocialMediaBeitrag SET TeilnahmeID = 4, Veroeffentlicht_am = '2026-11-18' WHERE BeitragID = 4;
UPDATE SocialMediaBeitrag SET TeilnahmeID = 5, Veroeffentlicht_am = '2026-11-24' WHERE BeitragID = 6;

COMMIT;
