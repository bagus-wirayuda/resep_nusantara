<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Database as DB;

$settings = config('db');
if (!preg_match('/^[a-zA-Z0-9_]+$/D', $settings['name'])) exit("Nama database tidak valid.\n");
$server = DB::connect(false);
$server->exec('CREATE DATABASE IF NOT EXISTS `' . $settings['name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$schema = file_get_contents(ROOT . '/database/schema.sql');
foreach (explode(';', $schema) as $sql) {
    if (trim($sql) !== '') DB::query($sql);
}
require ROOT . '/database/migrate.php';
echo "Skema dan migrasi selesai. Data lama dipertahankan.\n";
if (in_array('--seed', $argv, true)) require ROOT . '/database/seed.php';
