# Datenbankmodell OTW – On The Way

Das ER-Diagramm (Chen-Notation) ist in der Projektdokumentation, Kapitel 2.2.

| Tabelle | Zweck |
|---|---|
| `Produkt` | Einzelprodukte (Artikelnummer, Kategorie, Material, Farbe, Grösse, Preis, Bild, SetID – darf leer sein) |
| `Produktset` | die 4 Sets (Setname, Farbe, Setpreis, Bild) |
| `Kunde` | Kundendaten |
| `Bestellung` | Bestellung eines Kunden |
| `Bestellposition` | Zwischentabelle Bestellung ↔ Produkt (n:m): eine Position = ein bestelltes Produkt. Ein Set sind seine 4 Produkte |
| `Bezahlung` | Zahlung zu einer Bestellung (BestellID) |
| `Retoure` | Retouren einer Bestellung |
| `Challenge` | Challenge (Name, Status, Hashtag, Mindestalter) – es können weitere folgen |
| `Teilnahme` | Kunde nimmt an Challenge teil (Anmeldedatum, Instagram-Name) |
| `SocialMediaBeitrag` | Instagram-Beiträge einer Teilnahme |

Beziehungen: Set 1:n Produkt, Bestellung n:m Produkt (über Bestellposition), Kunde 1:n Bestellung,
Bestellung 1:n Bezahlung, Bestellung 1:n Retoure, Kunde 1:n Teilnahme,
Challenge 1:n Teilnahme, Teilnahme 1:n SocialMediaBeitrag.

Man kann Einzelprodukte oder ein ganzes Set bestellen. Die Teilnahme an der Challenge ist freiwillig.

Änderungen an der Datenbank: `docs/aenderungen.sql` (bereits ausgeführt) und `docs/umbau-final.sql` und `docs/korrekturen.sql` und `docs/bestellposition.sql`.
