<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Database as DB;
$email = $argv[1] ?? '';
$user = DB::one('SELECT id FROM users WHERE email=?', [$email]);
if (!$user) exit("Pemakaian: php bin/reset-password.php email@domain.com\nAkun tidak ditemukan.\n");
$token = bin2hex(random_bytes(32));
DB::query('DELETE FROM password_resets WHERE user_id=?', [$user['id']]);
DB::query('INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(), INTERVAL 30 MINUTE))', [$user['id'],hash('sha256',$token)]);
echo "Tautan sekali pakai (berlaku 30 menit). Buka pada alamat aplikasi:\nindex.php?r=reset-password&token=$token\n";
