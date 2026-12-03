<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

/*
 * Admin-only full backup: database as .sql, uploaded images as .zip.
 * Used for moving the store to new hosting. Nothing is changed or deleted.
 */
$admin = require_admin();

$what = (string) ($_GET['download'] ?? '');

if ($what === 'db') {
    @set_time_limit(0);
    $db = db();
    $name = 'fashlab-db-' . date('Ymd-His') . '.sql';
    header('Content-Type: application/sql; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Cache-Control: no-store');

    echo "-- Fashlab Studio database backup " . date('c') . "\n";
    echo "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n";

    $tables = $db->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM);
    foreach ($tables as [$table, $type]) {
        if ($type !== 'BASE TABLE') continue;
        $create = $db->query('SHOW CREATE TABLE `' . str_replace('`', '``', $table) . '`')->fetch(PDO::FETCH_NUM)[1];
        echo "DROP TABLE IF EXISTS `$table`;\n$create;\n\n";

        $stmt = $db->query('SELECT * FROM `' . str_replace('`', '``', $table) . '`', PDO::FETCH_ASSOC);
        $batch = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $vals = array_map(static fn ($v) => $v === null ? 'NULL' : $db->quote((string) $v), array_values($row));
            $batch[] = '(' . implode(',', $vals) . ')';
            if (count($batch) >= 100) {
                echo 'INSERT INTO `' . $table . '` VALUES ' . implode(",\n", $batch) . ";\n";
                $batch = [];
                @flush();
            }
        }
        if ($batch) echo 'INSERT INTO `' . $table . '` VALUES ' . implode(",\n", $batch) . ";\n";
        echo "\n";
    }
    echo "SET FOREIGN_KEY_CHECKS=1;\n";
    record_activity('backup_download', null, null, 'Downloaded database backup');
    exit;
}

if ($what === 'uploads') {
    @set_time_limit(0);
    $base = realpath(__DIR__ . '/../uploads');
    if (!$base || !class_exists('ZipArchive')) {
        http_response_code(500);
        exit('Uploads folder or ZipArchive not available.');
    }
    $tmp = tempnam(sys_get_temp_dir(), 'fxup');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::OVERWRITE);
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if ($file->isFile()) {
            $zip->addFile($file->getPathname(), 'uploads/' . substr($file->getPathname(), strlen($base) + 1));
        }
    }
    $zip->close();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="fashlab-uploads-' . date('Ymd-His') . '.zip"');
    header('Content-Length: ' . filesize($tmp));
    header('Cache-Control: no-store');
    readfile($tmp);
    @unlink($tmp);
    record_activity('backup_download', null, null, 'Downloaded uploads backup');
    exit;
}

$page_title = 'Backup';
$active     = 'settings';
ob_start();
?>
<div class="page-header"><div><h1>Backup</h1><p>Download a full copy of the store (for safe keeping or moving hosting).</p></div></div>
<div class="card">
    <div class="card-title">Full backup</div>
    <p style="margin:0 0 14px">These downloads change nothing on the site.</p>
    <a class="btn btn-primary" href="<?= e(url('/admin/backup.php?download=db')) ?>"><i class="fa-solid fa-database"></i> Download database (.sql)</a>
    <a class="btn btn-outline" href="<?= e(url('/admin/backup.php?download=uploads')) ?>" style="margin-left:8px"><i class="fa-solid fa-images"></i> Download uploaded images (.zip)</a>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
