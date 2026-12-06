<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/app/bootstrap.php';

try {
    require ROOT . '/database/update.php';
    fwrite(STDOUT, "Pembaruan database selesai. Data lama dipertahankan.\n");
} catch (Throwable $error) {
    error_log((string) $error);
    fwrite(STDERR, "Pembaruan database gagal: " . $error->getMessage() . PHP_EOL);
    exit(1);
}
