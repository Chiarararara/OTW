<?php
/*
 * CRUD-Funktionen (Create, Read, Update, Delete) für alle Tabellen.
 * Tabellen- und Spaltennamen kommen nur aus $TABELLEN, Werte immer
 * als Parameter in Prepared Statements.
 */

// Konfiguration einer Tabelle holen, unbekannte Namen abweisen
function tabelle(string $name): array
{
    global $TABELLEN;
    if (!isset($TABELLEN[$name])) {
        http_response_code(404);
        exit('Diese Tabelle gibt es nicht.');
    }
    return $TABELLEN[$name];
}

// Primärschlüssel aus einem Array lesen (z. B. $_GET['id']) – null, wenn unvollständig
function pk_lesen(array $cfg, $quelle): ?array
{
    if (!is_array($quelle)) {
        return null;
    }
    $id = [];
    foreach ($cfg['pk'] as $feld) {
        if (!isset($quelle[$feld]) || !ctype_digit((string)$quelle[$feld])) {
            return null;
        }
        $id[$feld] = (int)$quelle[$feld];
    }
    return $id;
}

// Primärschlüssel eines Datensatzes als Array
function pk_von(array $cfg, array $zeile): array
{
    $id = [];
    foreach ($cfg['pk'] as $feld) {
        $id[$feld] = $zeile[$feld];
    }
    return $id;
}

// Link auf die Bearbeiten-Seite eines Datensatzes
function link_bearbeiten(string $name, array $id): string
{
    return 'bearbeiten.php?' . http_build_query(['t' => $name, 'id' => $id]);
}

// WHERE-Teil für den Primärschlüssel: "`SetID` = ? AND `ProduktID` = ?"
function pk_where(array $cfg, string $alias = ''): string
{
    $teile = [];
    foreach ($cfg['pk'] as $feld) {
        $teile[] = ($alias ? "$alias." : '') . "`$feld` = ?";
    }
    return implode(' AND ', $teile);
}

// Ausdruck, mit dem ein Datensatz der Tabelle $ref als Text angezeigt wird
function anzeige_sql(string $ref, string $alias): string
{
    return str_replace('{a}', $alias, tabelle($ref)['anzeige']);
}

/*
 * READ: Liste einer Tabelle.
 * Fremdschlüssel werden per LEFT JOIN aufgelöst, damit statt der ID der Name erscheint.
 * $filter = [Spalte => Wert] zeigt nur passende Zeilen (für verknüpfte Einträge).
 */
function liste_laden(PDO $pdo, string $name, string $suche = '', string $sortierung = '', string $richtung = 'ASC', array $filter = []): array
{
    $cfg     = tabelle($name);
    $felder  = ['t.*', anzeige_sql($name, 't') . ' AS `__anzeige`'];
    $joins   = [];
    $suchbar = [];

    foreach ($cfg['spalten'] as $spalte => $s) {
        if ($s['typ'] === 'fk') {
            $alias    = 'f_' . $spalte;
            $refCfg   = tabelle($s['ref']);
            $joins[]  = "LEFT JOIN `{$s['ref']}` $alias ON $alias.`{$refCfg['pk'][0]}` = t.`$spalte`";
            $felder[] = anzeige_sql($s['ref'], $alias) . " AS `{$spalte}__text`";
            $suchbar[] = anzeige_sql($s['ref'], $alias);
        } elseif (in_array($s['typ'], ['text', 'auswahl', 'url'], true)) {
            $suchbar[] = "t.`$spalte`";
        }
    }
    foreach ($cfg['extra'] ?? [] as $extraName => $ausdruck) {
        $felder[] = str_replace('{t}', 't', $ausdruck) . " AS `$extraName`";
    }

    $sql = 'SELECT ' . implode(', ', $felder) . " FROM `$name` t " . implode(' ', $joins);

    $bedingungen = [];
    $parameter   = [];
    if ($suche !== '' && $suchbar) {
        $bedingungen[] = 'CONCAT_WS(\' \', ' . implode(', ', $suchbar) . ') LIKE ?';
        $parameter[]   = '%' . $suche . '%';
    }
    foreach ($filter as $spalte => $wert) {
        if (isset($cfg['spalten'][$spalte])) {
            $bedingungen[] = "t.`$spalte` = ?";
            $parameter[]   = $wert;
        }
    }
    if ($bedingungen) {
        $sql .= ' WHERE ' . implode(' AND ', $bedingungen);
    }

    // Sortieren nur nach bekannten Spalten (Whitelist)
    $richtung = $richtung === 'DESC' ? 'DESC' : 'ASC';
    if (isset($cfg['spalten'][$sortierung])) {
        $sql .= $cfg['spalten'][$sortierung]['typ'] === 'fk'
            ? " ORDER BY `{$sortierung}__text` $richtung"
            : " ORDER BY t.`$sortierung` $richtung";
    } elseif (isset($cfg['extra'][$sortierung])) {
        $sql .= " ORDER BY `$sortierung` $richtung";
    } else {
        $sql .= ' ORDER BY ' . implode(', ', array_map(fn($f) => "t.`$f`", $cfg['pk']));
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($parameter);
    return $stmt->fetchAll();
}

// READ: einen Datensatz laden
function datensatz_laden(PDO $pdo, string $name, array $id): ?array
{
    $cfg  = tabelle($name);
    $stmt = $pdo->prepare("SELECT * FROM `$name` WHERE " . pk_where($cfg));
    $stmt->execute(array_values($id));
    return $stmt->fetch() ?: null;
}

// Auswahlliste für einen Fremdschlüssel: [ID => Text]
function fk_optionen(PDO $pdo, string $ref): array
{
    $cfg = tabelle($ref);
    $pk  = $cfg['pk'][0];
    $sql = "SELECT a.`$pk` AS id, " . anzeige_sql($ref, 'a') . " AS text FROM `$ref` a ORDER BY text";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_KEY_PAIR);
}

/*
 * Formulareingaben prüfen und umwandeln.
 * Rückgabe: [Werte für die Datenbank, Fehlermeldungen pro Feld]
 */
function eingaben_pruefen(array $cfg, array $post): array
{
    $werte  = [];
    $fehler = [];

    foreach ($cfg['spalten'] as $spalte => $s) {
        $roh = isset($post[$spalte]) ? trim((string)$post[$spalte]) : '';

        if ($s['typ'] === 'bool') {
            $werte[$spalte] = isset($post[$spalte]) ? 1 : 0;
            continue;
        }
        if ($roh === '') {
            if (!empty($s['pflicht'])) {
                $fehler[$spalte] = 'Pflichtfeld';
            }
            $werte[$spalte] = null;
            continue;
        }

        switch ($s['typ']) {
            case 'zahl':
            case 'fk':
                if (!preg_match('/^\d+$/', $roh)) {
                    $fehler[$spalte] = 'Ganze Zahl erwartet';
                } elseif ((isset($s['min']) && $roh < $s['min']) || (isset($s['max']) && $roh > $s['max'])) {
                    $fehler[$spalte] = "Wert zwischen {$s['min']} und {$s['max']}";
                }
                $werte[$spalte] = (int)$roh;
                break;
            case 'betrag':
                $roh = str_replace(',', '.', $roh);
                if (!is_numeric($roh) || $roh < 0) {
                    $fehler[$spalte] = 'Positiver Betrag erwartet';
                }
                $werte[$spalte] = round((float)$roh, 2);
                break;
            case 'datum':
                $d = DateTime::createFromFormat('Y-m-d', $roh);
                if (!$d || $d->format('Y-m-d') !== $roh) {
                    $fehler[$spalte] = 'Ungültiges Datum';
                }
                $werte[$spalte] = $roh;
                break;
            case 'auswahl':
                if (!in_array($roh, $s['werte'], true)) {
                    $fehler[$spalte] = 'Ungültige Auswahl';
                }
                $werte[$spalte] = $roh;
                break;
            case 'url':
                if (!filter_var($roh, FILTER_VALIDATE_URL) || !preg_match('#^https?://#', $roh)) {
                    $fehler[$spalte] = 'Gültige URL mit https:// erwartet';
                }
                $werte[$spalte] = $roh;
                break;
            default: // text, bild
                if (isset($s['max']) && mb_strlen($roh) > $s['max']) {
                    $fehler[$spalte] = "Maximal {$s['max']} Zeichen";
                }
                if (isset($s['muster']) && !preg_match('/^' . $s['muster'] . '$/', $roh)) {
                    $fehler[$spalte] = 'Ungültiges Format';
                }
                $werte[$spalte] = $roh;
        }
    }
    return [$werte, $fehler];
}

// CREATE: neuen Datensatz einfügen
function einfuegen(PDO $pdo, string $name, array $werte): array
{
    $cfg     = tabelle($name);
    $spalten = array_keys($werte);
    $sql = "INSERT INTO `$name` (`" . implode('`, `', $spalten) . '`) VALUES ('
         . implode(', ', array_fill(0, count($spalten), '?')) . ')';
    $pdo->prepare($sql)->execute(array_values($werte));

    // Neue ID zurückgeben (bei AUTO_INCREMENT) bzw. den zusammengesetzten Schlüssel
    if ($cfg['auto']) {
        return [$cfg['pk'][0] => (int)$pdo->lastInsertId()];
    }
    return pk_von($cfg, $werte);
}

// UPDATE: bestehenden Datensatz ändern (Schlüsselfelder bleiben unverändert)
function aendern(PDO $pdo, string $name, array $id, array $werte): void
{
    $cfg = tabelle($name);
    foreach ($cfg['pk'] as $feld) {
        unset($werte[$feld]);
    }
    $set = implode(', ', array_map(fn($s) => "`$s` = ?", array_keys($werte)));
    $sql = "UPDATE `$name` SET $set WHERE " . pk_where($cfg);
    $pdo->prepare($sql)->execute(array_merge(array_values($werte), array_values($id)));
}

// DELETE: Datensatz löschen
function loeschen(PDO $pdo, string $name, array $id): void
{
    $cfg = tabelle($name);
    $pdo->prepare("DELETE FROM `$name` WHERE " . pk_where($cfg))->execute(array_values($id));
}

// Welche Tabellen verweisen per Fremdschlüssel auf $name? [[Tabelle, Spalte], ...]
function verweise_auf(string $name): array
{
    global $TABELLEN;
    $liste = [];
    foreach ($TABELLEN as $kind => $cfg) {
        foreach ($cfg['spalten'] as $spalte => $s) {
            if ($s['typ'] === 'fk' && $s['ref'] === $name) {
                $liste[] = [$kind, $spalte];
            }
        }
    }
    return $liste;
}

// Datenbankfehler in eine verständliche Meldung übersetzen
function fehlertext(PDOException $ex, string $name): string
{
    $code = $ex->errorInfo[1] ?? 0;
    if ($code === 1062) {
        return 'Dieser Eintrag existiert bereits (doppelter Wert in einem eindeutigen Feld).';
    }
    if ($code === 1451) {
        $namen = array_map(fn($v) => tabelle($v[0])['titel'], verweise_auf($name));
        return 'Löschen nicht möglich: Der Eintrag wird noch verwendet (' . implode(', ', array_unique($namen)) . ').';
    }
    if ($code === 1452) {
        return 'Der gewählte verknüpfte Eintrag existiert nicht.';
    }
    error_log($ex->getMessage());
    return 'Datenbankfehler. Bitte Eingaben prüfen.';
}
