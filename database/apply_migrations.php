<?php
/**
 * database/apply_migrations.php - Menerapkan file migrasi SQL di database/migrations/ ke Supabase
 * Jalankan via CLI: php database/apply_migrations.php
 */

require_once __DIR__ . '/../api/config/database.php';

Database::initEnv();
$db = Database::getConnection();

$files = glob(__DIR__ . '/migrations/*.sql');
sort($files);

if (empty($files)) {
    echo "Tidak ada file migrasi ditemukan." . PHP_EOL;
    exit(0);
}

foreach ($files as $file) {
    $name = basename($file);
    echo "Menerapkan migrasi: {$name} ... ";
    $sql = file_get_contents($file);
    $db->exec($sql);
    echo "OK" . PHP_EOL;
}

