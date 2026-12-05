<?php
declare(strict_types=1);
require __DIR__ . '/db.php';

$slug = (string) ($_GET['slug'] ?? '');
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
$owner = isOwner($slug, (string) $site['edit_token']);
$ps = $pdo->prepare('SELECT * FROM photos WHERE slug = ? ORDER BY sort ASC, id ASC');
$ps->execute([$slug]);
$photos = $ps->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($site['name']) ?></title>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<div class="wrap">
  <div class="card" style="--gold:<?= h($site['accent']) ?>">
    <div class="hero">
      <h1><?= h($site['name']) ?></h1>
      <p class="bio"><?= h($site['bio']) ?></p>
      <div class="url">/<?= h($slug) ?></div>
    </div>

    <?php if (!$photos): ?>
      <div class="empty">还没有图片</div>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($photos as $p): ?>
          <div class="thumb-del">
            <img src="/uploads/<?= h($p['path']) ?>" alt="photo">
            <?php if ($owner): ?>
            <form method="post" action="/save.php">
              <input type="hidden" name="action" value="delete_photo">
              <input type="hidden" name="slug" value="<?= h($slug) ?>">
              <input type="hidden" name="photo_id" value="<?= (int) $p['id'] ?>">
              <button class="danger" type="submit">删除</button>
            </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($owner): ?>
    <div class="admin">
      <h2>编辑我的页面</h2>
      <form method="post" action="/save.php">
        <input type="hidden" name="action" value="profile">
        <input type="hidden" name="slug" value="<?= h($slug) ?>">
        <div class="row">
          <div><label>名称</label><input type="text" name="name" value="<?= h($site['name']) ?>" required maxlength="40"></div>
          <div><label>主题色</label><input type="color" name="accent" value="<?= h($site['accent']) ?>"></div>
        </div>
        <label>简介</label>
        <textarea name="bio"><?= h($site['bio']) ?></textarea>
        <button type="submit">保存资料</button>
      </form>
      <form method="post" action="/save.php" enctype="multipart/form-data" style="margin-top:24px">
        <input type="hidden" name="action" value="upload">
        <input type="hidden" name="slug" value="<?= h($slug) ?>">
        <label>上传图片（可多选，单张 ≤ 5MB）</label>
        <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple style="margin-top:8px;color:#ddd">
        <button type="submit">上传图片</button>
      </form>
      <p class="tip">编辑口令（换设备时输入可恢复编辑权，请自行保存）：<br>
        <span class="token"><?= h($site['edit_token']) ?></span></p>
    </div>
    <?php else: ?>
    <div class="admin">
      <h2>管理此页面</h2>
      <form method="post" action="/save.php">
        <input type="hidden" name="action" value="unlock">
        <input type="hidden" name="slug" value="<?= h($slug) ?>">
        <label>输入编辑口令</label>
        <input type="text" name="token" placeholder="32 位口令">
        <button type="submit">解锁编辑</button>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
