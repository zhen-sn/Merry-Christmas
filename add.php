<?php
declare(strict_types=1);
require __DIR__ . '/db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));
    if ($name === '') {
        $error = '名称不能为空';
    } elseif (mb_strlen($name, 'UTF-8') > 40) {
        $error = '名称最多 40 字';
    } else {
        $pdo = db();
        $slug = newSlug($pdo);
        $token = newToken();
        $data = defaultData();
        $data['name'] = mb_substr($name, 0, 40, 'UTF-8');
        if ($message !== '') {
            $data['message'] = mb_substr($message, 0, 120, 'UTF-8');
        }
        $now = time();
        $st = $pdo->prepare('INSERT INTO sites (slug, edit_token, data, created_at, updated_at) VALUES (?,?,?,?,?)');
        $st->execute([$slug, $token, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $now, $now]);
        setOwnerCookie($slug, $token);
        header('Location: /' . $slug);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>创建我的圣诞树</title>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<div class="wrap">
  <div class="card">
    <h1>创建我的圣诞树</h1>
    <p class="sub">填一个称呼，生成专属 5 位地址的 3D 圣诞树</p>
    <?php if ($error !== ''): ?>
      <p class="err"><?= h($error) ?></p>
    <?php endif; ?>
    <form method="post" action="/add.php">
      <label>你的称呼</label>
      <input type="text" name="name" placeholder="例如：小明" required maxlength="40">
      <label>祝福语（可选）</label>
      <textarea name="message" placeholder="写下想说的话"></textarea>
      <button type="submit">生成我的圣诞树</button>
    </form>
    <p class="tip">创建后进入你的圣诞树页面，可直接在界面里修改祝福、布置和回忆相册。编辑口令保存在本浏览器，换设备时可在页面底部输入口令恢复编辑权。</p>
  </div>
</div>
</body>
</html>
