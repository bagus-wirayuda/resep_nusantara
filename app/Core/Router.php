<?php
declare(strict_types=1);
namespace App\Core;

final class Router
{
    public function dispatch(string $route, array $routes): void
    {
        if (!isset($routes[$route])) {
            throw new HttpException(404, 'Halaman yang Anda cari tidak ditemukan.');
        }
        [$methods, $controller, $action] = $routes[$route];
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, explode('|', $methods), true)) {
            header('Allow: ' . str_replace('|', ', ', $methods));
            throw new HttpException(405, 'Metode permintaan tidak diizinkan.');
        }
        if ($method === 'POST') {
            $token = input('csrf_token');
            if (!$token || !hash_equals(csrf_token(), $token)) {
                throw new HttpException(419, 'Sesi formulir berakhir. Muat ulang halaman lalu coba kembali.');
            }
        }
        (new $controller())->$action();
    }
}
