# Datenbankmodell OTW – On The Way

Das ER-Diagramm (Chen-Notation) ist in der Projektdokumentation, Kapitel 2.2.

| Tabelle | Zweck |
|---|---|
| `Produkt` | Einzelprodukte (Artikelnummer, Kategorie, Material, Farbe, Grösse, Preis, Lagerbestand, Bild) |
| `Produktset` | die vier festen Sets (Version, Setpreis, Setstatus, Bild) |
| `Produktset_Produkt` | Zwischentabelle Set ↔ Produkt (n:m), nur SetID und ProduktID |
| `Challenge` | Teilnahme an der Instagram-Challenge |
| `Kunde` | Kundendaten, gehört zu einer Challenge |
| `Bestellung` | Bestellung inkl. Retoure-Angaben, gehört zu einem Kunden |
| `SocialMediaBeitrag` | Instagram-Beiträge einer Challenge |

Beziehungen: Produkt n:m Produktset (über `Produktset_Produkt`), Produktset n:1 Challenge,
Produktset n:1 Bestellung, Bestellung n:1 Kunde, Kunde n:1 Challenge, SocialMediaBeitrag n:1 Challenge.

Neues Attribut: `Produkt.Lagerbestand` (INT, nicht negativ), SQL siehe `docs/lagerbestand.sql`.
