<?php
declare(strict_types=1);

define('APP_ROOT', __DIR__);
define('DATA_DIR', APP_ROOT . '/data');
define('UPLOAD_DIR', APP_ROOT . '/uploads');
define('DIST_DIR', APP_ROOT . '/dist');
define('DB_PATH', DATA_DIR . '/site.sqlite');

foreach ([DATA_DIR, UPLOAD_DIR] as $dir) {
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('无法创建目录: ' . $dir);
    }
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec('CREATE TABLE IF NOT EXISTS sites (
        slug       TEXT PRIMARY KEY,
        edit_token TEXT NOT NULL,
        data       TEXT NOT NULL DEFAULT \'{}\',
        created_at INTEGER NOT NULL,
        updated_at INTEGER NOT NULL
    )');
    $pdo->exec('CREATE TABLE IF NOT EXISTS photos (
        id   INTEGER PRIMARY KEY AUTOINCREMENT,
        slug TEXT NOT NULL,
        pid  TEXT NOT NULL,
        name TEXT NOT NULL DEFAULT \'\',
        path TEXT NOT NULL,
        sort INTEGER NOT NULL DEFAULT 0
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_photos_slug ON photos(slug)');
    return $pdo;
}

function validSlug(string $slug): bool
{
    return (bool) preg_match('/^[A-Za-z0-9]{5}$/', $slug);
}

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function newSlug(PDO $pdo, int $len = 5): string
{
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $max = strlen($chars) - 1;
    do {
        $s = '';
        for ($i = 0; $i < $len; $i++) {
            $s .= $chars[random_int(0, $max)];
        }
        $st = $pdo->prepare('SELECT 1 FROM sites WHERE slug = ?');
        $st->execute([$s]);
    } while ($st->fetchColumn());
    return $s;
}

function newToken(): string
{
    return bin2hex(random_bytes(16));
}

function defaultData(): array
{
    return [
        'name'     => '',
        'message'  => '愿今夜的星光，落在你身旁。',
        'removed'  => [],
        'mode'     => 'tree',
        'settings' => [
            'particles'  => 6000,
            'boxes'      => 220,
            'bells'      => 220,
            'primary'    => '#ffd98a',
            'accent'     => '#ff5964',
            'box1'       => '#a02a41',
            'box2'       => '#2d7561',
            'bellColor'  => '#f2c14e',
        ],
        'audio'    => null,
    ];
}

function getSite(PDO $pdo, string $slug): ?array
{
    $st = $pdo->prepare('SELECT * FROM sites WHERE slug = ?');
    $st->execute([$slug]);
    $row = $st->fetch();
    return $row ?: null;
}

function readData(array $row): array
{
    $data = json_decode($row['data'] ?? '{}', true);
    if (!is_array($data)) {
        $data = [];
    }
    return array_replace_recursive(defaultData(), $data);
}

function writeData(PDO $pdo, string $slug, array $data): void
{
    $allowedKeys = ['name', 'message', 'removed', 'mode', 'settings', 'audio'];
    $clean = [];
    foreach ($allowedKeys as $key) {
        if (array_key_exists($key, $data)) {
            $clean[$key] = $data[$key];
        }
    }
    $st = $pdo->prepare('UPDATE sites SET data = ?, updated_at = ? WHERE slug = ?');
    $st->execute([json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), time(), $slug]);
}

function listPhotos(PDO $pdo, string $slug): array
{
    $st = $pdo->prepare('SELECT pid, name, path, sort FROM photos WHERE slug = ? ORDER BY sort ASC, id ASC');
    $st->execute([$slug]);
    $rows = $st->fetchAll();
    return array_map(static function ($row) {
        return [
            'id'   => $row['pid'],
            'name' => $row['name'],
            'url'  => '/uploads/' . $row['path'],
        ];
    }, $rows);
}

function cookieName(string $slug): string
{
    return 'edit_' . $slug;
}

function isOwner(string $slug, string $token): bool
{
    $key = cookieName($slug);
    return isset($_COOKIE[$key]) && hash_equals($token, (string) $_COOKIE[$key]);
}

function setOwnerCookie(string $slug, string $token): void
{
    setcookie(cookieName($slug), $token, [
        'expires'  => time() + 365 * 86400,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function jsonOut(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
