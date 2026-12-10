<?php
// Liste einer Tabelle anzeigen (READ) und Datensätze löschen (DELETE)
require 'inc/funktionen.php';

$name = $_GET['t'] ?? '';
$cfg  = tabelle($name);

// ---------- DELETE (nur per POST mit CSRF-Token) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aktion'] ?? '') === 'loeschen') {
    csrf_pruefen();
    $id = pk_lesen($cfg, $_POST['id'] ?? null);
    if ($id) {
        try {
            loeschen($pdo, $name, $id);
            meldung($cfg['einzahl'] . ' wurde gelöscht.');
        } catch (PDOException $ex) {
            meldung(fehlertext($ex, $name), 'fehler');
        }
    }
    weiterleiten($_POST['zurueck'] ?? "tabelle.php?t=$name");
}

// ---------- READ mit Suche und Sortierung (GET) ----------
$suche    = trim($_GET['suche'] ?? '');
$sort     = $_GET['sort'] ?? '';
$richtung = ($_GET['dir'] ?? 'ASC') === 'DESC' ? 'DESC' : 'ASC';
$zeilen   = liste_laden($pdo, $name, $suche, $sort, $richtung);

// Spalten, die in der Liste angezeigt werden
$sichtbar = array_filter($cfg['spalten'], fn($s) => ($s['liste'] ?? true) !== false);

// Link für eine Spaltenüberschrift (Klick = sortieren, nochmals Klick = umdrehen)
function sortier_link(string $name, string $spalte, string $sort, string $richtung, string $suche): string
{
    $neu = ($sort === $spalte && $richtung === 'ASC') ? 'DESC' : 'ASC';
    return 'tabelle.php?' . http_build_query(['t' => $name, 'sort' => $spalte, 'dir' => $neu, 'suche' => $suche]);
}

kopf($cfg['titel'], $name);
?>
<div class="titelzeile">
    <h1><?= e($cfg['titel']) ?></h1>
    <a class="knopf" href="bearbeiten.php?t=<?= e($name) ?>">+ <?= e($cfg['einzahl']) ?> erfassen</a>
</div>

<form class="suche" method="get" action="tabelle.php" role="search">
    <input type="hidden" name="t" value="<?= e($name) ?>">
    <label for="suche" class="unsichtbar">Suchen</label>
    <input type="search" id="suche" name="suche" value="<?= e($suche) ?>" placeholder="Suchen …">
    <button type="submit">Suchen</button>
    <?php if ($suche !== ''): ?><a href="tabelle.php?t=<?= e($name) ?>">Zurücksetzen</a><?php endif; ?>
    <span class="anzahl"><?= count($zeilen) ?> Einträge</span>
</form>

<div class="tabellen-rahmen">
<table>
    <thead>
    <tr>
        <?php if ($cfg['auto']): ?><th scope="col">ID</th><?php endif; ?>
        <?php foreach ($sichtbar as $spalte => $s): ?>
            <th scope="col">
                <a href="<?= e(sortier_link($name, $spalte, $sort, $richtung, $suche)) ?>"><?= e($s['label']) ?><?php
                    if ($sort === $spalte) echo $richtung === 'ASC' ? ' ▲' : ' ▼'; ?></a>
            </th>
        <?php endforeach; ?>
        <?php foreach ($cfg['extra'] ?? [] as $extraName => $ausdruck): ?>
            <th scope="col"><a href="<?= e(sortier_link($name, $extraName, $sort, $richtung, $suche)) ?>"><?= e($extraName) ?></a></th>
        <?php endforeach; ?>
        <th scope="col"><span class="unsichtbar">Aktionen</span></th>
    </tr>
    </thead>
    <tbody>
    <?php if (!$zeilen): ?>
        <tr><td colspan="99" class="leer">Keine Einträge gefunden.</td></tr>
    <?php endif; ?>
    <?php foreach ($zeilen as $z):
        $id = pk_von($cfg, $z); ?>
        <tr>
            <?php if ($cfg['auto']): ?><td><?= e($z[$cfg['pk'][0]]) ?></td><?php endif; ?>
            <?php foreach ($sichtbar as $spalte => $s): ?>
                <td>
                <?php if ($s['typ'] === 'fk'): ?>
                    <?php if ($z[$spalte] !== null): ?>
                        <a href="<?= e(link_bearbeiten($s['ref'], [tabelle($s['ref'])['pk'][0] => $z[$spalte]])) ?>"><?= e($z[$spalte . '__text']) ?></a>
                    <?php else: ?>
                        <span class="leer">–</span>
                    <?php endif; ?>
                <?php else: ?>
                    <?= formatieren($s, $z[$spalte]) ?>
                <?php endif; ?>
                </td>
            <?php endforeach; ?>
            <?php foreach ($cfg['extra'] ?? [] as $extraName => $ausdruck): ?>
                <td class="<?= $extraName === 'Inhalt' ? 'klein' : '' ?>">
                    <?= $extraName === 'Total' && $z[$extraName] !== null
                        ? formatieren(['typ' => 'betrag'], $z[$extraName])
                        : e($z[$extraName] ?? '–') ?>
                </td>
            <?php endforeach; ?>
            <td class="aktionen">
                <a class="knopf klein-knopf" href="<?= e(link_bearbeiten($name, $id)) ?>">Bearbeiten</a>
                <form method="post" action="tabelle.php?t=<?= e($name) ?>" data-bestaetigen="<?= e($cfg['einzahl']) ?> wirklich löschen?">
                    <?= csrf_feld() ?>
                    <input type="hidden" name="aktion" value="loeschen">
                    <?php foreach ($id as $feld => $wert): ?>
                        <input type="hidden" name="id[<?= e($feld) ?>]" value="<?= e($wert) ?>">
                    <?php endforeach; ?>
                    <button type="submit" class="gefahr klein-knopf">Löschen</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php fuss();
