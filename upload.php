<?php
declare(strict_types=1);
require __DIR__ . '/db.php';

// 不依赖 fileinfo 扩展：直接读文件头魔数识别真实类型
function detectImageSuffix(string $path): ?string
{
    $h = @file_get_contents($path, false, null, 0, 16);
    if ($h === false || strlen($h) < 4) {
        return null;
    }
    if (str_starts_with($h, "\x89PNG\r\n\x1a\n")) {
        return '.png';
    }
    if (str_starts_with($h, "\xff\xd8\xff")) {
        return '.jpg';
    }
    if (substr($h, 0, 4) === 'RIFF' && substr($h, 8, 4) === 'WEBP') {
        return '.webp';
    }
    return null;
}

function detectAudioSuffix(string $path, string $ext): ?string
{
    $whitelist = ['.mp3' => '.mp3', '.m4a' => '.m4a', '.wav' => '.wav', '.ogg' => '.ogg', '.webm' => '.webm'];
    $h = @file_get_contents($path, false, null, 0, 16);
    $h = $h === false ? '' : $h;
    $detected = null;
    if (str_starts_with($h, 'ID3') || (strlen($h) >= 2 && ord($h[0]) === 0xff && (ord($h[1]) & 0xe0) === 0xe0)) {
        $detected = '.mp3';
    } elseif (substr($h, 0, 4) === 'RIFF' && substr($h, 8, 4) === 'WAVE') {
        $detected = '.wav';
    } elseif (str_starts_with($h, 'OggS')) {
        $detected = '.ogg';
    } elseif (substr($h, 4, 4) === 'ftyp') {
        $detected = '.m4a';
    } elseif (str_starts_with($h, "\x1a\x45\xdf\xa3")) {
        $detected = '.webm';
    }
    if ($detected === null && isset($whitelist['.' . $ext])) {
        $detected = '.' . $ext;
    }
    return ($detected !== null && isset($whitelist[$detected])) ? $whitelist[$detected] : null;
}

$slug = (string) ($_GET['slug'] ?? '');
if (!validSlug($slug)) {
    jsonOut(['error' => 'bad-slug'], 400);
}
$pdo = db();
$site = getSite($pdo, $slug);
if (!$site) {
    jsonOut(['error' => 'not-found'], 404);
}
if (!isOwner($slug, (string) $site['edit_token'])) {
    jsonOut(['error' => 'forbidden'], 403);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonOut(['error' => 'method-not-allowed'], 405);
}

$type = (string) ($_GET['type'] ?? 'photo');
$dir = UPLOAD_DIR . '/' . $slug;

if ($type === 'audio') {
    if (empty($_FILES['file'])) {
        jsonOut(['error' => 'no-file'], 400);
    }
    $file = $_FILES['file'];
    if ($file['error'] !== UPLOAD_ERR_OK || filesize($file['tmp_name']) > 8 * 1024 * 1024) {
        jsonOut(['error' => 'audio-too-large'], 400);
    }
    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    $suffix = detectAudioSuffix($file['tmp_name'], $ext);
    if ($suffix === null) {
        jsonOut(['error' => 'bad-audio'], 400);
    }
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $name = bin2hex(random_bytes(12)) . $suffix;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        jsonOut(['error' => 'save-failed'], 500);
    }
    $data = readData($site);
    $data['audio'] = ['name' => mb_substr(basename($file['name']), 0, 80, 'UTF-8'), 'path' => $slug . '/' . $name];
    writeData($pdo, $slug, $data);
    jsonOut(['ok' => true, 'name' => $data['audio']['name'], 'url' => '/uploads/' . $slug . '/' . $name]);
}

if (($_GET['action'] ?? '') === 'delete') {
    $pid = (string) ($_GET['pid'] ?? '');
    $st = $pdo->prepare('SELECT path FROM photos WHERE slug = ? AND pid = ?');
    $st->execute([$slug, $pid]);
    $path = $st->fetchColumn();
    if ($path === false) {
        jsonOut(['error' => 'not-found'], 404);
    }
    @unlink(UPLOAD_DIR . '/' . $path);
    $pdo->prepare('DELETE FROM photos WHERE slug = ? AND pid = ?')->execute([$slug, $pid]);
    jsonOut(['ok' => true]);
}

if ($type === 'photo') {
    $files = $_FILES['photos'] ?? ($_FILES['file'] ?? null);
    if (!is_array($files) || !isset($files['name'])) {
        jsonOut(['error' => 'no-file'], 400);
    }
    $names = is_array($files['name']) ? $files['name'] : [$files['name']];
    $result = [];
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $sort = (int) $pdo->query('SELECT COUNT(*) FROM photos WHERE slug = ' . $pdo->quote($slug))->fetchColumn();
    foreach ($names as $i => $original) {
        $error = is_array($files['error']) ? ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) : ($files['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            continue;
        }
        $tmp = is_array($files['tmp_name']) ? ($files['tmp_name'][$i] ?? '') : ($files['tmp_name'] ?? '');
        if ($tmp === '' || filesize($tmp) > 8 * 1024 * 1024) {
            continue;
        }
        $suffix = detectImageSuffix($tmp);
        if ($suffix === null) {
            continue;
        }
        $fname = bin2hex(random_bytes(12)) . $suffix;
        if (!move_uploaded_file($tmp, $dir . '/' . $fname)) {
            continue;
        }
        $pid = bin2hex(random_bytes(8));
        $baseName = mb_substr(basename($original), 0, 80, 'UTF-8');
        $st = $pdo->prepare('INSERT INTO photos (slug, pid, name, path, sort) VALUES (?,?,?,?,?)');
        $st->execute([$slug, $pid, $baseName, $slug . '/' . $fname, $sort++]);
        $result[] = ['id' => $pid, 'name' => $baseName, 'url' => '/uploads/' . $slug . '/' . $fname];
    }
    jsonOut(['ok' => true, 'photos' => $result]);
}

jsonOut(['error' => 'bad-type'], 400);
