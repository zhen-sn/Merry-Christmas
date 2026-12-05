<?php
declare(strict_types=1);
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('405 Method Not Allowed');
}

$slug = (string) ($_POST['slug'] ?? '');
if (!validSlug($slug)) {
    http_response_code(404);
    exit('404 Not Found');
}
$pdo = db();
$st = $pdo->prepare('SELECT * FROM sites WHERE slug = ?');
$st->execute([$slug]);
$site = $st->fetch();
if (!$site) {
    http_response_code(404);
    exit('404 Not Found');
}

$action = (string) ($_POST['action'] ?? '');

if ($action === 'unlock') {
    $token = (string) ($_POST['token'] ?? '');
    if (hash_equals((string) $site['edit_token'], $token)) {
        setOwnerCookie($slug, (string) $site['edit_token']);
    }
    header('Location: /' . $slug);
    exit;
}

if (!isOwner($slug, (string) $site['edit_token'])) {
    http_response_code(403);
    exit('403 Forbidden');
}

switch ($action) {
    case 'profile':
        $name   = trim((string) ($_POST['name'] ?? ''));
        $bio    = trim((string) ($_POST['bio'] ?? ''));
        $accent = (string) ($_POST['accent'] ?? '#c9a227');
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
            $accent = '#c9a227';
        }
        $name = mb_substr($name, 0, 40, 'UTF-8');
        $bio  = mb_substr($bio, 0, 500, 'UTF-8');
        if ($name === '') {
            http_response_code(400);
            exit('名称不能为空');
        }
        $pdo->prepare('UPDATE sites SET name=?, bio=?, accent=?, updated_at=? WHERE slug=?')
            ->execute([$name, $bio, $accent, time(), $slug]);
        break;

    case 'upload':
        $files = $_FILES['photos'] ?? null;
        if (is_array($files) && isset($files['name']) && is_array($files['name'])) {
            $map = [
                'image/jpeg' => '.jpg',
                'image/png'  => '.png',
                'image/webp' => '.webp',
                'image/gif'  => '.gif',
            ];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $dir = UPLOAD_DIR . '/' . $slug;
            foreach ($files['name'] as $i => $unused) {
                if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    continue;
                }
                $tmp = $files['tmp_name'][$i];
                $mime = $finfo->file($tmp);
                if (!isset($map[$mime])) {
                    continue;
                }
                if (filesize($tmp) > 5 * 1024 * 1024) {
                    continue;
                }
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $fname = bin2hex(random_bytes(12)) . $map[$mime];
                if (move_uploaded_file($tmp, $dir . '/' . $fname)) {
                    $pdo->prepare('INSERT INTO photos (slug, path, sort) VALUES (?,?,?)')
                        ->execute([$slug, $slug . '/' . $fname, $i]);
                }
            }
        }
        break;

    case 'delete_photo':
        $id = (int) ($_POST['photo_id'] ?? 0);
        $ps = $pdo->prepare('SELECT path FROM photos WHERE id=? AND slug=?');
        $ps->execute([$id, $slug]);
        $path = $ps->fetchColumn();
        if ($path !== false) {
            @unlink(UPLOAD_DIR . '/' . $path);
            $pdo->prepare('DELETE FROM photos WHERE id=?')->execute([$id]);
        }
        break;

    default:
        http_response_code(400);
        exit('400 Bad Request');
}

header('Location: /' . $slug);
exit;
