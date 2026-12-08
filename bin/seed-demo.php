<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__).'/app/bootstrap.php';

use App\Core\Database as DB;
use App\Models\Recipe;

function demoInsert(string $table, array $fields): int
{
    // Tabel dan kolom ditentukan oleh kode seed.
    $columns = implode(',', array_keys($fields));
    $values = implode(',', array_fill(0, count($fields), '?'));
    DB::query("INSERT INTO $table ($columns) VALUES ($values)", array_values($fields));
    return (int) DB::connection()->lastInsertId();
}

function demoAt(int $daysAgo): string
{
    return (new DateTimeImmutable())->modify("-$daysAgo days")->format('Y-m-d H:i:s');
}

function demoAccount(string $key, string $role, string $bio, string $hash): int
{
    return demoInsert('users', [
        'username'=>'demo.'.$key,'email'=>$key.'@resep-nusantara.example.test',
        'role'=>$role,'bio'=>$bio,'password'=>$hash,'created_at'=>demoAt(130),
    ]);
}

try {
    $name = (string) DB::value('SELECT DATABASE()');
    $lock = 'resep_nusantara:'.substr(hash('sha256', $name), 0, 40);
    $version = '20261207_demo_marketplace';
    if ((int) DB::value('SELECT GET_LOCK(?,30)', [$lock]) !== 1) {
        throw new RuntimeException('Database sedang diperbarui. Coba lagi.');
    }

    try {
        if (DB::one('SELECT version FROM app_migrations WHERE version=?', [$version])) {
            echo "Data demo sudah terpasang di $name.\n";
            return;
        }
        if (!DB::one("SELECT version FROM app_migrations WHERE version='20261206_marketplace'")) {
            throw new RuntimeException('Jalankan php bin/update-db.php terlebih dahulu.');
        }

        $catalog = require ROOT.'/database/catalog-data.php';
        $data = require ROOT.'/database/demo-marketplace.php';
        $recipes = [...$catalog['recipes'], ...require ROOT.'/database/demo-recipes.php'];
        foreach ($recipes as $recipe) {
            if (!Recipe::youtubeId($data['videos'][$recipe[0]] ?? '')) {
                throw new RuntimeException('Video tidak valid: '.$recipe[0]);
            }
            $photo = $data['recipe_photos'][$recipe[0]] ?? $recipe[8];
            if (!preg_match('/^atlas-[1-6]$/D', $photo) && !is_file(ROOT.'/static/images/recipes/'.$photo)) {
                throw new RuntimeException('Foto resep tidak ditemukan: '.$photo);
            }
        }
        foreach ($data['products'] as $product) {
            if (!is_file(ROOT.'/static/images/recipes/'.$product[5])) {
                throw new RuntimeException('Foto produk tidak ditemukan: '.$product[5]);
            }
        }

        $password = 'Rn!'.bin2hex(random_bytes(9));
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $orderCount = 72;
        DB::transaction(function () use ($data, $recipes, $version, $hash, $orderCount): void {
            $admin = (int) DB::value("SELECT id FROM users WHERE role='admin' AND is_active=1 ORDER BY id LIMIT 1");
            if (!$admin) throw new RuntimeException('Diperlukan satu admin aktif untuk mencatat biaya demo.');

            $sellers = [];
            foreach ($data['stores'] as $key => [$store,$city,$description]) {
                $sellers[$key] = $seller = demoAccount($key,'seller',$description,$hash);
                demoInsert('stores', [
                    'user_id'=>$seller,'slug'=>'demo-'.$key,'name'=>$store,'city'=>$city,
                    'description'=>$description.' Toko contoh untuk simulasi Resep Nusantara.',
                    'created_at'=>demoAt(125),
                ]);
            }
            $buyers = [];
            foreach ($data['buyers'] as $key => [$person,$city]) {
                $id = demoAccount($key,'customer','Penggemar masakan rumahan dari '.$city.'. Akun demo.',$hash);
                $buyers[] = ['id'=>$id,'name'=>$person,'city'=>$city];
            }

            $recipeIds = [];
            $approved = [];
            foreach ($recipes as $i => [$key,$owner,$title,$category,$region,$time,$servings,$difficulty,$photo,$desc,$ingredients,$steps]) {
                $seller = $sellers[$owner];
                $status = match ($key) {'betutu'=>'Pending','rica'=>'Rejected',default=>'Approved'};
                $days = $status === 'Approved' ? 105-5*$i : 3;
                $recipeIds[$key] = $id = demoInsert('resep', [
                    'creator_user_id'=>$seller,'nama_resep'=>$title.' · Dapur Demo','kategori'=>$category,
                    'asal_daerah'=>$region,'waktu_memasak'=>$time,'porsi'=>$servings,'tingkat_kesulitan'=>$difficulty,
                    'foto'=>$data['recipe_photos'][$key] ?? $photo,'deskripsi'=>$desc,'bahan'=>$ingredients,
                    'langkah'=>$steps,'video_url'=>$data['videos'][$key],'moderation_status'=>$status,
                    'created_at'=>demoAt($days),'reviewed_at'=>$status==='Pending' ? null : demoAt($days-1),
                    'rejection_reason'=>$status==='Rejected' ? 'Jelaskan tingkat pedas dan tambahkan petunjuk penyajian.' : '',
                ]);
                if ($status === 'Approved') {
                    $approved[] = [$id,$seller,$days];
                    demoInsert('points_transactions', [
                        'user_id'=>$seller,'points_delta'=>20,'description'=>'Resep terbit: '.$title,
                        'source_id'=>$id,'created_at'=>demoAt($days-1),
                    ]);
                }
                if ($status !== 'Pending') {
                    demoInsert('notifications', [
                        'user_id'=>$seller,'title'=>$status==='Approved'?'Resep Anda terbit':'Resep perlu diperbaiki',
                        'message'=>$title,'recipe_id'=>$id,'created_at'=>demoAt($days-1),'is_read'=>(int)($days>30),
                    ]);
                }
            }

            $saleProducts = [];
            foreach ($data['products'] as $i => [$owner,$title,$category,$price,$description,$image,$links]) {
                $seller = $sellers[$owner];
                $status = match ($i) {19=>'Pending',20=>'Rejected',default=>'Approved'};
                $stock = 65 + ($i * 13) % 59;
                $created = demoAt($status==='Approved'?124-intdiv($i,2):2);
                $id = demoInsert('products', [
                    'owner_user_id'=>$seller,'name'=>$title,'description'=>$description,'category'=>$category,
                    'price'=>$price,'stock'=>$stock,'image'=>$image,'is_active'=>(int)($status==='Approved'),
                    'moderation_status'=>$status,'rejection_reason'=>$status==='Rejected'?'Lengkapi informasi berat bersih.':'',
                    'created_at'=>$created,
                ]);
                demoInsert('stock_movements', [
                    'product_id'=>$id,'movement_type'=>'initial','quantity'=>$stock,'notes'=>'Stok awal katalog demo',
                    'created_by'=>$seller,'created_at'=>$created,
                ]);
                foreach ($links as $key) demoInsert('recipe_products',['recipe_id'=>$recipeIds[$key],'product_id'=>$id]);
                if ($status === 'Approved') $saleProducts[] = [$id,$seller,$title,$price];
            }

            foreach ($approved as $i => [$id,$seller,$days]) {
                for ($j=0;$j<4;$j++) {
                    $buyer = $buyers[($i+$j)%count($buyers)]['id'];
                    $at = demoAt(max(1,$days-5-$j*3));
                    demoInsert('recipe_ratings',['user_id'=>$buyer,'recipe_id'=>$id,'rating'=>3+($i+$j)%3,'updated_at'=>$at]);
                    demoInsert('favorit',['user_id'=>$buyer,'resep_id'=>$id]);
                    if ($j>1) continue;
                    $comment = demoInsert('komentar',['resep_id'=>$id,'user_id'=>$buyer,
                        'komentar'=>$data['comments'][$i%count($data['comments'])][$j],'created_at'=>$at]);
                    if ($j===0) {
                        demoInsert('komentar',['resep_id'=>$id,'user_id'=>$seller,'parent_id'=>$comment,
                            'komentar'=>'Terima kasih sudah mencoba! Senang resepnya membantu memasak di rumah.','created_at'=>$at]);
                    }
                }
            }

            for ($i=0;$i<$orderCount;$i++) {
                $buyer = $buyers[$i%count($buyers)];
                $state = $i<12 ? ['Pending','Paid','Processing','Shipped','Cancelled','Completed'][$i%6]
                    : ($i%11===0?'Cancelled':'Completed');
                $at = demoAt((int) floor($i*1.45));
                $paid = !in_array($state,['Pending','Cancelled'],true);
                $lines = [];
                $total = 0;
                for ($j=0,$length=2+$i%2;$j<$length;$j++) {
                    [$product,$seller,$title,$price] = $saleProducts[($i*3+$j*7)%count($saleProducts)];
                    $qty = 1+($i+$j)%3;
                    $lines[] = [$product,$seller,$title,$price,$qty];
                    $total += $price*$qty;
                }
                $code = 'RN-DEMO-'.str_pad((string)($i+1),4,'0',STR_PAD_LEFT);
                $key = hash('sha256',$version.'-'.$code);
                $id = demoInsert('orders', [
                    'order_code'=>$code,'user_id'=>$buyer['id'],'recipient_name'=>$buyer['name'],
                    'phone'=>'0800000'.str_pad((string)($i+1),5,'0',STR_PAD_LEFT),
                    'shipping_address'=>'Alamat simulasi, Blok '.chr(65+$i%6).' No. '.(10+$i%47).', '.$buyer['city'],
                    'subtotal'=>$total,'total'=>$total,'payment_status'=>$paid?'Paid':'Pending','order_status'=>$state,
                    'paid_at'=>$paid?$at:null,'created_at'=>$at,'idempotency_key'=>$key,'request_key'=>$key,
                ]);
                foreach ($lines as [$product,$seller,$title,$price,$qty]) {
                    demoInsert('order_items', [
                        'order_id'=>$id,'product_id'=>$product,'seller_user_id'=>$seller,'product_name'=>$title,
                        'unit_price'=>$price,'quantity'=>$qty,'line_total'=>$price*$qty,'fulfillment_status'=>$state,
                    ]);
                    $movement = ['product_id'=>$product,'quantity'=>$qty,'reference_type'=>'order',
                        'reference_id'=>$id,'created_by'=>$buyer['id'],'created_at'=>$at];
                    demoInsert('stock_movements',$movement+['movement_type'=>'sale','notes'=>'Reservasi '.$code]);
                    if ($state==='Cancelled') {
                        demoInsert('stock_movements',$movement+['movement_type'=>'cancel_return','notes'=>'Pembatalan '.$code]);
                    } else {
                        DB::query('UPDATE products SET stock=stock-? WHERE id=?',[$qty,$product]);
                    }
                    if ($paid && $i<12) {
                        demoInsert('notifications',['user_id'=>$seller,'title'=>'Pesanan demo',
                            'message'=>$code.' · '.$title,'created_at'=>$at]);
                    }
                }
            }

            for ($i=0;$i<18;$i++) {
                [$category,$description,$amount] = $data['expenses'][$i%count($data['expenses'])];
                $at = demoAt($i*6);
                demoInsert('cash_expenses',['expense_date'=>substr($at,0,10),'category'=>$category,
                    'description'=>$description,'amount'=>$amount+$i*1000,'notes'=>'Biaya simulasi.',
                    'created_by'=>$admin,'created_at'=>$at]);
            }
            demoInsert('app_migrations',['version'=>$version]);
        });

        echo "Data demo terpasang di $name.\n";
        echo "Akun penjual: demo.".implode(', demo.',array_keys($data['stores']))."\n";
        echo "Akun pelanggan: demo.".implode(', demo.',array_keys($data['buyers']))."\n";
        echo "Kata sandi akun demo baru (simpan sekarang): $password\n";
    } finally {
        DB::value('SELECT RELEASE_LOCK(?)',[$lock]);
    }
} catch (Throwable $error) {
    fwrite(STDERR,'Pengisian gagal: '.$error->getMessage().PHP_EOL);
    exit(1);
}
