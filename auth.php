<?php
// Login für die Verwaltung. Wird von index.php eingebunden, $c kommt aus config.local.php.
if (!isset($c)) { exit; }   // nicht direkt aufrufbar

session_set_cookie_params([
    'httponly' => true,                        // JavaScript kann das Cookie nicht lesen
    'samesite' => 'Lax',                       // fremde Seiten können keine Formulare in unserem Namen senden
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

$benutzer = (string)($c['admin_user'] ?? '');
$hash     = (string)($c['admin_hash'] ?? '');
$fehler   = '';
$neuerHash = '';

if (isset($_POST['abmelden'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['anmelden'])) {
    if (password_verify((string)($_POST['passwort'] ?? ''), $hash) && ($_POST['benutzer'] ?? '') === $benutzer) {
        session_regenerate_id(true);           // neue Session-ID nach dem Anmelden
        $_SESSION['angemeldet'] = true;
        header('Location: index.php');
        exit;
    }
    sleep(1);                                  // bremst das Durchprobieren von Passwörtern
    $fehler = 'Benutzername oder Passwort ist falsch.';
}

if (!empty($_SESSION['angemeldet']) && $hash !== '') { return; }   // angemeldet: weiter mit index.php

// Einrichtung: solange kein Hash eingetragen ist, kann hier einer erzeugt werden
if ($hash === '' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['erzeugen'])) {
    $neu = (string)($_POST['passwort'] ?? '');
    if (strlen($neu) < 10) { $fehler = 'Das Passwort braucht mindestens 10 Zeichen.'; }
    else { $neuerHash = password_hash($neu, PASSWORD_DEFAULT); }
}
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OTW – Anmelden</title>
    <link rel="icon" type="image/png" href="img/favicon.png">
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
    <main class="login">
        <img src="img/logo.png" alt="OTW">
        <?php if ($fehler): ?><p class="fehler"><?= $h($fehler) ?></p><?php endif; ?>
        <?php if ($hash === ''): ?>
            <h1>Login einrichten</h1>
            <p>Wähle ein Passwort (mindestens 10 Zeichen). Du erhältst dafür einen Hash für <code>config.local.php</code>.</p>
            <form method="post">
                <label>Neues Passwort <input type="password" name="passwort" minlength="10" required autocomplete="new-password"></label>
                <button name="erzeugen" value="1">Hash erzeugen</button>
            </form>
            <?php if ($neuerHash): ?>
                <p>Diese zwei Zeilen in <code>config.local.php</code> einfügen:</p>
                <pre>'admin_user' =&gt; 'admin',
'admin_hash' =&gt; '<?= $h($neuerHash) ?>',</pre>
            <?php endif; ?>
        <?php else: ?>
            <h1>Anmelden</h1>
            <form method="post">
                <label>Benutzername <input type="text" name="benutzer" required autofocus autocomplete="username"></label>
                <label>Passwort <input type="password" name="passwort" required autocomplete="current-password"></label>
                <button name="anmelden" value="1">Anmelden</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>
<?php
exit;
