# Datenbankmodell OTW – On The Way

Das ER-Diagramm (Chen-Notation) ist in der Projektdokumentation, Kapitel 2.2.

| Tabelle | Zweck |
|---|---|
| `Produkt` | Einzelprodukte (Artikelnummer, Kategorie, Material, Farbe, Grösse, Preis, Bild) |
| `Produktset` | die 4 Sets (Setname, Farbe, Setpreis, Bild) |
| `Produktset_Produkt` | Zwischentabelle Set ↔ Produkt (n:m), nur SetID und ProduktID |
| `Challenge` | Instagram-Challenge |
| `Kunde` | Kundendaten, gehört zu einer Challenge |
| `Bestellung` | Bestellung, gehört zu einem Kunden und enthält ein Set (SetID) |
| `Bezahlung` | Zahlungen eines Kunden |
| `Retoure` | Retouren einer Bestellung |
| `SocialMediaBeitrag` | Instagram-Beiträge einer Challenge |

Beziehungen: Produkt n:m Set, Set 1:n Bestellung, Kunde 1:n Bestellung,
Kunde 1:n Bezahlung, Bestellung 1:n Retoure, Challenge 1:n Kunde, Challenge 1:n SocialMediaBeitrag.

Änderungen an der Datenbank: siehe `docs/aenderungen.sql` und `docs/sets-umbau.sql`.
