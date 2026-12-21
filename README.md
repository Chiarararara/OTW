# OTW – Webprojekt (M290)

Einfache Webseite: Tabellen der Datenbank `otw` anzeigen (mit JOIN), Produkte hinzufügen, bearbeiten und löschen.

## Ordnerstruktur
```
index.php            Webseite (PHP + HTML), Datenbankverbindung und Ansichten
style.css            Aussehen
script.js            JavaScript (Rückfrage vor dem Löschen)
img/                 Produktbilder
config.example.php   Vorlage für die Zugangsdaten
config.local.php     nur auf dem Server, steht in .gitignore, nie committen
docs/                Dokumentation, ER-Diagramm
_alt/                früheres Gerüst des Teams und altes Schema (nur zur Sicherheit)
.htaccess, .gitignore, .gitattributes, .editorconfig, .github/
```

## Hinweis (veraltet)
- [ ] Mehr als 50 Produkte mit Bildern (Bilder in `img/`, Pfad im Feld "Bild")
- [ ] Dokumentation (max. 5 Seiten) und ER-Diagramm (Chen) in `docs/`
- [ ] SQL-Dump `data.sql` aus der Datenbank `otw` exportieren
- [ ] Abgabe als `Projektarbeit_M290.zip` über Teams

## Täglich arbeiten
1. Fetch origin / Pull origin
2. Dateien bearbeiten
3. Commit to main, Push origin
4. In Plesk bei Git: Jetzt Pull ausführen, dann Jetzt bereitstellen
