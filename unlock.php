<?php
declare(strict_types=1);
require __DIR__ . '/db.php';

$slug = (string) ($_GET['slug'] ?? '');
if (!validSlug($slug)) {
    jsonOut(['error' => 'bad-slug'], 400);
}
$site = getSite(db(), $slug);
if (!$site) {
    jsonOut(['error' => 'not-found'], 404);
}
$body = json_decode(file_get_contents('php://input'), true);
$token = is_array($body) ? (string) ($body['token'] ?? '') : '';
if ($token === '' || !hash_equals((string) $site['edit_token'], $token)) {
    jsonOut(['error' => 'bad-token'], 401);
}
setOwnerCookie($slug, (string) $site['edit_token']);
jsonOut(['ok' => true]);
