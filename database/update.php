<?php
declare(strict_types=1);

use App\Core\Database as DB;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$lockName = 'resep_nusantara:' . substr(hash('sha256', (string) DB::value('SELECT DATABASE()')), 0, 40);
if ((int) DB::value('SELECT GET_LOCK(?, 30)', [$lockName]) !== 1) {
    throw new RuntimeException('Pembaruan database sedang berjalan atau kunci database tidak tersedia.');
}

try {
    $schema = file_get_contents(ROOT . '/database/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Berkas database/schema.sql tidak dapat dibaca.');
    }
    foreach (explode(';', $schema) as $statement) {
        if (trim($statement) !== '') {
            DB::query($statement);
        }
    }
    require ROOT . '/database/migrate.php';
} finally {
    DB::value('SELECT RELEASE_LOCK(?)', [$lockName]);
}
