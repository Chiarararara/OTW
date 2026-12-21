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
    $pflicht = ($s['Null'] === 'NO' && $s['Default'] === null) ? ' required' : '';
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
            $bild = bild_speichern($_FILES['bild'] ?? [], $meldung);
            $pdo->prepare('INSERT INTO Produkt (Bild, Artikelnummer, Produktname, Kategorie, Material, Farbe, Groesse, Preis, Lagerbestand)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$bild, $_POST['artikelnummer'], $_POST['produktname'], $_POST['kategorie'],
                           $_POST['material'], $_POST['farbe'], $_POST['groesse'], $_POST['preis'], max(0, (int)($_POST['lagerbestand'] ?? 0))]);
        } elseif ($aktion === 'aendern') {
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
                                  Material = ?, Farbe = ?, Groesse = ?, Preis = ?, Lagerbestand = ? WHERE ProduktID = ?')
                ->execute([$bild, $_POST['artikelnummer'], $_POST['produktname'], $_POST['kategorie'],
                           $_POST['material'], $_POST['farbe'], $_POST['groesse'], $_POST['preis'], max(0, (int)($_POST['lagerbestand'] ?? 0)), $_POST['id']]);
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
    } catch (RuntimeException $e) {
        $meldung = 'Die Aktion konnte nicht ausgeführt werden.';
    }
    header('Location: ' . $ziel . ($meldung ? '&meldung=' . urlencode($meldung) : ''));
    exit;
}

// 2. Welche Ansicht?
$ansicht = $_GET['ansicht'] ?? 'start';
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
    if ($ansicht === 'bestelluebersicht') {                    // JOIN über drei Tabellen (Bestellung, Kunde, Produktset)
        $zeilen = $pdo->query(
            "SELECT b.BestellID AS Nr, b.Bestelldatum AS Datum, b.Bestellstatus AS Status,
                    CONCAT(k.Vorname, ' ', k.Nachname) AS Kunde,
                    s.Bild AS Bild, s.Version AS SetVersion, s.Setpreis AS Preis
               FROM Bestellung b
               JOIN Kunde k ON k.KundenID = b.KundenID
               LEFT JOIN Produktset s ON s.BestellID = b.BestellID
              ORDER BY b.Bestelldatum DESC, b.BestellID DESC
              LIMIT 200"
        )->fetchAll();
    }
    if ($ansicht === 'start') {
        $extra['kategorien'] = $pdo->query('SELECT Kategorie, COUNT(*) AS n FROM Produkt GROUP BY Kategorie ORDER BY Kategorie')->fetchAll();
        $extra['sets'] = (int)$pdo->query("SELECT COUNT(*) FROM Produktset WHERE Setstatus = 'verfügbar'")->fetchColumn();
    }
    if ($ansicht === 'shop') {
        $kat = $_GET['kategorie'] ?? '';
        if (!in_array($kat, $kategorien, true)) { $kat = ''; }
        $st = $pdo->prepare('SELECT * FROM Produkt' . ($kat !== '' ? ' WHERE Kategorie = ?' : '') . ' ORDER BY Material, Farbe');
        $st->execute($kat !== '' ? [$kat] : []);
        $zeilen = $st->fetchAll();
    }
    if ($ansicht === 'sets') {          // JOIN: Produktset, Produktset_Produkt, Produkt
        $zeilen = $pdo->query(
            "SELECT s.SetID, s.Version, s.Setpreis, s.Setstatus, s.Bild,
                    GROUP_CONCAT(p.Produktname ORDER BY p.Produktname SEPARATOR ', ') AS Inhalt
               FROM Produktset s
               LEFT JOIN Produktset_Produkt sp ON sp.SetID = s.SetID
               LEFT JOIN Produkt p ON p.ProduktID = sp.ProduktID
              GROUP BY s.SetID, s.Version, s.Setpreis, s.Setstatus, s.Bild
              ORDER BY s.Setpreis, s.SetID"
        )->fetchAll();
    }
    if ($ansicht === 'challenge') {
        $extra['challenge'] = $pdo->query('SELECT * FROM Challenge ORDER BY ChallengeID LIMIT 1')->fetch() ?: null;
        if ($extra['challenge']) {
            $cid = $extra['challenge']['ChallengeID'];
            $st = $pdo->prepare('SELECT COUNT(*) FROM Kunde WHERE ChallengeID = ?');
            $st->execute([$cid]);
            $extra['teilnehmer'] = (int)$st->fetchColumn();
            $st = $pdo->prepare('SELECT * FROM SocialMediaBeitrag WHERE ChallengeID = ? ORDER BY Veroeffentlicht_am DESC');
            $st->execute([$cid]);
            $extra['beitraege'] = $st->fetchAll();
        }
    }
    if ($ansicht === 'produkte') {
        $zeilen = $pdo->query('SELECT * FROM Produkt ORDER BY Produktname')->fetchAll();
        if (isset($_GET['edit'])) {
            $st = $pdo->prepare('SELECT * FROM Produkt WHERE ProduktID = ?');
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
    echo '<table><thead><tr>';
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
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="kopf">
        <a href="index.php" class="logo"><img src="img/logo.png" alt="OTW"></a>
        <p class="slogan">Take OTW further.</p>
    </header>
    <nav class="menue">
        <a href="?ansicht=start"<?= $ansicht === 'start' ? ' class="aktiv"' : '' ?>>Start</a>
        <a href="?ansicht=shop"<?= $ansicht === 'shop' ? ' class="aktiv"' : '' ?>>Shop</a>
        <a href="?ansicht=sets"<?= $ansicht === 'sets' ? ' class="aktiv"' : '' ?>>Sets</a>
        <a href="?ansicht=challenge"<?= $ansicht === 'challenge' ? ' class="aktiv"' : '' ?>>Challenge</a>
    </nav>
    <nav class="menue verwaltung">
        <span>Verwaltung:</span>
        <a href="?ansicht=produkte"<?= $ansicht === 'produkte' ? ' class="aktiv"' : '' ?>>Produkte</a>
        <a href="?ansicht=bestelluebersicht"<?= $ansicht === 'bestelluebersicht' ? ' class="aktiv"' : '' ?>>Bestellübersicht</a>
        <?php
        $namen = ['Kunde' => 'Kunden', 'Bestellung' => 'Bestellungen', 'Produktset' => 'Produktsets',
                  'Produktset_Produkt' => 'Set-Inhalt', 'Retoure' => 'Retouren', 'Bezahlung' => 'Bezahlungen',
                  'Challenge' => 'Challenge-Daten', 'SocialMediaBeitrag' => 'Instagram-Beiträge'];
        foreach ($tabellen as $t):
            if ($t === 'Produkt') { continue; } ?>
            <a href="?ansicht=tabelle&amp;tabelle=<?= urlencode($t) ?>"<?= ($ansicht === 'tabelle' && ($_GET['tabelle'] ?? '') === $t) ? ' class="aktiv"' : '' ?>><?= h($namen[$t] ?? $t) ?></a>
        <?php endforeach; ?>
    </nav>
    <main>

    <?php if ($fehler): ?><p class="fehler"><?= h($fehler) ?></p><?php endif; ?>
    <?php if ($hinweis): ?><p class="fehler"><?= h($hinweis) ?></p><?php endif; ?>

    <?php if ($ansicht === 'start'): ?>
        <section class="hero">
            <h2>Lunch with a view</h2>
            <p class="lead">Dein Lunch an deinem schönsten Ort, egal wo auf der Welt.</p>
            <p>OTW (On The Way) macht nachhaltige Lunch-Sets aus Lunchbox, Trinkflasche, Besteckhülle und Tasche. Mit der Challenge <strong>#TakeOTWfurther</strong> kannst du dein Set behalten, wenn du deinen Lunch an einem besonderen Ort geniesst und darüber postest.</p>
            <p><a class="knopf" href="?ansicht=shop">Zum Shop</a> <a class="knopf hell" href="?ansicht=challenge">Zur Challenge</a></p>
        </section>

        <h3>So funktioniert's</h3>
        <ol class="schritte">
            <li><strong>Anmelden:</strong> Du meldest dich an, gibst deinen öffentlichen Instagram-Account an und wählst Farbe und Version deines Sets.</li>
            <li><strong>Set erhalten:</strong> OTW schickt dir das ganze Set nach Hause.</li>
            <li><strong>Lunch geniessen:</strong> Innerhalb von 7 Tagen isst du deinen Lunch an einem besonderen Ort.</li>
            <li><strong>Posten:</strong> Mindestens 3 Instagram-Stories und ein Reel mit @OTW, #TakeOTWfurther und #Werbung.</li>
            <li><strong>Prüfung:</strong> Das OTW-Marketingteam prüft deine Beiträge.</li>
            <li><strong>Set behalten:</strong> Sind alle Beiträge fristgerecht gepostet und geprüft, gehört dir das Set.</li>
        </ol>

        <h3>Unser Sortiment</h3>
        <div class="karten klein">
            <?php foreach ($extra['kategorien'] ?? [] as $k): ?>
                <a class="karte" href="?ansicht=shop&amp;kategorie=<?= urlencode($k['Kategorie']) ?>">
                    <strong><?= h($k['Kategorie']) ?></strong>
                    <span><?= (int)$k['n'] ?> Produkte</span>
                </a>
            <?php endforeach; ?>
            <a class="karte" href="?ansicht=sets">
                <strong>Sets</strong>
                <span><?= (int)($extra['sets'] ?? 0) ?> verfügbar</span>
            </a>
        </div>

    <?php elseif ($ansicht === 'shop'): ?>
        <h2>Shop</h2>
        <p class="filter">
            <a href="?ansicht=shop"<?= $kat === '' ? ' class="aktiv"' : '' ?>>Alle</a>
            <?php foreach ($kategorien as $k): ?>
                <a href="?ansicht=shop&amp;kategorie=<?= urlencode($k) ?>"<?= $kat === $k ? ' class="aktiv"' : '' ?>><?= h($k === 'Besteckhuelle' ? 'Besteckhülle' : $k) ?></a>
            <?php endforeach; ?>
        </p>
        <?php if (!$zeilen): ?><p>Keine Produkte gefunden.</p><?php endif; ?>
        <div class="karten">
            <?php foreach ($zeilen as $p): ?>
                <article class="karte produktkarte">
                    <?php if (!empty($p['Bild'])): ?>
                        <img src="<?= h($p['Bild']) ?>" alt="<?= h($p['Produktname']) ?>" width="400" height="300" loading="lazy">
                    <?php endif; ?>
                    <h3><?= h($p['Produktname']) ?></h3>
                    <p class="info"><?= h($p['Material']) ?> · <?= h($p['Farbe']) ?> · <?= h($p['Groesse']) ?></p>
                    <p class="preis"><?= h(number_format((float)$p['Preis'], 2)) ?> CHF</p>
                    <p class="info"><?= (int)($p['Lagerbestand'] ?? 0) > 0 ? 'Auf Lager: ' . (int)$p['Lagerbestand'] : 'Ausverkauft' ?></p>
                </article>
            <?php endforeach; ?>
        </div>

    <?php elseif ($ansicht === 'sets'): ?>
        <h2>Sets</h2>
        <p>Das komplette OTW-Set für unterwegs: Lunchbox, Trinkflasche, Besteckhülle und Tasche in deiner Farbe.</p>
        <?php if (!$zeilen): ?><p>Keine Sets vorhanden.</p><?php endif; ?>
        <div class="karten">
            <?php foreach ($zeilen as $z): ?>
                <article class="karte produktkarte">
                    <?php if (!empty($z['Bild'])): ?>
                        <img src="<?= h($z['Bild']) ?>" alt="OTW-Set Version <?= h($z['Version']) ?>" width="400" height="300" loading="lazy">
                    <?php endif; ?>
                    <h3>OTW-Set <?= h($z['Version']) ?> <span class="etikett"><?= h($z['Setstatus']) ?></span></h3>
                    <?php if (!empty($z['Inhalt'])): ?><p class="info"><?= h($z['Inhalt']) ?></p><?php endif; ?>
                    <p class="preis"><?= h(number_format((float)$z['Setpreis'], 2)) ?> CHF</p>
                </article>
            <?php endforeach; ?>
        </div>

    <?php elseif ($ansicht === 'challenge'): ?>
        <?php $ch = $extra['challenge'] ?? null; ?>
        <h2>Challenge</h2>
        <?php if (!$ch): ?>
            <p>Es ist noch keine Challenge erfasst.</p>
        <?php else: ?>
            <section class="hero">
                <h3><?= h($ch['Name']) ?> <span class="etikett"><?= h($ch['Challenge_Status']) ?></span></h3>
                <p class="lead"><?= h($ch['Hashtag']) ?></p>
                <ul class="fakten">
                    <li>Mindestalter: <strong><?= (int)$ch['Mindestalter'] ?> Jahre</strong></li>
                    <li>Teilnehmende: <strong><?= (int)($extra['teilnehmer'] ?? 0) ?></strong></li>
                    <li>Instagram: <strong>@<?= h($ch['Instagram_Name']) ?></strong></li>
                </ul>
                <p>Poste mindestens 3 Stories und ein Reel (min. 1 Minute) mit @OTW, <?= h($ch['Hashtag']) ?> und #Werbung. Dein Account muss öffentlich sein. Die Teilnahme erfolgt auf eigene Verantwortung: Wähle nur Orte, die für dich sicher und erlaubt sind.</p>
            </section>
            <h3>Beiträge der Challenge</h3>
            <?php if (empty($extra['beitraege'])): ?>
                <p>Noch keine Beiträge.</p>
            <?php else: ?>
            <table>
                <thead><tr><th>Plattform</th><th>Link</th><th>Veröffentlicht am</th><th>Geprüft</th></tr></thead>
                <tbody>
                <?php foreach ($extra['beitraege'] as $b): ?>
                    <tr>
                        <td><?= h($b['Plattform']) ?></td>
                        <td><?php if (preg_match('#^https?://#i', (string)$b['URL'])): ?><a href="<?= h($b['URL']) ?>" target="_blank" rel="noopener noreferrer">Beitrag ansehen</a><?php else: ?><?= h($b['URL']) ?><?php endif; ?></td>
                        <td><?= h($b['Veroeffentlicht_am']) ?></td>
                        <td><?= (string)$b['Geprueft'] === '1' ? 'Ja' : 'Nein' ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        <?php endif; ?>

    <?php elseif ($ansicht === 'produkte'): ?>
        <h2>Produkte verwalten</h2>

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
                <p><label>Preis <input name="preis" type="number" step="0.05" min="0" required></label></p>
                <p><label>Lagerbestand <input name="lagerbestand" type="number" step="1" min="0" value="0" required></label></p>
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

        <table>
            <thead><tr><th>Bild</th><th>Artikelnr.</th><th>Name</th><th>Kategorie</th><th>Material</th><th>Farbe</th><th>Grösse</th><th>Preis</th><th>Lager</th><th>Aktionen</th></tr></thead>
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
                    <td><input form="edit" name="preis" type="number" step="0.05" min="0" required value="<?= h($edit['Preis']) ?>"></td>
                    <td><input form="edit" name="lagerbestand" type="number" step="1" min="0" required value="<?= h($edit['Lagerbestand'] ?? 0) ?>"></td>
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
                    <td><?= (int)($p['Lagerbestand'] ?? 0) ?></td>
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
        <h2>Bestellübersicht (Bestellung + Kunde + Set)</h2>
        <?php tabelle_ausgeben($zeilen); ?>

    <?php elseif ($ansicht === 'tabelle'): ?>
        <?php
        $tname = $_GET['tabelle'];
        $eingabe = array_filter($tinfo['spalten'], fn($sp) => !ist_auto($sp));
        ?>
        <h2>Tabelle <?= h($tname) ?></h2>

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
        <table>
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
    <script src="script.js"></script>
</body>
</html>
