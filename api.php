<?php
declare(strict_types=1);
require __DIR__ . '/db.php';

$slug = (string) ($_GET['slug'] ?? '');
if (!validSlug($slug)) {
    jsonOut(['error' => 'bad-slug'], 400);
}
$pdo = db();
$site = getSite($pdo, $slug);
if (!$site) {
    jsonOut(['error' => 'not-found'], 404);
}
$owner = isOwner($slug, (string) $site['edit_token']);
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $data = readData($site);
    $audio = $data['audio'];
    if (is_array($audio) && !empty($audio['path'])) {
        $audio['url'] = '/uploads/' . $audio['path'];
    } else {
        $audio = null;
    }
    jsonOut([
        'owner'  => $owner,
        'slug'   => $slug,
        'site'   => [
            'name'     => $data['name'],
            'message'  => $data['message'],
            'removed'  => $data['removed'],
            'mode'     => $data['mode'],
            'settings' => $data['settings'],
            'audio'    => $audio,
        ],
        'photos' => listPhotos($pdo, $slug),
    ]);
}

if ($method === 'POST') {
    if (!$owner) {
        jsonOut(['error' => 'forbidden'], 403);
    }
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) {
        jsonOut(['error' => 'bad-body'], 400);
    }
    $data = readData($site);
    if (array_key_exists('name', $body)) {
        $data['name'] = mb_substr(trim((string) $body['name']), 0, 40, 'UTF-8');
    }
    if (array_key_exists('message', $body)) {
        $msg = trim((string) $body['message']);
        $data['message'] = mb_substr($msg === '' ? '愿今夜的星光，落在你身旁。' : $msg, 0, 120, 'UTF-8');
    }
    if (array_key_exists('removed', $body) && is_array($body['removed'])) {
        $data['removed'] = array_values(array_slice($body['removed'], 0, 200));
    }
    if (array_key_exists('mode', $body) && in_array($body['mode'], ['tree', 'float'], true)) {
        $data['mode'] = $body['mode'];
    }
    if (array_key_exists('settings', $body) && is_array($body['settings'])) {
        $defaults = defaultData()['settings'];
        $settings = $data['settings'];
        foreach ($defaults as $key => $fallback) {
            if (!array_key_exists($key, $body['settings'])) {
                continue;
            }
            $value = $body['settings'][$key];
            if (is_string($fallback)) {
                $settings[$key] = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $value) ? $value : $fallback;
            } else {
                $settings[$key] = max(0, min(10000, (int) $value));
            }
        }
        $data['settings'] = $settings;
    }
    writeData($pdo, $slug, $data);
    jsonOut(['ok' => true, 'updated_at' => time()]);
}

jsonOut(['error' => 'method-not-allowed'], 405);
