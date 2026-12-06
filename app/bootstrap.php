<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
spl_autoload_register(function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = ROOT . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) require $file;
    }
});
require ROOT . '/app/helpers.php';
date_default_timezone_set(config('timezone'));
ini_set('display_errors', config('debug') ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT . '/storage/logs/php.log');
error_reporting(E_ALL);

if (PHP_SAPI !== 'cli') {
    ini_set('session.use_strict_mode', '1');
    session_name('nusantara_session');
    session_set_cookie_params(['httponly'=>true, 'samesite'=>'Lax', 'secure'=>(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'), 'path'=>base_path() ?: '/']);
    session_start();
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self'; script-src 'self'; font-src 'self'; frame-src https://www.youtube-nocookie.com; object-src 'none'; base-uri 'self'; form-action 'self'");
    header('Cache-Control: no-store');
    set_exception_handler(function (Throwable $error): void {
        $status = $error instanceof App\Core\HttpException ? $error->status : 500;
        http_response_code($status);
        if ($status >= 500) error_log((string)$error);
        $message = $status < 500 ? $error->getMessage() : 'Layanan sedang mengalami kendala. Silakan coba kembali.';
        $detail = config('debug') ? $error->getMessage() : '';
        require ROOT . '/app/Views/error.php';
    });
    if (($_SERVER['REQUEST_METHOD']??'GET')==='POST' && empty($_POST) && (int)($_SERVER['CONTENT_LENGTH']??0)>0) {
        throw new App\Core\HttpException(413,'Unggahan melebihi batas server. Gunakan video lebih kecil atau sesuaikan post_max_size pada PHP.');
    }
}
