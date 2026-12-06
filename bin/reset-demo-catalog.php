<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\Database as DB;
use App\Models\Recipe;

if (DB::one("SELECT version FROM app_migrations WHERE version='20261206_marketplace'")) exit("Seed ulang versi anggota lama dinonaktifkan setelah migrasi empat peran. Gunakan bin/install.php dan bin/upgrade-marketplace.php; data transaksi tetap dipertahankan.\n");

$options=getopt('',['apply','backup:']);
$data=require ROOT.'/database/catalog-data.php';
$name=config('db')['name'];
if ($name!=='resep_db' && !str_starts_with($name,'resep_nusantara_qa_')) exit("Database di luar cakupan katalog ini.\n");
if (DB::value('SELECT DATABASE()')!==$name) exit("Koneksi database tidak sesuai konfigurasi.\n");
$admin=DB::one("SELECT * FROM users WHERE role='admin' ORDER BY id LIMIT 1");
if (!$admin) exit("Admin yang akan dipertahankan tidak ditemukan.\n");
if (count($data['members'])!==10 || count($data['recipes'])!==10 || count($data['products'])!==60) exit("Jumlah fixture tidak sesuai.\n");
foreach ($data['recipes'] as $recipe) {
    $photo=$recipe[8];
    if (!preg_match('/^atlas-[1-6]$/D',$photo) && !is_file(ROOT.'/static/images/recipes/'.$photo) && !is_file(ROOT.'/static/uploads/'.$photo)) throw new RuntimeException('Gambar resep tidak tersedia: '.$photo);
}

function catalogVariants(array $product): array {
    $weights=match($product[1]) {'Sambal'=>[150,300],'Bumbu dasar'=>[150,300],'Rempah'=>[50,100],'Pelengkap dapur'=>[100,250],default=>[100,250]};
    $out=[];
    foreach ($weights as $i=>$weight) {
        $price=$i===0?$product[2]:(int)(round(($product[2]*($weight/$weights[0])*.9)/500)*500);
        $slug=strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/','-',$product[0]),'-'));
        $out[]=['name'=>$product[0].' '.$weight.' g','description'=>$product[4].' Kemasan '.$weight.' g.','category'=>$product[1],'price'=>$price,'weight'=>$weight,'image'=>'catalog-'.$slug.'-'.$weight.'.svg','label'=>$product[0],'recipes'=>$product[3]];
    }
    return $out;
}
function catalogImage(array $p,string $brand): void {
    $jar=in_array($p['category'],['Sambal','Bumbu dasar'],true);
    $color=match($p['category']) {'Sambal'=>'#9a492f','Bumbu dasar'=>'#9a6b36','Rempah'=>'#a58254','Pelengkap dapur'=>'#63704c',default=>'#234e3d'};
    $background=match($p['category']) {'Sambal'=>'#f5eeea','Bumbu dasar'=>'#f4f0e8','Rempah'=>'#f5f2eb',default=>'#eef2ec'};
    $lines=explode("\n",wordwrap($p['label'],18,"\n",false));
    $label='';$start=285-(count($lines)-1)*16;
    foreach ($lines as $i=>$line) $label.='<text x="400" y="'.($start+$i*33).'" text-anchor="middle" font-family="Arial,sans-serif" font-size="25" font-weight="600" fill="#25392f">'.e($line).'</text>';
    $shape=$jar?'<rect x="262" y="135" width="276" height="370" rx="24" fill="'.$color.'"/><rect x="252" y="107" width="296" height="53" rx="9" fill="#233f34"/>':'<path d="M272 80h256l22 425H250Z" fill="'.$color.'"/><path d="M272 80h256v29H272Z" fill="#25392f"/><path d="M273 122h254" stroke="#ffffff38" stroke-width="3"/>';
    $svg='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 600" role="img" aria-label="'.e($p['name']).'"><rect width="800" height="600" fill="'.$background.'"/><ellipse cx="400" cy="518" rx="163" ry="17" fill="#25392f12"/>'.$shape.'<rect x="278" y="192" width="244" height="214" rx="3" fill="#fffdf7"/><text x="400" y="228" text-anchor="middle" fill="#526657" font-family="Arial,sans-serif" font-size="15" letter-spacing="1">'.e(mb_strtoupper($brand)).'</text><path d="M312 246h176" stroke="#d9dfd4"/>'.$label.'<text x="400" y="382" text-anchor="middle" font-family="Arial,sans-serif" font-size="14" fill="#667260">'.e($p['category']).'</text><text x="400" y="466" text-anchor="middle" fill="#fffdf7" font-family="Arial,sans-serif" font-size="21">'.$p['weight'].' g</text></svg>';
    if (file_put_contents(ROOT.'/static/images/recipes/'.$p['image'],$svg)===false) throw new RuntimeException('Gagal menyimpan ilustrasi produk.');
}

$variants=[];
foreach ($data['products'] as $product) foreach (catalogVariants($product) as $variant) {
    catalogImage($variant,'Dapur Nusantara');$variants[]=$variant;
}
echo "Target: $name\nRencana: 1 admin tetap, 10 pengguna, 10 resep, 120 produk.\n";
if (!isset($options['apply'])) exit("Pratinjau selesai; tidak ada data database yang diubah.\n");
$backup=realpath((string)($options['backup']??''));
if (!$backup || !is_file($backup) || filesize($backup)<1000) exit("Backup SQL lengkap diperlukan melalui --backup.\n");
$backupText=file_get_contents($backup);
if (!str_contains($backupText,'CREATE TABLE `users`') || !str_contains($backupText,'INSERT INTO `users`')) exit("Backup tidak memuat struktur dan data akun.\n");
$tables=array_column(DB::all('SHOW FULL TABLES WHERE Table_type=\'BASE TABLE\''),'Tables_in_'.$name);
$clear=['cart_items','order_payments','order_items','orders','donations','cash_expenses','stock_movements','recipe_products','product_submissions','products','recipe_ratings','favorit','komentar_suka','notifications','komentar','points_transactions','password_resets','login_attempts','user_feedback','resep','recipe_categories','store_settings'];
$unknown=array_diff($tables,[...$clear,'users','app_migrations']);
if ($unknown) throw new RuntimeException('Tabel belum dipetakan: '.implode(', ',$unknown));
$dir=ROOT.'/storage/seeding/'.$name.'-'.date('Ymd-His');
if (!is_dir($dir) && !mkdir($dir,0775,true)) throw new RuntimeException('Folder hasil tidak dapat dibuat.');
$credentials=[];$members=[];
foreach ($data['members'] as [$key,$display,$bio]) {
    $password='RnSeed!'.bin2hex(random_bytes(6));
    $members[$key]=['username'=>'dapur.'.$key,'email'=>$key.'@contoh.example.test','password'=>password_hash($password,PASSWORD_DEFAULT),'bio'=>$bio];
    $credentials[]=['username'=>'dapur.'.$key,'email'=>$key.'@contoh.example.test','password'=>$password,'role'=>'user'];
}
file_put_contents($dir.'/akun-pengguna.json',json_encode(['database'=>$name,'admin'=>['username'=>$admin['username'],'email'=>$admin['email'],'password'=>'Tetap menggunakan kata sandi sebelumnya'],'users'=>$credentials],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
$columns=[];
foreach ($tables as $table) $columns[$table]=array_column(DB::all("SHOW COLUMNS FROM `$table`"),'Field');
$insert=static function(string $table,array $row) use($columns): int {
    $row=array_intersect_key($row,array_flip($columns[$table]));
    $sql='INSERT INTO `'.$table.'` (`'.implode('`,`',array_keys($row)).'`) VALUES('.implode(',',array_fill(0,count($row),'?')).')';
    DB::query($sql,array_values($row));return (int)DB::connection()->lastInsertId();
};
$lock='catalog_reset_'.$name;
if ((int)DB::value('SELECT GET_LOCK(?,5)',[$lock])!==1) throw new RuntimeException('Pengisian katalog lain sedang berjalan.');
try {
    $result=DB::transaction(function() use($clear,$tables,$admin,$members,$data,$variants,$insert): array {
        DB::one('SELECT id FROM users WHERE id=? FOR UPDATE',[$admin['id']]);
        foreach ($clear as $table) if (in_array($table,$tables,true)) DB::query("DELETE FROM `$table`");
        DB::query('DELETE FROM users WHERE id<>?',[$admin['id']]);
        DB::query('UPDATE users SET auth_version=auth_version+1 WHERE id=?',[$admin['id']]);
        $memberIds=[];
        foreach ($members as $key=>$member) $memberIds[$key]=$insert('users',$member+['role'=>'user','is_premium'=>0,'auth_version'=>random_int(1000000,2000000000)]);
        foreach (Recipe::CATEGORIES as $category) if (in_array('recipe_categories',$tables,true)) $insert('recipe_categories',['name'=>$category]);
        $insert('store_settings',['setting_key'=>'recipe_approval_points','setting_value'=>'20']);
        $recipes=[];$owners=[];
        foreach ($data['recipes'] as $r) {
            [$key,$owner,$title,$category,$region,$minutes,$servings,$difficulty,$photo,$description,$ingredients,$steps]=$r;
            $id=$insert('resep',['creator_user_id'=>$memberIds[$owner],'nama_resep'=>$title,'kategori'=>$category,'asal_daerah'=>$region,'waktu_memasak'=>$minutes,'porsi'=>$servings,'tingkat_kesulitan'=>$difficulty,'foto'=>$photo,'deskripsi'=>$description,'bahan'=>$ingredients,'langkah'=>$steps,'moderation_status'=>'Approved','reviewed_at'=>date('Y-m-d H:i:s'),'is_premium'=>0]);
            $recipes[$key]=$id;$owners[$key]=$memberIds[$owner];
            $insert('points_transactions',['user_id'=>$memberIds[$owner],'points_delta'=>20,'source_type'=>'recipe_approval','source_id'=>$id,'description'=>'Resep terbit: '.$title,'reference_type'=>'recipe','reference_id'=>$id]);
            $insert('notifications',['user_id'=>$memberIds[$owner],'title'=>'Resep Anda terbit','message'=>$title.' telah disetujui.','recipe_id'=>$id,'is_read'=>1]);
        }
        $approvedSubmissions=0;
        foreach (array_reverse($variants) as $i=>$p) {
            $owner=$p['recipes']?($owners[$p['recipes'][0]]??(int)$admin['id']):(int)$admin['id'];
            $stock=24+(($i*17)%137);
            $id=$insert('products',['owner_user_id'=>$owner,'seller_user_id'=>$owner,'name'=>$p['name'],'description'=>$p['description'],'category'=>$p['category'],'price'=>$p['price'],'stock'=>$stock,'image'=>$p['image'],'is_active'=>1,'approval_status'=>'Approved']);
            $insert('stock_movements',['product_id'=>$id,'movement_type'=>'initial','quantity'=>$stock,'notes'=>'Stok awal katalog','created_by'=>$admin['id']]);
            foreach ($p['recipes'] as $key) {
                if (!isset($recipes[$key])) throw new RuntimeException('Referensi resep tidak ditemukan: '.$key);
                $insert('recipe_products',['recipe_id'=>$recipes[$key],'product_id'=>$id]);
            }
            if ($owner!==(int)$admin['id'] && $p['recipes'] && $approvedSubmissions<10) {
                $insert('product_submissions',['submitted_by'=>$owner,'recipe_id'=>$recipes[$p['recipes'][0]],'name'=>$p['name'],'description'=>$p['description'],'category'=>$p['category'],'price'=>$p['price'],'stock'=>$stock,'image'=>$p['image'],'status'=>'Approved','approved_product_id'=>$id,'reviewed_at'=>date('Y-m-d H:i:s')]);
                $approvedSubmissions++;
            }
        }
        $counts=[];
        foreach ($tables as $table) $counts[$table]=(int)DB::value("SELECT COUNT(*) FROM `$table`");
        if ((int)DB::value("SELECT COUNT(*) FROM users WHERE role='admin'")!==1 || $counts['users']!==11 || $counts['products']!==120 || $counts['resep']!==10 || $counts['stock_movements']!==120) throw new RuntimeException('Jumlah hasil tidak sesuai; transaksi dibatalkan.');
        if (DB::value('SELECT password FROM users WHERE id=?',[$admin['id']])!==$admin['password']) throw new RuntimeException('Kredensial admin berubah.');
        if ((int)DB::value('SELECT COUNT(*) FROM products p LEFT JOIN users u ON u.id=p.owner_user_id WHERE u.id IS NULL')>0) throw new RuntimeException('Pemilik produk tidak valid.');
        return $counts;
    });
    $report=['database'=>$name,'completed_at'=>date(DATE_ATOM),'backup'=>$backup,'backup_sha256'=>hash_file('sha256',$backup),'admin_preserved'=>['id'=>(int)$admin['id'],'username'=>$admin['username'],'password_unchanged'=>true],'counts'=>$result,'credentials_file'=>$dir.'/akun-pengguna.json'];
    file_put_contents($dir.'/hasil-pengisian.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
    echo "Selesai: ".json_encode($result,JSON_UNESCAPED_UNICODE)."\nHasil dan akses akun: $dir\n";
} finally { DB::query('SELECT RELEASE_LOCK(?)',[$lock]); }
