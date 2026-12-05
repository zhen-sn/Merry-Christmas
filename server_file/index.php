<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

// 生产入口：所有非 API、非静态请求由 nginx rewrite 到此，输出前端单页。
// 前端从 location.pathname 读取 /{slug} 决定站点模式。
// 兼容两种布局：dist/ 子目录（npm run build 原始产物）或 dist 内容已平铺到根目录（server_file 部署包）
$index = DIST_DIR . '/index.html';
if (!is_file($index)) {
    $index = APP_ROOT . '/index.html';
}
if (!is_file($index)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo '前端尚未构建：先在服务器执行 npm run build 生成 dist/。';
    exit;
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
readfile($index);
