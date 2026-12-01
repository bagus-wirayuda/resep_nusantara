<?php
// Router untuk PHP development server. Apache menggunakan .htaccess.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if (str_contains($path, '..') || preg_match('~^/(app|config|database|bin|tests|storage|migrations|includes|docs)(/|$)|/\.|\.(sql|md|zip|log|json|ini|env)$~i', $path)) {
    http_response_code(403);
    exit('Forbidden');
}
$file = __DIR__ . $path;
if ($path !== '/' && is_file($file)) {
    if (str_starts_with($path, '/static/') && !preg_match('/\.(css|js|png|jpg|jpeg|webp|gif|svg|woff2?|mp4|webm|ogg)$/i', $path)) {
        http_response_code(403); exit('Forbidden');
    }
    return false;
}
if ($path !== '/' && $path !== '/index.php') { http_response_code(404); exit('Not found'); }
require __DIR__ . '/index.php';
