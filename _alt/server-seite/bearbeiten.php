<?php
// Formular zum Erfassen (CREATE) und Bearbeiten (UPDATE) eines Datensatzes
require 'inc/funktionen.php';

$name = $_GET['t'] ?? '';
$cfg  = tabelle($name);
$id   = pk_lesen($cfg, $_GET['id'] ?? null);     // null = neuer Datensatz
$neu  = $id === null;

$werte  = [];
$fehler = [];

if (!$neu) {
    $werte = datensatz_laden($pdo, $name, $id);
    if (!$werte) {
        meldung('Datensatz nicht gefunden.', 'fehler');
        weiterleiten("tabelle.php?t=$name");
    }
} else {
    // Vorbelegung, z. B. bearbeiten.php?t=Bestellung&vorgabe[KundenID]=3
    foreach ((array)($_GET['vorgabe'] ?? []) as $feld => $wert) {
        if (isset($cfg['spalten'][$feld])) {
            $werte[$feld] = $wert;
        }
    }
}

// ---------- Speichern (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_pruefen();
    [$eingaben, $fehler] = eingaben_pruefen($cfg, $_POST);

    if (!$fehler) {
        try {
            if ($neu) {
                $id = einfuegen($pdo, $name, $eingaben);
                meldung($cfg['einzahl'] . ' wurde erfasst.');
            } else {
                aendern($pdo, $name, $id, $eingaben);
                meldung('Änderungen gespeichert.');
            }
            weiterleiten(link_bearbeiten($name, $id));
        } catch (PDOException $ex) {
            $fehler['_'] = fehlertext($ex, $name);
        }
    }
    $werte = array_merge($werte, $eingaben);   // Eingaben im Formular behalten
}

// Auswahllisten für Fremdschlüssel laden
$optionen = [];
foreach ($cfg['spalten'] as $spalte => $s) {
    if ($s['typ'] === 'fk') {
        $optionen[$spalte] = fk_optionen($pdo, $s['ref']);
    }
}

$titel = $neu ? $cfg['einzahl'] . ' erfassen' : $cfg['einzahl'] . ' bearbeiten';
kopf($titel, $name);
?>
<p class="pfad"><a href="tabelle.php?t=<?= e($name) ?>">← <?= e($cfg['titel']) ?></a></p>
<h1><?= e($titel) ?><?php if (!$neu && $cfg['auto']): ?> <span class="id">#<?= e($id[$cfg['pk'][0]]) ?></span><?php endif; ?></h1>

<?php if (!empty($fehler['_'])): ?>
    <p class="meldung fehler" role="alert"><?= e($fehler['_']) ?></p>
<?php elseif ($fehler): ?>
    <p class="meldung fehler" role="alert">Bitte die markierten Felder korrigieren.</p>
<?php endif; ?>

<form class="formular" method="post" novalidate>
    <?= csrf_feld() ?>
    <?php foreach ($cfg['spalten'] as $spalte => $s):
        $wert     = $werte[$spalte] ?? '';
        $feldId   = 'f_' . $spalte;
        $pflicht  = !empty($s['pflicht']);
        // Teile eines zusammengesetzten Schlüssels sind nach dem Erfassen fix
        $gesperrt = !$neu && !$cfg['auto'] && in_array($spalte, $cfg['pk'], true);
        $attr     = ($pflicht ? ' required' : '') . ($gesperrt ? ' disabled' : '')
                  . (isset($fehler[$spalte]) ? ' aria-invalid="true" aria-describedby="' . $feldId . '_fehler"' : '');
        ?>
        <div class="feld<?= $s['typ'] === 'bool' ? ' feld-haken' : '' ?><?= isset($fehler[$spalte]) ? ' hat-fehler' : '' ?>">
        <?php if ($s['typ'] === 'bool'): ?>
            <input type="checkbox" id="<?= $feldId ?>" name="<?= e($spalte) ?>" value="1"<?= $wert ? ' checked' : '' ?>>
            <label for="<?= $feldId ?>"><?= e($s['label']) ?></label>
        <?php else: ?>
            <label for="<?= $feldId ?>"><?= e($s['label']) ?><?= $pflicht ? ' <abbr title="Pflichtfeld">*</abbr>' : '' ?></label>

            <?php if ($s['typ'] === 'fk' || $s['typ'] === 'auswahl'):
                $liste = $s['typ'] === 'fk' ? $optionen[$spalte] : array_combine($s['werte'], $s['werte']); ?>
                <select id="<?= $feldId ?>" name="<?= e($spalte) ?>"<?= $attr ?>>
                    <option value="">– bitte wählen –</option>
                    <?php foreach ($liste as $wertOption => $text): ?>
                        <option value="<?= e($wertOption) ?>"<?= (string)$wertOption === (string)$wert ? ' selected' : '' ?>><?= e($text) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if ($gesperrt): ?><input type="hidden" name="<?= e($spalte) ?>" value="<?= e($wert) ?>"><?php endif; ?>

            <?php else:
                $typ = ['zahl' => 'number', 'betrag' => 'number', 'datum' => 'date', 'url' => 'url'][$s['typ']] ?? 'text';
                $extra = '';
                if ($s['typ'] === 'betrag') $extra .= ' step="0.05" min="0"';
                if (isset($s['min']))       $extra .= ' min="' . $s['min'] . '"';
                if (isset($s['max']))       $extra .= $s['typ'] === 'zahl' ? ' max="' . $s['max'] . '"' : ' maxlength="' . $s['max'] . '"';
                if (isset($s['muster']))    $extra .= ' pattern="' . e($s['muster']) . '"'; ?>
                <input type="<?= $typ ?>" id="<?= $feldId ?>" name="<?= e($spalte) ?>" value="<?= e($wert) ?>"<?= $extra . $attr ?>>
                <?php if ($s['typ'] === 'bild'): ?>
                    <img class="vorschau" src="<?= e($wert ?: 'img/platzhalter.svg') ?>" alt="Vorschau" data-vorschau-von="<?= $feldId ?>">
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
        <?php if (isset($fehler[$spalte])): ?>
            <span class="fehlertext" id="<?= $feldId ?>_fehler"><?= e($fehler[$spalte]) ?></span>
        <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <div class="knopfleiste">
        <button type="submit"><?= $neu ? 'Erfassen' : 'Speichern' ?></button>
        <a href="tabelle.php?t=<?= e($name) ?>">Abbrechen</a>
    </div>
</form>

<?php
// ---------- Verknüpfte Einträge (Beziehungen) anzeigen ----------
if (!$neu && $cfg['auto']):
    foreach (verweise_auf($name) as [$kind, $spalte]):
        $kindCfg = tabelle($kind);
        $kinder  = liste_laden($pdo, $kind, '', '', 'ASC', [$spalte => $id[$cfg['pk'][0]]]);
        $neuLink = 'bearbeiten.php?' . http_build_query(['t' => $kind, 'vorgabe' => [$spalte => $id[$cfg['pk'][0]]]]);
        ?>
        <section class="verknuepft">
            <div class="titelzeile">
                <h2><?= e($kindCfg['titel']) ?> <span class="anzahl">(<?= count($kinder) ?>)</span></h2>
                <a class="knopf klein-knopf" href="<?= e($neuLink) ?>">+ hinzufügen</a>
            </div>
            <?php if ($kinder): ?>
                <ul class="verweise">
                <?php foreach ($kinder as $k):
                    // kurze Beschreibung: Anzeige-Text oder bei Set-Inhalten das Produkt
                    $text = $kind === 'Produktset_Produkt'
                        ? ($k['Menge'] . '× ' . ($spalte === 'SetID' ? $k['ProduktID__text'] : $k['SetID__text']))
                        : null; ?>
                    <li><a href="<?= e(link_bearbeiten($kind, pk_von($kindCfg, $k))) ?>"><?= e($text ?? $k['__anzeige']) ?></a></li>
                <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="leer">Keine verknüpften Einträge.</p>
            <?php endif; ?>
        </section>
    <?php endforeach;
endif;

fuss();
