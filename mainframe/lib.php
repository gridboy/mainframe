<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

date_default_timezone_set(FUSEAU);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

session_name('quizsid');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

const LETTRES = ['A', 'B', 'C', 'D'];

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    $dir = dirname(DB_PATH);
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('CREATE TABLE IF NOT EXISTS sessions (
        id INTEGER PRIMARY KEY,
        label TEXT NOT NULL,
        is_open INTEGER NOT NULL DEFAULT 1,
        created_at TEXT NOT NULL
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS responses (
        id INTEGER PRIMARY KEY,
        session_id INTEGER NOT NULL REFERENCES sessions(id) ON DELETE CASCADE,
        name TEXT NOT NULL,
        name_key TEXT NOT NULL,
        answers TEXT NOT NULL,
        score INTEGER NOT NULL,
        duration_s INTEGER NOT NULL,
        submitted_at TEXT NOT NULL,
        UNIQUE (session_id, name_key)
    )');
    return $pdo;
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(400);
        page_head('Page expirée');
        echo '<p class="alert alert-error">La page a expiré. Revenez en arrière, rechargez la page, puis recommencez.</p>';
        page_foot();
        exit;
    }
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function post_string(string $key, int $max): string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = trim(preg_replace('/\s+/u', ' ', $v) ?? '');
    return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
}

/** Taux de réussite d'un score (ou d'une moyenne) sur 20, arrondi à l'unité : « 81 % ». */
function pct(float $score): string
{
    return (string) round($score * 100 / count(questions())) . ' %';
}

/** La session ouverte que rejoignent les stagiaires, ou null s'il n'y en a pas. */
function open_session(): ?array
{
    $row = db()->query('SELECT id, label FROM sessions WHERE is_open = 1 ORDER BY id DESC LIMIT 1')->fetch();
    return $row ?: null;
}

function lower(string $s): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
}

/** Les parties du questionnaire, telles que décrites dans questions.php. */
function parts(): array
{
    static $parts = null;
    return $parts ??= require __DIR__ . '/questions.php';
}

/** Les questions à plat, numérotées à partir de 0, avec l'indice de leur partie. */
function questions(): array
{
    static $flat = null;
    if ($flat === null) {
        $flat = [];
        foreach (parts() as $p => $part) {
            foreach ($part['questions'] as $q) {
                $flat[] = $q + ['part' => $p];
            }
        }
    }
    return $flat;
}

/** @param array<int,int|null> $answers */
function score(array $answers): int
{
    $n = 0;
    foreach (questions() as $i => $q) {
        if (($answers[$i] ?? null) === $q['ok']) {
            $n++;
        }
    }
    return $n;
}

/** @return array<int,array{0:int,1:int}> pour chaque partie : [bonnes réponses, nombre de questions] */
function score_by_part(array $answers): array
{
    $out = [];
    foreach (parts() as $p => $part) {
        $out[$p] = [0, count($part['questions'])];
    }
    foreach (questions() as $i => $q) {
        if (($answers[$i] ?? null) === $q['ok']) {
            $out[$q['part']][0]++;
        }
    }
    return $out;
}

function niveau(int $score): string
{
    if ($score >= SEUIL_ACQUIS) {
        return 'Acquis';
    }
    return $score >= SEUIL_CONSOLIDER ? 'À consolider' : 'À reprendre';
}

function duree(int $s): string
{
    return sprintf('%d min %02d s', intdiv($s, 60), $s % 60);
}

function date_fr(string $iso, string $format = 'd/m/Y H:i'): string
{
    $d = new DateTimeImmutable($iso, new DateTimeZone('UTC'));
    return $d->setTimezone(new DateTimeZone(FUSEAU))->format($format);
}

function page_head(string $title, bool $wide = false): void
{
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo '<!doctype html><html lang="fr"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow">'
        . '<title>' . e($title) . ' – ' . e(APP_SUBTITLE) . '</title>'
        . '<link rel="stylesheet" href="style.css"></head>'
        . '<body><div class="sheet' . ($wide ? ' sheet-wide' : '') . '">'
        . '<header class="masthead"><p class="masthead-sub">' . e(APP_SUBTITLE) . '</p>'
        . '<h1>' . e($title) . '</h1></header><main>';
}

function page_foot(): void
{
    echo '</main></div></body></html>';
}
