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

$kategorien = ['Lunchbox', 'Trinkflasche', 'Besteckhuelle', 'Tasche'];

// 1. Produkte hinzufügen, ändern, löschen (nur per POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aktion = $_POST['aktion'] ?? '';
    $meldung = null;
    if ($aktion === 'neu') {
        $bild = bild_speichern($_FILES['bild'] ?? [], $meldung);
        $pdo->prepare('INSERT INTO Produkt (Bild, Artikelnummer, Produktname, Kategorie, Material, Farbe, Groesse, Preis)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$bild, $_POST['artikelnummer'], $_POST['produktname'], $_POST['kategorie'],
                       $_POST['material'], $_POST['farbe'], $_POST['groesse'], $_POST['preis']]);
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
                              Material = ?, Farbe = ?, Groesse = ?, Preis = ? WHERE ProduktID = ?')
            ->execute([$bild, $_POST['artikelnummer'], $_POST['produktname'], $_POST['kategorie'],
                       $_POST['material'], $_POST['farbe'], $_POST['groesse'], $_POST['preis'], $_POST['id']]);
        if ($bild !== $alt) { bild_loeschen($alt); }   // altes Bild erst nach erfolgreichem UPDATE entfernen
    } elseif ($aktion === 'loeschen') {
        $st = $pdo->prepare('SELECT Bild FROM Produkt WHERE ProduktID = ?');
        $st->execute([$_POST['id']]);
        $alt = $st->fetchColumn() ?: null;
        $pdo->prepare('DELETE FROM Produkt WHERE ProduktID = ?')->execute([$_POST['id']]);
        bild_loeschen($alt);
    }
    header('Location: index.php?ansicht=produkte' . ($meldung ? '&meldung=' . urlencode($meldung) : ''));
    exit;
}

// 2. Welche Ansicht?
$ansicht = $_GET['ansicht'] ?? 'produkte';
$tabellen = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
$zeilen = [];
$edit = null;
$fehler = '';
$hinweis = $_GET['meldung'] ?? '';

try {
    if ($ansicht === 'tabelle') {
        $name = $_GET['tabelle'] ?? '';
        if (!in_array($name, $tabellen, true)) {          // nur bekannte Tabellen erlaubt
            $ansicht = 'produkte';
        } else {
            $zeilen = $pdo->query("SELECT * FROM `$name` LIMIT 200")->fetchAll();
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
        <a href="?ansicht=produkte"<?= $ansicht === 'produkte' ? ' class="aktiv"' : '' ?>>Produkte</a>
        <a href="?ansicht=bestelluebersicht"<?= $ansicht === 'bestelluebersicht' ? ' class="aktiv"' : '' ?>>Bestellübersicht</a>
        <?php foreach ($tabellen as $t): ?>
            <a href="?ansicht=tabelle&amp;tabelle=<?= urlencode($t) ?>"<?= ($ansicht === 'tabelle' && ($_GET['tabelle'] ?? '') === $t) ? ' class="aktiv"' : '' ?>><?= h($t) ?></a>
        <?php endforeach; ?>
    </nav>
    <main>

    <?php if ($fehler): ?><p class="fehler"><?= h($fehler) ?></p><?php endif; ?>
    <?php if ($hinweis): ?><p class="fehler"><?= h($hinweis) ?> Das Produkt wurde ohne neues Bild gespeichert.</p><?php endif; ?>

    <?php if ($ansicht === 'produkte'): ?>
        <h2>Produkte</h2>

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
            <thead><tr><th>Bild</th><th>Artikelnr.</th><th>Name</th><th>Kategorie</th><th>Material</th><th>Farbe</th><th>Grösse</th><th>Preis</th><th>Aktionen</th></tr></thead>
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
        <h2>Tabelle <?= h($_GET['tabelle'] ?? '') ?></h2>
        <?php tabelle_ausgeben($zeilen); ?>
    <?php endif; ?>
    </main>
    <footer class="fuss">OTW – On The Way · Lunch with a view</footer>
    <script src="script.js"></script>
</body>
</html>
