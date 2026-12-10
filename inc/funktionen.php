<?php
// Gemeinsame Funktionen für alle Seiten: Verbindung, Sicherheit, Layout

session_start();
require_once __DIR__ . '/../verbindung.php';
require_once __DIR__ . '/tabellen.php';
require_once __DIR__ . '/crud.php';

// Text sicher ausgeben (Schutz vor XSS)
function e($text): string
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// Token gegen gefälschte Formulare (CSRF)
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_feld(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_pruefen(): void
{
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Ungültige Anfrage. Bitte Seite neu laden.');
    }
}

// Meldung für die nächste Seite merken (nach Redirect anzeigen)
function meldung(string $text, string $art = 'ok'): void
{
    $_SESSION['meldung'] = ['text' => $text, 'art' => $art];
}

function weiterleiten(string $url): void
{
    header('Location: ' . $url);
    exit;
}

// Wert für die Anzeige in der Liste formatieren
function formatieren(array $spalte, $wert): string
{
    if ($wert === null || $wert === '') {
        return '<span class="leer">–</span>';
    }
    switch ($spalte['typ']) {
        case 'bool':
            return $wert ? '<span class="badge ja">Ja</span>' : '<span class="badge nein">Nein</span>';
        case 'datum':
            return e(date('d.m.Y', strtotime($wert)));
        case 'betrag':
            return '<span class="betrag">CHF ' . e(number_format((float)$wert, 2, '.', "'")) . '</span>';
        case 'url':
            return '<a href="' . e($wert) . '" target="_blank" rel="noopener">Link</a>';
        case 'bild':
            return '<img class="mini-bild" src="' . e($wert) . '" alt="" loading="lazy">';
        case 'auswahl':
            return '<span class="badge status-' . e(strtolower($wert)) . '">' . e($wert) . '</span>';
        default:
            return e($wert);
    }
}

// Seitenkopf mit Navigation über alle Tabellen
function kopf(string $titel, string $aktiv = ''): void
{
    global $TABELLEN;
    ?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titel) ?> – OTW On The Way</title>
    <link rel="stylesheet" href="style.css">
    <script src="script.js" defer></script>
</head>
<body>
<header class="kopf">
    <a class="logo" href="index.php">OTW <span>On The Way</span></a>
    <nav aria-label="Tabellen">
        <ul>
            <li><a href="index.php"<?= $aktiv === '' ? ' aria-current="page"' : '' ?>>Übersicht</a></li>
            <?php foreach ($TABELLEN as $name => $t): ?>
                <li><a href="tabelle.php?t=<?= e($name) ?>"<?= $aktiv === $name ? ' aria-current="page"' : '' ?>><?= e($t['titel']) ?></a></li>
            <?php endforeach; ?>
        </ul>
    </nav>
</header>
<main>
    <?php if (!empty($_SESSION['meldung'])): ?>
        <p class="meldung <?= e($_SESSION['meldung']['art']) ?>" role="status"><?= e($_SESSION['meldung']['text']) ?></p>
        <?php unset($_SESSION['meldung']); ?>
    <?php endif;
}

function fuss(): void
{
    ?>
</main>
<footer class="fuss">OTW – On The Way · Take OTW further.</footer>
</body>
</html>
<?php
}
