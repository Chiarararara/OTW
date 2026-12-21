# Datenbankmodell OTW – On The Way

Das ER-Diagramm (Chen-Notation) ist in der Projektdokumentation, Kapitel 2.2.

| Tabelle | Zweck |
|---|---|
| `Produkt` | Einzelprodukte (Artikelnummer, Kategorie, Material, Farbe, Grösse, Preis, Bild) |
| `Produktset` | die 4 Sets (Setname, Farbe, Setpreis, Bild) |
| `Produktset_Produkt` | Zwischentabelle Set ↔ Produkt (n:m), nur SetID und ProduktID |
| `Kunde` | Kundendaten |
| `Bestellung` | Bestellung eines Kunden, enthält ein Set (SetID) |
| `Bezahlung` | Zahlung zu einer Bestellung (BestellID) |
| `Retoure` | Retouren einer Bestellung |
| `Challenge` | Challenge (Name, Status, Hashtag, Mindestalter) – es können weitere folgen |
| `Teilnahme` | Kunde nimmt an Challenge teil (Anmeldedatum, Instagram-Name) |
| `SocialMediaBeitrag` | Instagram-Beiträge einer Teilnahme |

Beziehungen: Produkt n:m Set, Set 1:n Bestellung, Kunde 1:n Bestellung,
Bestellung 1:n Bezahlung, Bestellung 1:n Retoure, Kunde 1:n Teilnahme,
Challenge 1:n Teilnahme, Teilnahme 1:n SocialMediaBeitrag.

Bestellt werden die vier Sets. Die Einzelprodukte sind im Katalog (Tabelle Produkt) erfasst.

Änderungen an der Datenbank: `docs/aenderungen.sql` (bereits ausgeführt) und `docs/umbau-final.sql`.
