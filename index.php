<?php
// OTW – Webshop-Verwaltung (angepasst aus dem Bücher-Beispiel)
// Zugangsdaten stehen in config.local.php (nur auf dem Server, nicht in Git).

$konfig = __DIR__ . '/config.local.php';
if (!is_file($konfig)) {
    exit('config.local.php fehlt. Auf dem Server anlegen (Vorlage: config.example.php).');
}
$c = require $konfig;

try {
    $pdo = new PDO(
        "mysql:host={$c['host']};dbname={$c['db']};charset=utf8mb4",
        $c['user'],
        $c['pass'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log($e->getMessage());
    exit('Verbindung zur Datenbank fehlgeschlagen. Bitte config.local.php prüfen.');
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// Produktbilder: werden verkleinert (max. 800 px) und als WebP gespeichert -> schnelle Seite
const BILD_ORDNER = 'img/produkte/';
const BILD_MAX_BYTES = 8 * 1024 * 1024;

// Speichert ein hochgeladenes Bild. Gibt den Pfad zurück, null (kein Bild) oder setzt $meldung bei Fehlern.
function bild_speichern(array $datei, ?string &$meldung): ?string {
    $code = $datei['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($code === UPLOAD_ERR_NO_FILE) { return null; }
    if ($code !== UPLOAD_ERR_OK) { $meldung = 'Das Bild konnte nicht hochgeladen werden.'; return null; }
    if ($datei['size'] > BILD_MAX_BYTES) { $meldung = 'Das Bild ist zu gross (max. 8 MB).'; return null; }
    $info = @getimagesize($datei['tmp_name']);
    $lader = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'];
    if (!$info || !isset($lader[$info[2]]) || !function_exists($lader[$info[2]])) {
        $meldung = 'Nur JPG-, PNG- oder WebP-Bilder sind erlaubt.';
        return null;
    }
    $quelle = $lader[$info[2]]($datei['tmp_name']);
    if (!$quelle) { $meldung = 'Das Bild konnte nicht gelesen werden.'; return null; }
    $faktor = min(1, 800 / max($info[0], $info[1]));
    $breite = max(1, (int)round($info[0] * $faktor));
    $hoehe  = max(1, (int)round($info[1] * $faktor));
    $ziel = imagecreatetruecolor($breite, $hoehe);
    imagefill($ziel, 0, 0, imagecolorallocate($ziel, 255, 255, 255));   // Transparenz -> weiss
    imagecopyresampled($ziel, $quelle, 0, 0, 0, 0, $breite, $hoehe, $info[0], $info[1]);
    if (!is_dir(__DIR__ . '/' . BILD_ORDNER)) { @mkdir(__DIR__ . '/' . BILD_ORDNER, 0755, true); }
    $endung = function_exists('imagewebp') ? 'webp' : 'jpg';
    $pfad = BILD_ORDNER . 'upload-' . bin2hex(random_bytes(6)) . '.' . $endung;   // neuer Name -> kein Cache-Problem
    $ok = $endung === 'webp' ? imagewebp($ziel, __DIR__ . '/' . $pfad, 80) : imagejpeg($ziel, __DIR__ . '/' . $pfad, 82);
    if (!$ok) { $meldung = 'Das Bild konnte nicht gespeichert werden.'; return null; }
    return $pfad;
}

// Löscht eine Bilddatei, aber nur innerhalb von img/produkte/
function bild_loeschen(?string $pfad): void {
    if ($pfad && strpos($pfad, BILD_ORDNER) === 0 && strpos($pfad, '..') === false) {
        $datei = __DIR__ . '/' . $pfad;
        if (is_file($datei)) { @unlink($datei); }
    }
}

// ---------- Serverseitige Prüfungen ----------
class Eingabefehler extends RuntimeException {}

// Prüft die Angaben zu einem Produkt und gibt die SetID (oder null) zurück
function produkt_pruefen(PDO $pdo, array $post, array $kategorien, int $id = 0): ?int {
    if (trim($post['artikelnummer'] ?? '') === '' || trim($post['produktname'] ?? '') === '') {
        throw new Eingabefehler('Artikelnummer und Produktname sind Pflicht.');
    }
    if (!in_array($post['kategorie'] ?? '', $kategorien, true)) { throw new Eingabefehler('Unbekannte Kategorie.'); }
    $preis = $post['preis'] ?? '';
    if (!is_numeric($preis) || $preis <= 0 || $preis > 10000) { throw new Eingabefehler('Der Preis muss grösser als 0 sein.'); }
    $set = (int)($post['setid'] ?? 0);
    if (!$set) { return null; }
    $st = $pdo->prepare('SELECT Farbe FROM Produktset WHERE SetID = ?');
    $st->execute([$set]);
    if ($st->fetchColumn() !== trim($post['farbe'] ?? '')) { throw new Eingabefehler('Die Farbe des Produkts passt nicht zum Set.'); }
    $st = $pdo->prepare('SELECT COUNT(*) FROM Produkt WHERE SetID = ? AND Kategorie = ? AND ProduktID <> ?');
    $st->execute([$set, $post['kategorie'], $id]);
    if ($st->fetchColumn() > 0) { throw new Eingabefehler('Dieses Set hat schon ein Produkt dieser Kategorie.'); }
    return $set;
}

// ---------- Allgemeine Tabellenverwaltung (gilt für alle Tabellen ausser Produkt) ----------
function db_fehler(PDOException $e): string {
    error_log($e->getMessage());
    $code = (int)($e->errorInfo[1] ?? 0);
    if ($code === 1451) { return 'Das kann nicht gelöscht werden, weil der Datensatz noch von anderen Daten verwendet wird.'; }
    if ($code === 1452) { return 'Der gewählte Verweis existiert nicht (Fremdschlüssel).'; }
    if ($code === 1062) { return 'Dieser Wert existiert bereits und muss eindeutig sein.'; }
    return 'Die Änderung konnte nicht gespeichert werden. Bitte die Eingaben prüfen.';
}

// Liest Spalten, Primärschlüssel und Fremdschlüssel einer Tabelle (der Name wurde vorher gegen SHOW TABLES geprüft)
function tabelle_info(PDO $pdo, string $name): array {
    $spalten = $pdo->query("SHOW COLUMNS FROM `$name`")->fetchAll();
    $st = $pdo->prepare('SELECT COLUMN_NAME AS spalte, REFERENCED_TABLE_NAME AS tab, REFERENCED_COLUMN_NAME AS ref
                           FROM information_schema.KEY_COLUMN_USAGE
                          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL');
    $st->execute([$name]);
    $fk = [];
    foreach ($st->fetchAll() as $r) { $fk[$r['spalte']] = [$r['tab'], $r['ref']]; }
    $pk = [];
    foreach ($spalten as $s) { if ($s['Key'] === 'PRI') { $pk[] = $s['Field']; } }
    return ['spalten' => $spalten, 'fk' => $fk, 'pk' => $pk];
}

function ist_auto(array $s): bool { return stripos($s['Extra'], 'auto_increment') !== false; }

function feld_art(array $s, array $fk): string {
    $typ = strtolower($s['Type']);
    if ($s['Field'] === 'Bild') { return 'bild'; }
    if (isset($fk[$s['Field']])) { return 'fk'; }
    if ($typ === 'tinyint(1)') { return 'janein'; }
    if ($typ === 'date') { return 'datum'; }
    if (preg_match('/^(tiny|small|medium|big)?int/', $typ)) { return 'int'; }
    if (preg_match('/^(decimal|float|double)/', $typ)) { return 'dez'; }
    if (strpos($typ, 'text') !== false) { return 'text'; }
    return 'str';
}

// Auswahlliste für Fremdschlüssel: Nummer plus die ersten Textangaben des verknüpften Datensatzes
function fk_optionen(PDO $pdo, string $tab, string $ref): array {
    $opt = [];
    foreach ($pdo->query("SELECT * FROM `$tab` ORDER BY `$ref` LIMIT 500")->fetchAll() as $z) {
        $teile = [];
        foreach ($z as $k => $v) {
            if ($k !== $ref && $v !== null && $v !== '' && !is_numeric($v) && count($teile) < 2) { $teile[] = $v; }
        }
        $opt[(string)$z[$ref]] = $z[$ref] . ($teile ? ' – ' . implode(' ', $teile) : '');
    }
    return $opt;
}

// Ein Eingabefeld ausgeben. $form = id des Formulars (leer = Feld liegt im Formular selbst)
function feld_ausgeben(array $s, array $info, array $optionen, $wert, string $form = ''): void {
    $f = $s['Field'];
    $art = feld_art($s, $info['fk']);
    $attr = $form !== '' ? ' form="' . h($form) . '"' : '';
    $pflicht = ($s['Null'] === 'NO' && $s['Default'] === null && $f !== 'Einzelpreis') ? ' required' : '';   // Einzelpreis wird automatisch ergänzt
    $name = ' name="f[' . h($f) . ']"';
    if ($art === 'bild') {
        if ($wert) { echo '<img class="produkt" src="' . h($wert) . '" alt="" width="64" height="64"><br>'; }
        echo '<input' . $attr . ' type="file" name="bild" accept="image/jpeg,image/png,image/webp">';
        if ($wert) { echo '<label class="klein"><input' . $attr . ' type="checkbox" name="bild_entfernen" value="1"> Bild löschen</label>'; }
    } elseif ($art === 'fk') {
        echo '<select' . $attr . $name . $pflicht . '>';
        if ($s['Null'] === 'YES' || $pflicht === '') { echo '<option value="">–</option>'; }
        foreach ($optionen[$f] ?? [] as $id => $text) {
            echo '<option value="' . h($id) . '"' . ((string)$wert === (string)$id ? ' selected' : '') . '>' . h($text) . '</option>';
        }
        echo '</select>';
    } elseif ($art === 'janein') {
        echo '<select' . $attr . $name . '>';
        echo '<option value="0"' . ((string)$wert === '1' ? '' : ' selected') . '>Nein</option>';
        echo '<option value="1"' . ((string)$wert === '1' ? ' selected' : '') . '>Ja</option>';
        echo '</select>';
    } elseif ($art === 'text') {
        echo '<textarea' . $attr . $name . $pflicht . ' rows="3">' . h($wert) . '</textarea>';
    } else {
        $typ = ['datum' => 'date', 'int' => 'number', 'dez' => 'number', 'str' => 'text'][$art];
        $extra = '';
        if ($art === 'dez') { $extra = ' step="0.01"'; }
        if ($art === 'int') { $extra = ' step="1"'; }
        if ($art === 'str' && preg_match('/\((\d+)\)/', $s['Type'], $m)) { $extra = ' maxlength="' . (int)$m[1] . '"'; }
        echo '<input' . $attr . $name . ' type="' . $typ . '"' . $extra . $pflicht . ' value="' . h($wert) . '">';
    }
}

// Zeigt einen Wert in der Tabelle an
function wert_anzeigen(array $s, array $info, $wert): string {
    $art = feld_art($s, $info['fk']);
    if ($art === 'bild') {
        return $wert ? '<img class="produkt" src="' . h($wert) . '" alt="" width="64" height="64" loading="lazy">' : '';
    }
    if ($art === 'janein') { return $wert === null ? '' : ((string)$wert === '1' ? 'Ja' : 'Nein'); }
    return h($wert);
}

// Liest die Formularwerte; leere Felder werden zu NULL, wenn die Spalte NULL erlaubt
function werte_lesen(array $info, array $post, ?string $altBild, ?string &$meldung): array {
    $werte = [];
    foreach ($info['spalten'] as $s) {
        $f = $s['Field'];
        if (ist_auto($s)) { continue; }
        $art = feld_art($s, $info['fk']);
        if ($art === 'bild') {
            $bild = $altBild;
            $neu = bild_speichern($_FILES['bild'] ?? [], $meldung);
            if ($neu !== null) { $bild = $neu; } elseif (!empty($post['bild_entfernen'])) { $bild = null; }
            $werte[$f] = $bild;
            continue;
        }
        if (!isset($post['f'][$f])) { continue; }
        $v = trim((string)$post['f'][$f]);
        if ($v === '') {
            if ($s['Null'] === 'YES') { $v = null; }
            elseif ($art !== 'str' && $art !== 'text') { continue; }   // Zahl/Datum leer: Standardwert der Datenbank
        }
        if ($art === 'dez' && $v !== null && (!is_numeric($v) || $v <= 0)) {
            throw new Eingabefehler($f . ' muss grösser als 0 sein.');
        }
        $werte[$f] = $v;
    }
    return $werte;
}

function pk_lesen(array $info, array $quelle): array {
    $pk = [];
    foreach ($info['pk'] as $col) { $pk[$col] = (string)($quelle['pk'][$col] ?? ''); }
    return $pk;
}
function pk_where(array $pk): string {
    return implode(' AND ', array_map(fn($c) => "`$c` = ?", array_keys($pk)));
}

$kategorien = ['Lunchbox', 'Trinkflasche', 'Besteckhuelle', 'Tasche'];

// Tabellen der Datenbank (Sicherungstabellen zz_* werden nicht angezeigt)
$tabellen = array_values(array_filter(
    $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN),
    fn($t) => strpos($t, 'zz_') !== 0
));

// 1. Hinzufügen, ändern, löschen (nur per POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aktion = $_POST['aktion'] ?? '';
    $meldung = null;
    $ziel = 'index.php?ansicht=produkte';
    try {
        if ($aktion === 'neu') {
            $setid = produkt_pruefen($pdo, $_POST, $kategorien);
            $bild = bild_speichern($_FILES['bild'] ?? [], $meldung);
            $pdo->prepare('INSERT INTO Produkt (Bild, Artikelnummer, Produktname, Kategorie, Material, Farbe, Groesse, Preis, SetID)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$bild, $_POST['artikelnummer'], $_POST['produktname'], $_POST['kategorie'],
                           $_POST['material'], $_POST['farbe'], $_POST['groesse'], $_POST['preis'], $setid]);
        } elseif ($aktion === 'aendern') {
            $setid = produkt_pruefen($pdo, $_POST, $kategorien, (int)$_POST['id']);
            $st = $pdo->prepare('SELECT Bild FROM Produkt WHERE ProduktID = ?');
            $st->execute([$_POST['id']]);
            $alt = $st->fetchColumn() ?: null;
            $bild = $alt;
            $neu = bild_speichern($_FILES['bild'] ?? [], $meldung);
            if ($neu !== null) {                       // Bild ersetzen
                $bild = $neu;
            } elseif (!empty($_POST['bild_entfernen'])) {   // Bild löschen
                $bild = null;
            }
            $pdo->prepare('UPDATE Produkt SET Bild = ?, Artikelnummer = ?, Produktname = ?, Kategorie = ?,
                                  Material = ?, Farbe = ?, Groesse = ?, Preis = ?, SetID = ? WHERE ProduktID = ?')
                ->execute([$bild, $_POST['artikelnummer'], $_POST['produktname'], $_POST['kategorie'],
                           $_POST['material'], $_POST['farbe'], $_POST['groesse'], $_POST['preis'], $setid, $_POST['id']]);
            if ($bild !== $alt) { bild_loeschen($alt); }   // altes Bild erst nach erfolgreichem UPDATE entfernen
        } elseif ($aktion === 'loeschen') {
            $st = $pdo->prepare('SELECT Bild FROM Produkt WHERE ProduktID = ?');
            $st->execute([$_POST['id']]);
            $alt = $st->fetchColumn() ?: null;
            $pdo->prepare('DELETE FROM Produkt WHERE ProduktID = ?')->execute([$_POST['id']]);
            bild_loeschen($alt);
        } elseif (in_array($aktion, ['t_neu', 't_aendern', 't_loeschen'], true)) {
            $name = $_POST['tabelle'] ?? '';
            if (!in_array($name, $tabellen, true) || $name === 'Produkt') { throw new RuntimeException('Unbekannte Tabelle'); }
            $ziel = 'index.php?ansicht=tabelle&tabelle=' . urlencode($name);
            $info = tabelle_info($pdo, $name);
            $hatBild = in_array('Bild', array_column($info['spalten'], 'Field'), true);
            $pk = pk_lesen($info, $_POST);
            $alt = null;
            if ($aktion !== 't_neu' && $pk) {
                if ($hatBild) {
                    $st = $pdo->prepare("SELECT Bild FROM `$name` WHERE " . pk_where($pk));
                    $st->execute(array_values($pk));
                    $alt = $st->fetchColumn() ?: null;
                }
            }
            if ($aktion === 't_loeschen') {
                if (!$pk) { throw new RuntimeException('Kein Primärschlüssel'); }
                $pdo->prepare("DELETE FROM `$name` WHERE " . pk_where($pk))->execute(array_values($pk));
                bild_loeschen($alt);
            } else {
                $werte = werte_lesen($info, $_POST, $alt, $meldung);
                // Regeln der Challenge: Anmeldedaten vollständig, Beiträge nur zu Challenge-Bestellungen
                if ($name === 'Bestellung') {
                    if (!empty($werte['ChallengeID'])) {
                        if (empty($werte['Anmeldedatum']) || empty($werte['Instagram_Name'])) {
                            throw new Eingabefehler('Für die Challenge braucht es Anmeldedatum und Instagram-Name.');
                        }
                    } else {
                        if ($pk) {
                            $st = $pdo->prepare('SELECT COUNT(*) FROM SocialMediaBeitrag WHERE BestellID = ?');
                            $st->execute([$pk['BestellID']]);
                            if ($st->fetchColumn() > 0) { throw new Eingabefehler('Zu dieser Bestellung gibt es Instagram-Beiträge, die Challenge muss bleiben.'); }
                        }
                        $werte['Anmeldedatum'] = null;
                        $werte['Instagram_Name'] = null;
                    }
                }
                if ($name === 'SocialMediaBeitrag') {
                    $st = $pdo->prepare('SELECT ChallengeID FROM Bestellung WHERE BestellID = ?');
                    $st->execute([$werte['BestellID'] ?? 0]);
                    if (!$st->fetchColumn()) { throw new Eingabefehler('Diese Bestellung nimmt an keiner Challenge teil.'); }
                }
                // Preis zum Bestellzeitpunkt festhalten, falls keiner eingegeben wurde
                if ($name === 'Bestellposition' && empty($werte['Einzelpreis']) && !empty($werte['ProduktID'])) {
                    $st = $pdo->prepare('SELECT Preis FROM Produkt WHERE ProduktID = ?');
                    $st->execute([$werte['ProduktID']]);
                    $werte['Einzelpreis'] = $st->fetchColumn() ?: null;
                }
                if ($aktion === 't_neu') {
                    $cols = array_keys($werte);
                    $sql = $cols
                        ? "INSERT INTO `$name` (`" . implode('`, `', $cols) . '`) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')'
                        : "INSERT INTO `$name` () VALUES ()";
                    $pdo->prepare($sql)->execute(array_values($werte));
                } else {
                    if (!$pk || !$werte) { throw new RuntimeException('Nichts zu ändern'); }
                    $set = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($werte)));
                    $pdo->prepare("UPDATE `$name` SET $set WHERE " . pk_where($pk))
                        ->execute(array_merge(array_values($werte), array_values($pk)));
                    if (array_key_exists('Bild', $werte) && $werte['Bild'] !== $alt) { bild_loeschen($alt); }
                }
            }
        }
        if ($meldung) { $meldung .= ' Alle anderen Angaben wurden gespeichert.'; }
    } catch (PDOException $e) {
        $meldung = db_fehler($e);
    } catch (Eingabefehler $e) {
        $meldung = $e->getMessage();
    } catch (RuntimeException $e) {
        $meldung = 'Die Aktion konnte nicht ausgeführt werden.';
    }
    header('Location: ' . $ziel . ($meldung ? '&meldung=' . urlencode($meldung) : ''));
    exit;
}

// 2. Welche Ansicht?
$ansicht = $_GET['ansicht'] ?? 'produkte';
$zeilen = [];
$edit = null;
$tinfo = null;
$foptionen = [];
$tedit = null;
$extra = [];
$fehler = '';
$hinweis = $_GET['meldung'] ?? '';

try {
    if ($ansicht === 'tabelle') {
        $name = $_GET['tabelle'] ?? '';
        if (!in_array($name, $tabellen, true) || $name === 'Produkt') {   // nur bekannte Tabellen; Produkt hat eine eigene Seite
            $ansicht = 'produkte';
        } else {
            $tinfo = tabelle_info($pdo, $name);
            $ordnung = $tinfo['pk'] ? ' ORDER BY `' . implode('`, `', $tinfo['pk']) . '`' : '';
            $zeilen = $pdo->query("SELECT * FROM `$name`$ordnung LIMIT 200")->fetchAll();
            foreach ($tinfo['spalten'] as $sp) {
                if (isset($tinfo['fk'][$sp['Field']])) {
                    [$ft, $fr] = $tinfo['fk'][$sp['Field']];
                    $foptionen[$sp['Field']] = fk_optionen($pdo, $ft, $fr);
                }
            }
            if (isset($_GET['pk']) && is_array($_GET['pk'])) {       // Zeile, die gerade bearbeitet wird
                $gesucht = pk_lesen($tinfo, $_GET);
                foreach ($zeilen as $z) {
                    $gleich = true;
                    foreach ($gesucht as $c => $v) { if ((string)$z[$c] !== $v) { $gleich = false; } }
                    if ($gleich && $gesucht) { $tedit = $z; break; }
                }
            }
        }
    }
    if ($ansicht === 'bestelluebersicht') {                    // JOIN über Bestellung, Kunde, Bestellposition und Produkt
        $zeilen = $pdo->query(
            "SELECT Nr, Datum, Status, Kunde, Art, Artikel, Produkte, Warenwert, Soll, Bezahlt,
                    CASE WHEN Bezahlt >= Soll AND Soll > 0 THEN CONCAT('bezahlt am ', Zahldatum)
                         WHEN Bezahlt > 0 THEN 'teilweise bezahlt'
                         ELSE 'offen' END AS Zahlung
               FROM (
                 SELECT b.BestellID AS Nr, b.Bestelldatum AS Datum, b.Bestellstatus AS Status,
                        CONCAT(k.Vorname, ' ', k.Nachname) AS Kunde,
                        IF(b.ChallengeID IS NULL, 'Kauf', 'Challenge') AS Art,
                        COUNT(p.ProduktID) AS Artikel,
                        GROUP_CONCAT(p.Produktname ORDER BY p.Kategorie SEPARATOR ', ') AS Produkte,
                        COALESCE(SUM(bp.Einzelpreis), 0) AS Warenwert,
                        IF(b.ChallengeID IS NULL, COALESCE(SUM(bp.Einzelpreis), 0), 20.00) AS Soll,
                        (SELECT COALESCE(SUM(z.Betrag), 0) FROM Bezahlung z WHERE z.BestellID = b.BestellID) AS Bezahlt,
                        (SELECT MAX(z.Bezahldatum) FROM Bezahlung z WHERE z.BestellID = b.BestellID) AS Zahldatum
                   FROM Bestellung b
                   JOIN Kunde k ON k.KundenID = b.KundenID
                   LEFT JOIN Bestellposition bp ON bp.BestellID = b.BestellID
                   LEFT JOIN Produkt p ON p.ProduktID = bp.ProduktID
                  GROUP BY b.BestellID, b.Bestelldatum, b.Bestellstatus, k.Vorname, k.Nachname, b.ChallengeID
               ) AS uebersicht
              ORDER BY Datum DESC, Nr DESC
              LIMIT 200"
        )->fetchAll();
    }
    if ($ansicht === 'produkte') {
        $sets = $pdo->query('SELECT SetID, Setname FROM Produktset ORDER BY SetID')->fetchAll();
        $zeilen = $pdo->query('SELECT p.*, s.Setname FROM Produkt p LEFT JOIN Produktset s ON s.SetID = p.SetID ORDER BY p.Produktname')->fetchAll();
        if (isset($_GET['edit'])) {
            $st = $pdo->prepare('SELECT p.*, s.Setname FROM Produkt p LEFT JOIN Produktset s ON s.SetID = p.SetID WHERE p.ProduktID = ?');
            $st->execute([$_GET['edit']]);
            $edit = $st->fetch() ?: null;
        }
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    $fehler = 'Abfrage fehlgeschlagen. Stimmen Tabellen- und Spaltennamen?';
}

// Hilfsfunktion: beliebige Zeilen als HTML-Tabelle
function tabelle_ausgeben(array $zeilen) {
    if (!$zeilen) { echo '<p>Keine Datensätze.</p>'; return; }
    echo '<input type="search" class="tabellenfilter" placeholder="Tabelle durchsuchen …" aria-label="Tabelle durchsuchen">';
    echo '<table class="sortierbar"><thead><tr>';
    foreach (array_keys($zeilen[0]) as $spalte) { echo '<th>' . h($spalte) . '</th>'; }
    echo '</tr></thead><tbody>';
    foreach ($zeilen as $z) {
        echo '<tr>';
        foreach ($z as $spalte => $wert) {
            if ($spalte === 'Bild' && $wert) {        // Bild-Spalte als Vorschau anzeigen
                echo '<td><img class="produkt" src="' . h($wert) . '" alt="" width="64" height="64" loading="lazy"></td>';
            } else {
                echo '<td>' . h($wert) . '</td>';
            }
        }
        echo '</tr>';
    }
    echo '</tbody></table>';
}
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OTW – Take OTW further</title>
    <link rel="icon" type="image/png" href="img/favicon.png">
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
    <header class="kopf">
        <a href="index.php" class="logo"><img src="img/logo.png" alt="OTW"></a>
        <p class="slogan">Take OTW further.</p>
    </header>
    <nav class="menue verwaltung">
        <?php
        // Menue nach Themen: Name der Tabelle => Beschriftung
        $menue = [
            'Sortiment' => ['Produkt' => 'Produkte', 'Produktset' => 'Produktsets'],
            'Verkauf'   => ['Kunde' => 'Kunden', 'Bestelluebersicht' => 'Bestellübersicht', 'Bestellung' => 'Bestellungen',
                            'Bestellposition' => 'Bestellpositionen', 'Bezahlung' => 'Bezahlungen', 'Retoure' => 'Retouren'],
            'Challenge' => ['Challenge' => 'Challenges', 'SocialMediaBeitrag' => 'Instagram-Beiträge'],
        ];
        foreach ($menue as $gruppe => $eintraege): ?>
            <div class="gruppe">
                <span><?= h($gruppe) ?>:</span>
                <?php foreach ($eintraege as $t => $text):
                    if ($t === 'Produkt') {
                        $url = '?ansicht=produkte'; $aktiv = $ansicht === 'produkte';
                    } elseif ($t === 'Bestelluebersicht') {
                        $url = '?ansicht=bestelluebersicht'; $aktiv = $ansicht === 'bestelluebersicht';
                    } elseif (in_array($t, $tabellen, true)) {
                        $url = '?ansicht=tabelle&tabelle=' . urlencode($t);
                        $aktiv = $ansicht === 'tabelle' && ($_GET['tabelle'] ?? '') === $t;
                    } else {
                        continue;
                    } ?>
                    <a href="<?= h($url) ?>"<?= $aktiv ? ' class="aktiv"' : '' ?>><?= h($text) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </nav>
    <main>

    <?php if ($fehler): ?><p class="fehler"><?= h($fehler) ?></p><?php endif; ?>
    <?php if ($hinweis): ?><p class="fehler"><?= h($hinweis) ?></p><?php endif; ?>

    <?php if ($ansicht === 'produkte'): ?>
        <h1>Produkte verwalten</h1>

        <details class="neu">
            <summary>Neues Produkt hinzufügen</summary>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="aktion" value="neu">
                <p><label>Bild (JPG, PNG, WebP) <input type="file" name="bild" accept="image/jpeg,image/png,image/webp"></label></p>
                <p><label>Artikelnummer <input name="artikelnummer" required maxlength="20"></label></p>
                <p><label>Produktname <input name="produktname" required maxlength="100"></label></p>
                <p><label>Kategorie
                    <select name="kategorie">
                    <?php foreach ($kategorien as $k): ?>
                        <option><?= h($k) ?></option>
                    <?php endforeach; ?>
                    </select></label></p>
                <p><label>Material <input name="material" maxlength="50"></label></p>
                <p><label>Farbe <input name="farbe" maxlength="30"></label></p>
                <p><label>Grösse <input name="groesse" maxlength="10"></label></p>
                <p><label>Preis <input name="preis" type="number" step="0.05" min="0.05" required></label></p>
                <p><label>Set <select name="setid"><option value="">–</option>
                    <?php foreach ($sets as $st): ?><option value="<?= (int)$st['SetID'] ?>"><?= h($st['Setname']) ?></option><?php endforeach; ?>
                    </select></label></p>
                <button>Hinzufügen</button>
            </form>
        </details>

        <?php if ($edit): ?>
        <!-- Formular zum Ändern; die Felder in der Tabellenzeile gehören über form="edit" dazu -->
        <form id="edit" method="post" enctype="multipart/form-data">
            <input type="hidden" name="aktion" value="aendern">
            <input type="hidden" name="id" value="<?= (int)$edit['ProduktID'] ?>">
        </form>
        <?php endif; ?>

        <input type="search" class="tabellenfilter" placeholder="Tabelle durchsuchen …" aria-label="Tabelle durchsuchen">
        <table class="sortierbar">
            <thead><tr><th>Bild</th><th>Artikelnr.</th><th>Name</th><th>Kategorie</th><th>Material</th><th>Farbe</th><th>Grösse</th><th>Preis</th><th>Set</th><th>Aktionen</th></tr></thead>
            <tbody>
            <?php foreach ($zeilen as $p): ?>
                <?php if ($edit && (int)$edit['ProduktID'] === (int)$p['ProduktID']): ?>
                <tr class="bearbeiten">
                    <td>
                        <?php if (!empty($edit['Bild'])): ?><img class="produkt" src="<?= h($edit['Bild']) ?>" alt="" width="64" height="64"><br><?php endif; ?>
                        <input form="edit" type="file" name="bild" accept="image/jpeg,image/png,image/webp">
                        <?php if (!empty($edit['Bild'])): ?><label class="klein"><input form="edit" type="checkbox" name="bild_entfernen" value="1"> Bild löschen</label><?php endif; ?>
                    </td>
                    <td><input form="edit" name="artikelnummer" required maxlength="20" value="<?= h($edit['Artikelnummer']) ?>"></td>
                    <td><input form="edit" name="produktname" required maxlength="100" value="<?= h($edit['Produktname']) ?>"></td>
                    <td>
                        <select form="edit" name="kategorie">
                        <?php foreach ($kategorien as $k): ?>
                            <option <?= $edit['Kategorie'] === $k ? 'selected' : '' ?>><?= h($k) ?></option>
                        <?php endforeach; ?>
                        </select>
                    </td>
                    <td><input form="edit" name="material" maxlength="50" value="<?= h($edit['Material']) ?>"></td>
                    <td><input form="edit" name="farbe" maxlength="30" value="<?= h($edit['Farbe']) ?>"></td>
                    <td><input form="edit" name="groesse" maxlength="10" value="<?= h($edit['Groesse']) ?>"></td>
                    <td><input form="edit" name="preis" type="number" step="0.05" min="0.05" required value="<?= h($edit['Preis']) ?>"></td>
                    <td><select form="edit" name="setid"><option value="">–</option>
                        <?php foreach ($sets as $st): ?><option value="<?= (int)$st['SetID'] ?>"<?= (int)$edit['SetID'] === (int)$st['SetID'] ? ' selected' : '' ?>><?= h($st['Setname']) ?></option><?php endforeach; ?>
                        </select></td>
                    <td>
                        <button form="edit">Speichern</button>
                        <a href="?ansicht=produkte">Abbrechen</a>
                    </td>
                </tr>
                <?php else: ?>
                <tr>
                    <td><?php if (!empty($p['Bild'])): ?><img class="produkt" src="<?= h($p['Bild']) ?>" alt="<?= h($p['Produktname']) ?>" width="64" height="64" loading="lazy"><?php endif; ?></td>
                    <td><?= h($p['Artikelnummer']) ?></td>
                    <td><?= h($p['Produktname']) ?></td>
                    <td><?= h($p['Kategorie']) ?></td>
                    <td><?= h($p['Material']) ?></td>
                    <td><?= h($p['Farbe']) ?></td>
                    <td><?= h($p['Groesse']) ?></td>
                    <td><?= h(number_format((float)$p['Preis'], 2)) ?> CHF</td>
                    <td><?= h($p['Setname'] ?? '–') ?></td>
                    <td>
                        <a href="?ansicht=produkte&amp;edit=<?= (int)$p['ProduktID'] ?>">Bearbeiten</a>
                        <form class="inline" method="post" data-bestaetigen="Produkt wirklich löschen?">
                            <input type="hidden" name="aktion" value="loeschen">
                            <input type="hidden" name="id" value="<?= (int)$p['ProduktID'] ?>">
                            <button>Löschen</button>
                        </form>
                    </td>
                </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>

    <?php elseif ($ansicht === 'bestelluebersicht'): ?>
        <h1>Bestellübersicht (Bestellung + Kunde + Positionen + Produkt)</h1>
        <?php tabelle_ausgeben($zeilen); ?>

    <?php elseif ($ansicht === 'tabelle'): ?>
        <?php
        $tname = $_GET['tabelle'];
        $eingabe = array_filter($tinfo['spalten'], fn($sp) => !ist_auto($sp));
        ?>
        <h1>Tabelle <?= h($tname) ?></h1>

        <details class="neu">
            <summary>Neuen Eintrag hinzufügen</summary>
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="aktion" value="t_neu">
                <input type="hidden" name="tabelle" value="<?= h($tname) ?>">
                <?php foreach ($eingabe as $sp): ?>
                    <p><label><?= h($sp['Field']) ?>
                        <?php feld_ausgeben($sp, $tinfo, $foptionen, $sp['Default']); ?>
                    </label></p>
                <?php endforeach; ?>
                <button>Hinzufügen</button>
            </form>
        </details>

        <?php if ($tedit): ?>
        <form id="edit" method="post" enctype="multipart/form-data">
            <input type="hidden" name="aktion" value="t_aendern">
            <input type="hidden" name="tabelle" value="<?= h($tname) ?>">
            <?php foreach (pk_lesen($tinfo, ['pk' => array_intersect_key($tedit, array_flip($tinfo['pk']))]) as $c => $v): ?>
                <input type="hidden" name="pk[<?= h($c) ?>]" value="<?= h($v) ?>">
            <?php endforeach; ?>
        </form>
        <?php endif; ?>

        <?php if (!$zeilen): ?>
            <p>Keine Datensätze.</p>
        <?php else: ?>
        <input type="search" class="tabellenfilter" placeholder="Tabelle durchsuchen …" aria-label="Tabelle durchsuchen">
        <table class="sortierbar">
            <thead><tr>
                <?php foreach ($tinfo['spalten'] as $sp): ?><th><?= h($sp['Field']) ?></th><?php endforeach; ?>
                <th>Aktionen</th>
            </tr></thead>
            <tbody>
            <?php foreach ($zeilen as $z): ?>
                <?php
                $pkw = [];
                foreach ($tinfo['pk'] as $c) { $pkw[$c] = $z[$c]; }
                $istEdit = $tedit !== null && array_intersect_key($tedit, $pkw) == $pkw;
                ?>
                <?php if ($istEdit): ?>
                <tr class="bearbeiten">
                    <?php foreach ($tinfo['spalten'] as $sp): ?>
                        <td>
                        <?php if (ist_auto($sp)): ?>
                            <?= h($z[$sp['Field']]) ?>
                        <?php else: ?>
                            <?php feld_ausgeben($sp, $tinfo, $foptionen, $z[$sp['Field']], 'edit'); ?>
                        <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                    <td>
                        <button form="edit">Speichern</button>
                        <a href="?ansicht=tabelle&amp;tabelle=<?= urlencode($tname) ?>">Abbrechen</a>
                    </td>
                </tr>
                <?php else: ?>
                <tr>
                    <?php foreach ($tinfo['spalten'] as $sp): ?>
                        <td><?= wert_anzeigen($sp, $tinfo, $z[$sp['Field']]) ?></td>
                    <?php endforeach; ?>
                    <td>
                        <?php if ($pkw): ?>
                        <a href="?ansicht=tabelle&amp;tabelle=<?= urlencode($tname) ?>&amp;<?= h(http_build_query(['pk' => $pkw])) ?>">Bearbeiten</a>
                        <form class="inline" method="post" data-bestaetigen="Eintrag wirklich löschen?">
                            <input type="hidden" name="aktion" value="t_loeschen">
                            <input type="hidden" name="tabelle" value="<?= h($tname) ?>">
                            <?php foreach ($pkw as $c => $v): ?>
                                <input type="hidden" name="pk[<?= h($c) ?>]" value="<?= h($v) ?>">
                            <?php endforeach; ?>
                            <button>Löschen</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    <?php endif; ?>
    </main>
    <footer class="fuss">OTW – On The Way · Lunch with a view</footer>
    <script src="script.js?v=<?= filemtime(__DIR__ . '/script.js') ?>"></script>
</body>
</html>
