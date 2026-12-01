<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\Database as DB;
$checks=0;
function catalogCheck(bool $condition,string $label): void {
    global $checks;
    if (!$condition) throw new RuntimeException('FAIL: '.$label);
    $checks++;echo "PASS: $label\n";
}
try {
    $db=config('db')['name'];
    catalogCheck((int)DB::value("SELECT COUNT(*) FROM users WHERE role='admin'")===1,'Tepat satu admin');
    catalogCheck((int)DB::value("SELECT COUNT(*) FROM users WHERE role='user'")===10,'Sepuluh pengguna');
    catalogCheck((int)DB::value('SELECT COUNT(*) FROM products')===120,'Seratus dua puluh produk');
    catalogCheck((int)DB::value("SELECT COUNT(*) FROM resep WHERE moderation_status='Approved'")===10,'Sepuluh resep terbit');
    foreach (['orders','order_items','order_payments','cart_items','donations','cash_expenses','komentar','komentar_suka','favorit','recipe_ratings','user_feedback','password_resets','login_attempts'] as $table) {
        if (DB::value('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=? AND TABLE_NAME=?',[$db,$table])) catalogCheck((int)DB::value("SELECT COUNT(*) FROM `$table`")===0,'Data lama kosong pada '.$table);
    }
    $relations=DB::all('SELECT TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=? AND REFERENCED_TABLE_NAME IS NOT NULL',[$db]);
    foreach ($relations as $fk) {
        $sql="SELECT COUNT(*) FROM `{$fk['TABLE_NAME']}` c LEFT JOIN `{$fk['REFERENCED_TABLE_NAME']}` p ON p.`{$fk['REFERENCED_COLUMN_NAME']}`=c.`{$fk['COLUMN_NAME']}` WHERE c.`{$fk['COLUMN_NAME']}` IS NOT NULL AND p.`{$fk['REFERENCED_COLUMN_NAME']}` IS NULL";
        catalogCheck((int)DB::value($sql)===0,'Relasi '.$fk['TABLE_NAME'].'.'.$fk['COLUMN_NAME']);
    }
    catalogCheck((int)DB::value('SELECT COUNT(*) FROM products p LEFT JOIN users u ON u.id=p.owner_user_id WHERE u.id IS NULL')===0,'Semua produk memiliki pemilik');
    catalogCheck((int)DB::value('SELECT COUNT(DISTINCT name) FROM products')===120,'Nama dan ukuran produk unik');
    catalogCheck((int)DB::value('SELECT COUNT(*) FROM products WHERE stock<1 OR price<1000 OR is_active<>1 OR CHAR_LENGTH(description)<20')===0,'Harga stok deskripsi dan status produk valid');
    catalogCheck((int)DB::value("SELECT COUNT(*) FROM products p LEFT JOIN (SELECT product_id,SUM(quantity) qty,COUNT(*) movements FROM stock_movements WHERE movement_type='initial' GROUP BY product_id) s ON s.product_id=p.id WHERE s.qty IS NULL OR p.stock<>s.qty OR s.movements<>1")===0,'Stok sesuai satu mutasi awal per produk');
    catalogCheck((int)DB::value('SELECT COUNT(*) FROM product_submissions s JOIN resep r ON r.id=s.recipe_id JOIN products p ON p.id=s.approved_product_id WHERE s.submitted_by<>r.creator_user_id OR s.submitted_by<>p.owner_user_id')===0,'Pemilik pengajuan resep dan produk konsisten');
    catalogCheck((int)DB::value('SELECT COUNT(*) FROM points_transactions p LEFT JOIN resep r ON r.id=p.source_id WHERE r.id IS NULL OR r.creator_user_id<>p.user_id OR p.points_delta<>20')===0,'Poin sesuai resep yang disetujui');
    foreach (DB::all('SELECT image FROM products') as $p) catalogCheck(is_file(ROOT.'/static/images/recipes/'.$p['image']) && simplexml_load_file(ROOT.'/static/images/recipes/'.$p['image'])!==false,'Aset '.$p['image']);
    foreach (DB::all('SELECT password FROM users') as $u) catalogCheck(password_get_info($u['password'])['algo']!==null,'Kata sandi di-hash');
    if (!empty($argv[1])) {
        $base=rtrim($argv[1],'/');
        $fetch=static function(string $query) use($base): array {
            $curl=curl_init($base.'/index.php?'.$query);
            curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>20]);
            $body=curl_exec($curl);$status=curl_getinfo($curl,CURLINFO_HTTP_CODE);unset($curl);
            if (!is_string($body)) throw new RuntimeException('Permintaan HTTP gagal.');
            return [$status,$body];
        };
        $all=[];
        for ($page=1;$page<=5;$page++) {
            [$status,$body]=$fetch('r=shop&page='.$page);
            preg_match_all('/name="product_id" value="(\d+)"/',$body,$m);
            catalogCheck($status===200 && count($m[1])===24,'Halaman produk '.$page.' memuat 24 item');
            $all=[...$all,...$m[1]];
        }
        catalogCheck(count(array_unique($all))===120,'Seluruh produk tercakup tanpa duplikasi halaman');
        foreach (['Rendang'=>2,'Rempah'=>20,'%'=>0,'tidak-ada-produk-ini'=>0] as $q=>$expected) {
            [$status,$body]=$fetch('r=shop&q='.rawurlencode($q));
            preg_match_all('/name="product_id" value="(\d+)"/',$body,$m);
            catalogCheck($status===200 && count($m[1])===$expected,'Pencarian '.str_replace('%','persen',$q));
        }
        [$status,$body]=$fetch('r=shop&page=99999');
        catalogCheck($status===200 && str_contains($body,'Menampilkan 97–120'),'Halaman berlebih dibatasi ke halaman terakhir');
        [$status]=$fetch('r=home');catalogCheck($status===200,'Beranda dapat dimuat');
        foreach (DB::all('SELECT id FROM resep') as $r) {
            [$status]=$fetch('r=recipe&id='.$r['id']);catalogCheck($status===200,'Detail resep '.$r['id']);
        }
    }
    echo "$checks pemeriksaan katalog lolos.\n";
} catch (Throwable $error) { fwrite(STDERR,$error->getMessage()."\n");exit(1); }
