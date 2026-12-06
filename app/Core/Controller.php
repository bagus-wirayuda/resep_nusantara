<?php
declare(strict_types=1);
namespace App\Core;

abstract class Controller
{
    protected function view(string $template, array $data = [], string $title = ''): void
    {
        extract($data, EXTR_SKIP);
        $pageTitle = $title ?: config('name');
        $user = current_user();
        $unread = $user ? (int) Database::value('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0', [$user['id']]) : 0;
        ob_start();
        require ROOT . '/app/Views/' . $template . '.php';
        $content = ob_get_clean();
        require ROOT . '/app/Views/layouts/main.php';
    }

    protected function login(): array
    {
        $user = current_user();
        if (!$user) {
            flash('Masuk untuk melanjutkan.', 'info');
            $_SESSION['intended'] = current_route();
            redirect('login');
        }
        return $user;
    }

    protected function admin(): array
    {
        $user = $this->login();
        if ($user['role'] !== 'admin') {
            throw new HttpException(403, 'Halaman ini hanya dapat diakses admin.');
        }
        return $user;
    }
    protected function roles(string ...$roles): array
    {
        $user=$this->login();
        if (!in_array($user['role'],$roles,true)) throw new HttpException(403,'Akses tidak diizinkan untuk peran Anda.');
        return $user;
    }
}
