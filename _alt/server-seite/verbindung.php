<?php
// Verbindung zur Datenbank otw (PDO)
// Die Zugangsdaten stehen in config.local.php (nicht in Git).
// Vorlage: config.example.php -> als config.local.php kopieren und Passwort eintragen.
$konfig = __DIR__ . '/config.local.php';
if (!is_file($konfig)) {
    exit('config.local.php fehlt. Bitte config.example.php kopieren und ausfüllen.');
}
$c      = require $konfig;
$host   = $c['host'];
$dbname = $c['db'];
$user   = $c['user'];
$pass   = $c['pass'];

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    exit('Verbindung zur Datenbank fehlgeschlagen. Bitte config.local.php prüfen.');
}
