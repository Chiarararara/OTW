<?php
// Vorlage: als config.local.php kopieren und das Passwort eintragen.
// config.local.php steht in .gitignore und wird nie committed.
return [
    'host' => 'localhost',          // auf Plesk: localhost
    'db'   => 'otw',
    'user' => 'otw-benutzer',
    'pass' => 'DEIN-DATENBANK-PASSWORT',
    // Login für die Webseite (Hash erzeugt die Einrichtungsseite):
    'admin_user' => 'admin',
    'admin_hash' => '',
];
