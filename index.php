<?php
// Startseite – hier beginnst du mit deiner Webseite.
// Die Datenbank läuft nur auf dem Server. Lokal siehst du nur HTML/CSS/PHP ohne Datenbank.
// Zugangsdaten stehen in config.local.php (nur auf dem Server, nie in Git).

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

// Zum Starten: alle Tabellen der Datenbank anzeigen
$tabellen = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

// TODO: Tabellen mit SELECT und JOIN anzeigen
// TODO: Datensätze hinzufügen (INSERT), bearbeiten (UPDATE), löschen (DELETE)
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OTW</title>
</head>
<body>
    <h1>OTW</h1>
    <h2>Tabellen in der Datenbank</h2>
    <ul>
    <?php foreach ($tabellen as $t): ?>
        <li><?= htmlspecialchars($t) ?></li>
    <?php endforeach; ?>
    </ul>
</body>
</html>
