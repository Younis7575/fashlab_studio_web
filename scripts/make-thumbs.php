<?php
/* CLI: php scripts/make-thumbs.php [--force] — builds thumbnails for every stored image. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_SERVER['REQUEST_URI'] = '/'; $_SERVER['REQUEST_METHOD'] = 'GET';
require __DIR__ . '/../includes/bootstrap.php';
$force = in_array('--force', $argv, true);
$paths = [];
foreach (['SELECT image FROM product_images', 'SELECT image FROM categories', 'SELECT image FROM collections'] as $q) {
    try { foreach (db()->query($q)->fetchAll(PDO::FETCH_COLUMN) as $p) if ($p) $paths[$p] = true; } catch (Throwable $e) {}
}
$made = 0;
foreach (array_keys($paths) as $p) $made += tc_make_thumbs((string) $p, $force);
echo count($paths) . " images, $made thumbnails written\n";
