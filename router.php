<?php
declare(strict_types=1);
// 本地开发路由：php -S 127.0.0.1:8000 router.php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = rawurldecode((string) $uri);
$file = __DIR__ . $uri;

// 真实存在的静态文件（dist 构建产物、uploads、php 脚本）交给内置服务器处理
if ($uri !== '/' && is_file($file)) {
    return false;
}
if ($uri === '/assets' || str_starts_with($uri, '/assets/')
    || str_starts_with($uri, '/audio/') || str_starts_with($uri, '/fonts/')
    || str_starts_with($uri, '/favicon')) {
    return false;
}
if ($uri === '/' || $uri === '/index.html') {
    require __DIR__ . '/index.php';
    return true;
}
if (preg_match('#^/([A-Za-z0-9]{5})/?$#', $uri)) {
    require __DIR__ . '/index.php';
    return true;
}
http_response_code(404);
echo '404 Not Found';
return true;
