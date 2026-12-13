<?php
declare(strict_types=1);

use App\Core\Database as DB;
use App\Core\HttpException;

function config(string $key): mixed
{
    static $config;
    $config ??= (static fn(): array => require ROOT . '/config/app.php')();
    return $config[$key] ?? null;
}

function e(mixed $value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function input(string $key, string $default = '', ?array $source = null): string
{
    $v = ($source ?? $_POST)[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}
function get(string $key, string $default = ''): string { return input($key, $default, $_GET); }
function password_input(string $key = 'password'): string { return is_string($_POST[$key]??null) ? $_POST[$key] : ''; }
function validate_password(string $password): void
{
    require_length($password,8,72,'Kata sandi');
    if (strlen($password)>72) throw new InvalidArgumentException('Kata sandi terlalu panjang. Gunakan kombinasi yang lebih pendek.');
}
function number(string $key, int $default = 0, ?array $source = null): int
{
    $v = ($source ?? $_POST)[$key] ?? null;
    return is_scalar($v) && filter_var($v, FILTER_VALIDATE_INT) !== false ? (int)$v : $default;
}
function base_path(): string
{
    if (config('base_path') !== null) return rtrim(config('base_path'), '/');
    $path = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $path = preg_replace('~/admin$~', '', $path);
    return $path === '/' || $path === '.' ? '' : rtrim($path, '/');
}
function url(string $route = 'home', array $params = []): string
{
    return base_path() . '/index.php' . ($route === 'home' && !$params ? '' : '?' . http_build_query(['r' => $route] + $params));
}
function asset(string $path): string { return base_path() . '/static/' . ltrim($path, '/'); }
function redirect(string $route, array $params = []): never { header('Location: ' . url($route, $params), true, 303); exit; }
function current_route(): string { return defined('LEGACY_ROUTE') ? LEGACY_ROUTE : get('r', 'home'); }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf(): string { return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">'; }
function flash(string $message, string $type = 'success'): void { $_SESSION['flashes'][] = ['message' => $message, 'type' => $type]; }
function flashes(): array { $items = $_SESSION['flashes'] ?? []; unset($_SESSION['flashes']); return $items; }
function current_user(): ?array
{
    static $loaded = false, $user = null;
    if (!$loaded) {
        $loaded = true;
        if (isset($_SESSION['user_id'])) {
            $user = DB::one('SELECT id,username,email,role,is_active,is_premium,bio,created_at,auth_version FROM users WHERE id=?', [$_SESSION['user_id']]);
            if (!$user || !$user['is_active'] || (int)$user['auth_version'] !== (int)($_SESSION['auth_version'] ?? -1)) {
                unset($_SESSION['user_id']);
                $user = null;
            }
        }
    }
    return $user;
}
function role_label(string $role): string { return ['customer'=>'Customer','seller'=>'Seller','admin'=>'Admin','pimpinan'=>'Pimpinan'][$role]??'Pengguna'; }
function role_home(string $role): string { return ['admin'=>'admin','seller'=>'home','pimpinan'=>'leader','customer'=>'home'][$role]??'home'; }
function can_route(string $route,string $role): bool
{
    if (in_array($route,['home','recipe','shop','store','product','account','account/edit','settings','notifications','dashboard','logout'],true)) return in_array($role,['customer','seller','admin','pimpinan'],true);
    if (str_starts_with($route,'admin')) return $role==='admin';
    if (str_starts_with($route,'leader')) return $role==='pimpinan';
    if (str_starts_with($route,'seller') || $route==='product/submit') return $role==='seller';
    if (in_array($route,['my-recipes','recipe/create','recipe/edit','recipe/delete'],true)) return in_array($role,['seller','admin'],true);
    if (in_array($route,['cart','checkout','orders','order'],true)) return $role==='customer';
    if (in_array($route,['favorites','favorite','comment','rate'],true)) return in_array($role,['customer','seller'],true);
    return false;
}
function money(mixed $amount): string
{
    $amount = explode('.', (string)$amount)[0];
    return 'Rp' . preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $amount);
}
function date_id(?string $date, bool $time = false): string
{
    if (!$date) return '—';
    $months = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $ts = strtotime($date);
    return date('j', $ts) . ' ' . $months[(int)date('n', $ts)] . ' ' . date('Y', $ts) . ($time ? ' · ' . date('H:i', $ts) : '');
}
function lines(string $text): array
{
    $text = str_replace(['\\r\\n', '\\n', "\r"], ["\n", "\n", ''], $text);
    return array_values(array_filter(array_map('trim', explode("\n", $text)), fn($v) => $v !== ''));
}
function image_url(?string $file, string $name = ''): string
{
    if ($file && basename($file) === $file) {
        if (is_file(ROOT . '/static/uploads/' . $file)) {
            return asset('uploads/' . rawurlencode($file));
        }

        // Produk contoh lama tetap menampilkan foto baru tanpa mengubah nilai di database.
        $file = match ($file) {
            'bumbu-rendang.svg' => 'bumbu-rendang.webp',
            'bumbu-soto.svg' => 'bumbu-soto.webp',
            'sambal.svg' => 'sambal.webp',
            default => $file,
        };
        if (is_file(ROOT . '/static/images/recipes/' . $file)) {
            return asset('images/recipes/' . rawurlencode($file));
        }
    }
    return asset('images/rempah-editorial.webp');
}
function food_photo(?string $file, string $alt, bool $eager = false): string
{
    $loading=$eager?'eager':'lazy';
    if (preg_match('/^atlas-([1-6])$/D',$file??'',$m)) return '<span class="food-photo atlas tile-'.$m[1].'"><img src="'.e(asset('images/recipe-atlas.png')).'" alt="'.e($alt).'" loading="'.$loading.'" width="1536" height="1024"></span>';
    return '<span class="food-photo"><img src="'.e(image_url($file,$alt)).'" alt="'.e($alt).'" loading="'.$loading.'" width="800" height="600"></span>';
}
function badge(string $status): string
{
    $labels = ['Approved'=>'Terbit','Pending'=>'Menunggu','Rejected'=>'Ditolak','Paid'=>'Dibayar','Processing'=>'Diproses','Shipped'=>'Dikirim','Completed'=>'Selesai','Cancelled'=>'Dibatalkan','Active'=>'Aktif','Inactive'=>'Nonaktif'];
    $class = in_array($status, ['Active','Approved','Completed','Paid','Berhasil (Simulasi)','Berhasil (Simulasi QRIS)'], true) ? 'success' : (in_array($status, ['Rejected','Cancelled'], true) ? 'danger' : 'neutral');
    return '<span class="badge badge-' . $class . '">' . e($labels[$status] ?? $status) . '</span>';
}
function notify(int $userId, string $title, string $message, ?int $recipeId = null): void
{
    DB::query('INSERT INTO notifications(user_id,title,message,recipe_id) VALUES(?,?,?,?)', [$userId,$title,$message,$recipeId]);
}
function require_length(string $text, int $min, int $max, string $label): void
{
    if (mb_strlen($text) < $min || mb_strlen($text) > $max) throw new \InvalidArgumentException("$label harus berisi $min–$max karakter.");
}
function not_found(): never { throw new HttpException(404, 'Data yang Anda cari tidak ditemukan.'); }
function icon(string $name, int $size = 20): string
{
    $paths = [
        'search'=>'<circle cx="10.8" cy="10.8" r="7.3"/><path d="m16 16 4.5 4.5"/>',
        'book'=>'<path d="M4 4h6a3 3 0 0 1 3 3v14a4 4 0 0 0-4-2H3V4h1Zm9 3a3 3 0 0 1 3-3h5v15h-4a4 4 0 0 0-4 2"/>',
        'heart'=>'<path d="M20.8 4.8a5.5 5.5 0 0 0-7.8 0L12 6l-1.1-1.2a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.4a5.5 5.5 0 0 0 0-7.8Z"/>',
        'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'star'=>'<path d="m12 3 2.8 5.7 6.3.9-4.5 4.4 1.1 6.2L12 17.3l-5.7 3 1.1-6.3L3 9.6l6.3-.9Z"/>',
        'user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
        'plus'=>'<path d="M12 5v14M5 12h14"/>',
        'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
        'close'=>'<path d="m6 6 12 12M6 18 18 6"/>',
        'bag'=>'<path d="M5 7h14l2 14H3L5 7Z"/><path d="M8 8V6a4 4 0 0 1 8 0v2"/>',
        'bell'=>'<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
        'leaf'=>'<path d="M20 3C8 1 1 9 6 16S23 17 20 3Z"/><path d="M3 22 16 8"/>',
        'chevron'=>'<path d="m9 5 7 7-7 7"/>',
        'check'=>'<path d="m5 12 4 4L19 6"/>',
        'print'=>'<path d="M7 8V3h10v5M7 17H4V9h16v8h-3M7 14h10v7H7Z"/>',
        'edit'=>'<path d="m16 3 5 5L8 21H3v-5L16 3ZM13 6l5 5"/>',
        'grid'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'logout'=>'<path d="M9 3H4v18h5M10 12h11m-4-4 4 4-4 4"/>',
        'pin'=>'<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'users'=>'<path d="M2 21v-2a7 7 0 0 1 14 0v2m1-10a4 4 0 0 0 0-8m1 12a6 6 0 0 1 4 6"/><circle cx="9" cy="7" r="4"/>',
        'chart'=>'<path d="M4 3v18h17M8 16v-5m5 5V6m5 10v-8"/>',
        'shield'=>'<path d="m12 2 9 4v6c0 5-9 10-9 10S3 17 3 12V6l9-4Z"/><path d="m8 12 3 3 5-6"/>',
        'settings'=>'<path d="m9 3-.5 2-2 1-2-.5-2 3 1.5 1.5v3L2.5 15l2 3 2-.5 2 1L9 21h4l.5-2.5 2-1 2 .5 2-3-1.5-2v-3L19.5 9l-2-3-2 .5-2-1L13 3Z"/><circle cx="11" cy="12" r="3"/>',
        'play'=>'<path d="m8 4 12 8-12 8V4Z"/>',
        'pot'=>'<path d="M4 9h16v7a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5V9Zm-3 3h3m16 0h3M3 6h18M9 3h6"/>',
    ];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? $paths['book']) . '</svg>';
}
