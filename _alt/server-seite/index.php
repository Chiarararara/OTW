<?php
// Startseite: Übersicht über alle Tabellen und ihre Beziehungen
require 'inc/funktionen.php';

// Anzahl Datensätze pro Tabelle
$anzahl = [];
foreach ($TABELLEN as $name => $cfg) {
    $anzahl[$name] = (int)$pdo->query("SELECT COUNT(*) FROM `$name`")->fetchColumn();
}

// Die 5 neusten Bestellungen mit Kunde und Total (JOIN + Unterabfrage)
$neu = $pdo->query("
    SELECT b.BestellID, b.Bestelldatum, b.Bestellstatus,
           CONCAT(k.Vorname, ' ', k.Nachname) AS Kunde,
           (SELECT SUM(s.Setpreis) FROM Produktset s WHERE s.BestellID = b.BestellID) AS Total
    FROM Bestellung b
    JOIN Kunde k ON k.KundenID = b.KundenID
    ORDER BY b.Bestelldatum DESC, b.BestellID DESC
    LIMIT 5
")->fetchAll();

kopf('Übersicht');
?>
<h1>Übersicht</h1>

<section class="kacheln" aria-label="Tabellen">
<?php foreach ($TABELLEN as $name => $cfg): ?>
    <a class="kachel" href="tabelle.php?t=<?= e($name) ?>">
        <strong><?= $anzahl[$name] ?></strong>
        <span><?= e($cfg['titel']) ?></span>
        <small>Tabelle <?= e($name) ?></small>
    </a>
<?php endforeach; ?>
</section>

<div class="zweispaltig">
    <section>
        <h2>Neuste Bestellungen</h2>
        <table>
            <thead><tr><th scope="col">Nr.</th><th scope="col">Datum</th><th scope="col">Kunde</th><th scope="col">Total</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php foreach ($neu as $b): ?>
                <tr>
                    <td><a href="<?= e(link_bearbeiten('Bestellung', ['BestellID' => $b['BestellID']])) ?>"><?= $b['BestellID'] ?></a></td>
                    <td><?= formatieren(['typ' => 'datum'], $b['Bestelldatum']) ?></td>
                    <td><?= e($b['Kunde']) ?></td>
                    <td><?= formatieren(['typ' => 'betrag'], $b['Total']) ?></td>
                    <td><?= formatieren(['typ' => 'auswahl'], $b['Bestellstatus']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section>
        <h2>Beziehungen</h2>
        <ul class="beziehungen">
        <?php foreach ($TABELLEN as $name => $cfg):
            foreach ($cfg['spalten'] as $spalte => $s):
                if ($s['typ'] !== 'fk') continue; ?>
                <li>
                    <a href="tabelle.php?t=<?= e($name) ?>"><?= e($name) ?></a>.<code><?= e($spalte) ?></code>
                    → <a href="tabelle.php?t=<?= e($s['ref']) ?>"><?= e($s['ref']) ?></a>
                </li>
        <?php endforeach;
        endforeach; ?>
        </ul>
        <p class="klein">Produkt und Produktset sind über die Zwischentabelle Produktset_Produkt n:m verbunden.</p>
    </section>
</div>
<?php fuss();
