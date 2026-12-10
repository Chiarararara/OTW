# OTW – Webprojekt (M290)

Einfache Webseite: Tabellen der Datenbank `otw` anzeigen (mit JOIN), Datensätze hinzufügen, bearbeiten und löschen.

## Dateien im Projekt
```
index.php            Startdatei (verbindet mit der Datenbank, listet die Tabellen)
config.example.php   Vorlage für die Zugangsdaten
config.local.php     nur auf dem Server, steht in .gitignore, nie committen
.htaccess            sperrt interne Ordner
.gitignore
README.md
database/, docs/     altes Schema und Doku (bei Bedarf anpassen)
_alt/                früheres Gerüst und frühere Serverseite, nur zur Sicherheit
```

## Was am Schluss gebraucht wird, damit es funktioniert
**Für die Webseite (Pflicht laut Aufgabe)**
- [ ] Tabellen anzeigen, mit mindestens einem JOIN
- [ ] Hinzufügen (INSERT), Bearbeiten (UPDATE), Löschen (DELETE) per POST-Formular
- [ ] HTML, CSS, JavaScript und PHP kombiniert, korrektes HTML
- [ ] Werte nur mit Prepared Statements (`prepare` / `execute`)
- [ ] Ausgabe immer mit `htmlspecialchars()`
- [ ] Tabellennamen aus der URL nur über eine Whitelist (`SHOW TABLES`) zulassen

**Dateien, die dafür üblich sind**
- [ ] `index.php` Übersicht
- [ ] eine Seite pro Aufgabe, z. B. `tabelle.php` (anzeigen/löschen) und `bearbeiten.php` (hinzufügen/ändern)
- [ ] `style.css`, `script.js`
- [ ] Bilder der Produkte (mehr als 50 Produkte laut Aufgabe) im Ordner `img/`

**Auf dem Server**
- [ ] `config.local.php` mit dem Datenbank-Passwort (nur dort)
- [ ] Plesk, Git: nach jedem Push auf "Pull Updates" klicken

**Abgabe (Teams, .zip, Name `Projektarbeit_M290`)**
- [ ] Dokumentation, max. 5 Seiten: Konzept, Logo, Projektname, SQL-Abfragen, Abweichungen
- [ ] ER-Diagramm (Chen) und Schema der Datenbank
- [ ] Webseite als HTML-/PHP-Code
- [ ] SQL-Dump, z. B. `data.sql` (Export der aktuellen Datenbank, mit mehr als 50 Produkten)

## Täglich arbeiten
1. Fetch origin / Pull origin
2. Dateien bearbeiten
3. Commit to main
4. Push origin
5. In Plesk bei Git: Pull Updates
