<?php
declare(strict_types=1);
// Additive: tabel/data lama dipertahankan. Hanya dijalankan melalui CLI.
use App\Core\Database as DB;

$columns = [
 'users'=>['bio'=>"VARCHAR(500) NOT NULL DEFAULT ''",'auth_version'=>'INT NOT NULL DEFAULT 1'],
 'resep'=>[
  'creator_user_id'=>'INT NULL','deskripsi'=>'TEXT NULL','asal_daerah'=>"VARCHAR(100) NOT NULL DEFAULT 'Nusantara'",
  'waktu_memasak'=>'INT NOT NULL DEFAULT 30','porsi'=>'INT NOT NULL DEFAULT 2',
  'tingkat_kesulitan'=>"VARCHAR(30) NOT NULL DEFAULT 'Mudah'",'moderation_status'=>"VARCHAR(30) NOT NULL DEFAULT 'Approved'",
  'rejection_reason'=>"VARCHAR(500) NOT NULL DEFAULT ''",'reviewed_at'=>'DATETIME NULL',
  'updated_at'=>'TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
 ],
 'komentar'=>['parent_id'=>'INT NULL'],
 'notifications'=>['recipe_id'=>'INT NULL','comment_id'=>'INT NULL'],
 'donations'=>['payment_method'=>"VARCHAR(40) NOT NULL DEFAULT 'QRIS (Simulasi)'",'paid_at'=>'DATETIME NULL','request_key'=>'CHAR(64) NULL'],
 'products'=>['owner_user_id'=>'INT NULL'],
 'orders'=>['recipient_name'=>"VARCHAR(100) NOT NULL DEFAULT ''",'phone'=>"VARCHAR(30) NOT NULL DEFAULT ''",'shipping_address'=>'TEXT NULL','subtotal'=>'BIGINT UNSIGNED NOT NULL DEFAULT 0','shipping_fee'=>'BIGINT UNSIGNED NOT NULL DEFAULT 0','idempotency_key'=>"CHAR(64) NOT NULL DEFAULT ''",'request_key'=>'CHAR(64) NULL'],
 'order_items'=>['seller_user_id'=>'INT NULL','product_name'=>"VARCHAR(180) NOT NULL DEFAULT ''",'unit_price'=>'BIGINT UNSIGNED NOT NULL DEFAULT 0','line_total'=>'BIGINT UNSIGNED NOT NULL DEFAULT 0'],
 'points_transactions'=>['description'=>"VARCHAR(255) NOT NULL DEFAULT ''",'source_type'=>"VARCHAR(40) NOT NULL DEFAULT 'recipe_approval'",'source_id'=>'BIGINT NOT NULL DEFAULT 0','points_delta'=>'INT NOT NULL DEFAULT 0'],
];
foreach ($columns as $table => $fields) {
    $existing = array_column(DB::all("SHOW COLUMNS FROM `$table`"), 'Field');
    foreach ($fields as $column => $definition) {
        if (!in_array($column, $existing, true)) DB::query("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
    }
}
// Sandi plaintext lama diamankan saat migrasi; tidak ada jalur login plaintext.
foreach (DB::all('SELECT id,password FROM users') as $user) {
    if (password_get_info($user['password'])['algo'] === null) {
        DB::query('UPDATE users SET password=? WHERE id=?', [password_hash($user['password'], PASSWORD_DEFAULT),$user['id']]);
    }
}
if (!DB::one("SELECT version FROM app_migrations WHERE version='20261130_legacy_compatibility'")) {
    $timeColumn=DB::one("SHOW COLUMNS FROM resep WHERE Field='waktu_memasak'");
    if (str_contains(strtolower($timeColumn['Type']), 'varchar')) {
        if (!DB::one("SHOW COLUMNS FROM resep WHERE Field='legacy_waktu_memasak'")) DB::query('ALTER TABLE resep ADD COLUMN legacy_waktu_memasak VARCHAR(50) NULL');
        foreach (DB::all('SELECT id,waktu_memasak FROM resep') as $row) {
            $raw=$row['waktu_memasak']; $minutes=30;
            if (preg_match('/(\d+)/',$raw,$match)) $minutes=(int)$match[1]*(str_contains(strtolower($raw),'jam')?60:1);
            $minutes=max(1,min(1440,$minutes));
            DB::query('UPDATE resep SET legacy_waktu_memasak=?,waktu_memasak=? WHERE id=?',[$raw,$minutes,$row['id']]);
        }
        DB::query('ALTER TABLE resep MODIFY waktu_memasak INT NOT NULL DEFAULT 30');
    }
    foreach (['donations','orders'] as $table) {
        $indexes=DB::all("SHOW INDEX FROM `$table` WHERE Key_name='mvc_request_key'");
        if (!$indexes) DB::query("ALTER TABLE `$table` ADD UNIQUE KEY mvc_request_key(request_key)");
    }
    DB::query("INSERT INTO app_migrations(version) VALUES('20261130_legacy_compatibility')");
}
DB::query("INSERT IGNORE INTO app_migrations(version) VALUES('20261130_mvc')");
require ROOT.'/database/marketplace.php';
if (!DB::one("SELECT version FROM app_migrations WHERE version='20261130_content_review'")) {
    // Konten lama yang belum memiliki bahan/langkah layak dikembalikan ke review, bukan dihapus.
    foreach (DB::all("SELECT id,creator_user_id,nama_resep FROM resep WHERE moderation_status='Approved' AND (CHAR_LENGTH(bahan)<10 OR CHAR_LENGTH(langkah)<10)") as $recipe) {
        DB::query("UPDATE resep SET moderation_status='Pending',rejection_reason='Lengkapi bahan dan langkah memasak sebelum diterbitkan kembali.' WHERE id=?",[$recipe['id']]);
        if ($recipe['creator_user_id']) notify((int)$recipe['creator_user_id'],'Resep perlu dilengkapi',$recipe['nama_resep'].' memerlukan bahan dan langkah yang lebih lengkap.',(int)$recipe['id']);
    }
    DB::query("INSERT INTO app_migrations(version) VALUES('20261130_content_review')");
}
