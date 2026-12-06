<?php
declare(strict_types=1);
use App\Core\Database as DB;
$role=DB::one("SHOW COLUMNS FROM users WHERE Field='role'");
if ($role['Type']!== 'varchar(20)') DB::query("ALTER TABLE users MODIFY role VARCHAR(20) NOT NULL DEFAULT 'customer'");
foreach (['users'=>['is_active'=>'TINYINT(1) NOT NULL DEFAULT 1'], 'products'=>['moderation_status'=>"VARCHAR(30) NOT NULL DEFAULT 'Approved'",'rejection_reason'=>"VARCHAR(500) NOT NULL DEFAULT ''"], 'order_items'=>['fulfillment_status'=>"VARCHAR(30) NOT NULL DEFAULT 'Pending'"]] as $table=>$fields) {
    $existing=array_column(DB::all("SHOW COLUMNS FROM `$table`"),'Field');
    foreach ($fields as $column=>$definition) if (!in_array($column,$existing,true)) DB::query("ALTER TABLE `$table` ADD `$column` $definition");
}
DB::query("CREATE TABLE IF NOT EXISTS stores (
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL UNIQUE, name VARCHAR(120) NOT NULL,
 slug VARCHAR(150) NOT NULL UNIQUE, description TEXT NOT NULL, city VARCHAR(100) NOT NULL DEFAULT '',
 phone VARCHAR(30) NOT NULL DEFAULT '', logo VARCHAR(255) NOT NULL DEFAULT '', banner VARCHAR(255) NOT NULL DEFAULT '',
 is_open TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
if (!DB::one("SELECT version FROM app_migrations WHERE version='20261206_marketplace'")) {
    DB::query("UPDATE users SET role=CASE WHEN EXISTS(SELECT 1 FROM products p WHERE p.owner_user_id=users.id) OR EXISTS(SELECT 1 FROM resep r WHERE r.creator_user_id=users.id) THEN 'seller' ELSE 'customer' END WHERE role='user'");
    DB::query("UPDATE order_items i JOIN orders o ON o.id=i.order_id SET i.fulfillment_status=CASE WHEN o.order_status='Cancelled' THEN 'Cancelled' WHEN o.payment_status='Paid' THEN o.order_status ELSE 'Pending' END");
    DB::query("INSERT INTO app_migrations(version) VALUES('20261206_marketplace')");
}
// Profil toko dibuat juga untuk seller lama pada migrasi normal.
DB::query("INSERT IGNORE INTO stores(user_id,name,slug,description) SELECT id,CONCAT('Dapur ',username),CONCAT('toko-',id),'Resep dan racikan bumbu dari dapur kami.' FROM users WHERE role='seller'");
if (!DB::one("SELECT version FROM app_migrations WHERE version='20261206_legacy_products'")) {
    DB::transaction(function() {
        foreach(DB::all("SELECT * FROM product_submissions WHERE status='Pending' AND approved_product_id IS NULL") as $p) {
            DB::query("INSERT INTO products(owner_user_id,name,description,category,price,stock,image,is_active,moderation_status) VALUES(?,?,?,?,?,?,?,0,'Pending')",[$p['submitted_by'],$p['name'],$p['description'],$p['category'],$p['price'],$p['stock'],$p['image']]);
            $id=(int)DB::connection()->lastInsertId();
            if (DB::one('SELECT id FROM resep WHERE id=?',[$p['recipe_id']])) DB::query('INSERT INTO recipe_products(recipe_id,product_id) VALUES(?,?)',[$p['recipe_id'],$id]);
            if ($p['stock']) DB::query("INSERT INTO stock_movements(product_id,movement_type,quantity,notes,created_by) VALUES(?,'initial',?,'Migrasi pengajuan produk',?)",[$id,$p['stock'],$p['submitted_by']]);
        }
        DB::query("UPDATE orders SET paid_at=created_at WHERE payment_status='Paid' AND paid_at IS NULL");
        DB::query("INSERT INTO app_migrations(version) VALUES('20261206_legacy_products')");
    });
}
