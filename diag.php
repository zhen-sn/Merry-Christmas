<?php
declare(strict_types=1);
header('Content-Type: text/plain; charset=utf-8');

echo "=== PHP ===\n";
echo 'version: ' . PHP_VERSION . "\n";
echo 'run user: ' . (function_exists('posix_geteuid') ? posix_getpwuid(posix_geteuid())['name'] : getmyuid()) . "\n";
echo 'script dir: ' . __DIR__ . "\n\n";

echo "=== extensions ===\n";
foreach (['pdo_sqlite', 'sqlite3', 'mbstring', 'fileinfo', 'gd'] as $ext) {
    echo str_pad($ext, 12) . (extension_loaded($ext) ? 'OK' : '*** MISSING ***') . "\n";
}
echo "\n";

$root = __DIR__;
echo "=== dirs ===\n";
foreach (['data', 'uploads', 'dist', 'dist/assets'] as $rel) {
    $p = $root . '/' . $rel;
    $exists = is_dir($p);
    $writable = $exists ? (is_writable($p) ? 'writable' : '*** NOT WRITABLE ***') : '*** MISSING ***';
    echo str_pad($rel, 14) . ($exists ? 'exists  ' : 'missing ') . $writable . "\n";
}
echo 'root writable: ' . (is_writable($root) ? 'yes' : '*** NO ***') . "\n\n";

echo "=== sqlite connect ===\n";
try {
    $pdo = new PDO('sqlite:' . $root . '/data/site.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec('CREATE TABLE IF NOT EXISTS diag_probe (id INTEGER PRIMARY KEY)');
    echo "PDO sqlite: OK\n";
    echo 'db file: ' . $root . '/data/site.sqlite' . (file_exists($root . '/data/site.sqlite') ? ' (exists)' : ' (missing)') . "\n";
} catch (Throwable $e) {
    echo "PDO sqlite: *** FAIL *** " . $e->getMessage() . "\n";
}
echo "\n";

echo "=== static files ===\n";
foreach (['index.html', 'add.php', 'api.php', 'style.css', 'favicon.png'] as $f) {
    echo str_pad($f, 14) . (file_exists($root . '/' . $f) ? 'OK' : '*** MISSING ***') . "\n";
}
