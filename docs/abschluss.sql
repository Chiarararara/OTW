-- OTW: letzte Korrekturen. Erst NACH bestellposition.sql ausfuehren (Datenbank otw waehlen, Reiter SQL, OK).

-- 1) Challenge-Teilnehmer zahlen fuer ihr Set CHF 20 (nur Set-Bestellungen mit 4 Positionen)
UPDATE Bezahlung z
  JOIN Bestellung b ON b.BestellID = z.BestellID
   SET z.Betrag = 20.00
 WHERE b.KundenID IN (SELECT KundenID FROM Teilnahme)
   AND b.BestellID IN (SELECT BestellID FROM Bestellposition GROUP BY BestellID HAVING COUNT(*) = 4);

-- 2) Bezahlart eintragen (wo noch leer)
UPDATE Bezahlung SET Bezahlart = ELT(1 + MOD(BezahlungID, 3), 'Twint', 'Kreditkarte', 'Rechnung') WHERE Bezahlart IS NULL;
