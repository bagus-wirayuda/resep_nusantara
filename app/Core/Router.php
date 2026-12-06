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
        if (!in_array($route,['login','register','forgot-password','reset-password'],true)) {
            $user=\current_user();
            if (!$user) { $_SESSION['intended']=$route; \redirect('login'); }
            if (!\can_route($route,$user['role'])) throw new HttpException(403,'Peran Anda tidak memiliki akses ke halaman ini.');
        }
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
