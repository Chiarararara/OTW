# OTW – Webprojekt (M290)

Einfache Webseite: Tabellen der Datenbank `otw` anzeigen, bearbeiten, hinzufügen und löschen.

## Struktur
```
index.php        Übersicht aller Tabellen
tabelle.php      Tabelle anzeigen (mit Suche/Sortierung) und Datensätze löschen
bearbeiten.php   Datensatz hinzufügen oder bearbeiten
verbindung.php   Datenbankverbindung (liest config.local.php)
inc/             gemeinsame Funktionen (funktionen, crud, tabellen)
img/, style.css, script.js
config.example.php   Vorlage für die Zugangsdaten
database/, docs/     Schema und Dokumentation (altes Gerüst, ggf. anpassen)
_alt/            früheres Gerüst, nur zur Sicherheit aufbewahrt
```

## Einrichten
1. `config.example.php` nach `config.local.php` kopieren, Passwort eintragen (wird nicht committed).
2. Die Seite läuft nur auf dem Server richtig (die Datenbank liegt dort).

## Täglich arbeiten
1. Fetch origin / Pull origin
2. Dateien bearbeiten
3. Commit to main
4. Push origin
5. In Plesk bei Git: Pull Updates
