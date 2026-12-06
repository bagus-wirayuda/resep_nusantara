<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Models\Shop;
use App\Services\Upload;

final class SellerController extends Controller
{
    private function store(array $user): array
    {
        DB::query('INSERT IGNORE INTO stores(user_id,name,slug,description) VALUES(?,?,?,?)',[$user['id'],'Dapur '.$user['username'],'toko-'.$user['id'],'Resep dan racikan bumbu dari dapur kami.']);
        return DB::one('SELECT * FROM stores WHERE user_id=?',[$user['id']]);
    }
    public function dashboard(): void
    {
        $user=$this->roles('seller');$store=$this->store($user);
        $stats=[
            'Produk'=>(int)DB::value('SELECT COUNT(*) FROM products WHERE owner_user_id=?',[$user['id']]),
            'Resep terbit'=>(int)DB::value("SELECT COUNT(*) FROM resep WHERE creator_user_id=? AND moderation_status='Approved'",[$user['id']]),
            'Pesanan aktif'=>(int)DB::value("SELECT COUNT(DISTINCT i.order_id) FROM order_items i JOIN orders o ON o.id=i.order_id WHERE i.seller_user_id=? AND o.payment_status='Paid' AND o.order_status<>'Cancelled' AND i.fulfillment_status<>'Completed'",[$user['id']]),
            'Penjualan simulasi'=>(int)DB::value("SELECT COALESCE(SUM(i.line_total),0) FROM order_items i JOIN orders o ON o.id=i.order_id WHERE i.seller_user_id=? AND o.payment_status='Paid' AND o.order_status<>'Cancelled'",[$user['id']]),
        ];
        $products=DB::all('SELECT * FROM products WHERE owner_user_id=? ORDER BY id DESC LIMIT 5',[$user['id']]);
        $this->view('seller/dashboard',compact('store','stats','products'),'Ruang seller');
    }
    public function settings(): void
    {
        $user=$this->roles('seller');$store=$this->store($user);$errors=[];
        if (is_post()) try {
            $name=input('name');$description=input('description');$city=input('city');$phone=input('phone');
            require_length($name,3,120,'Nama toko');require_length($description,10,2000,'Deskripsi toko');require_length($city,2,100,'Kota');
            if ($phone && !preg_match('/^[+0-9 ()-]{8,25}$/D',$phone)) throw new \InvalidArgumentException('Nomor telepon tidak valid.');
            $logo=Upload::image('logo')??$store['logo'];$banner=Upload::image('banner')??$store['banner'];
            DB::query('UPDATE stores SET name=?,description=?,city=?,phone=?,logo=?,banner=?,is_open=? WHERE user_id=?',[$name,$description,$city,$phone,$logo,$banner,input('is_open')==='1'?1:0,$user['id']]);
            flash('Profil toko disimpan.');redirect('seller/store');
        } catch (\InvalidArgumentException $e) {$errors[]=$e->getMessage();$store=$_POST+$store;}
        $this->view('seller/store',compact('store','errors'),'Profil toko');
    }
    public function products(): void
    {
        $user=$this->roles('seller');$this->store($user);$errors=[];
        $action = input('action');
        $restocking = null;
        $restockErrors = [];
        $restockId = number('restock', 0, $_GET);
        if ($restockId) {
            $restocking = DB::one('SELECT * FROM products WHERE id=? AND owner_user_id=?', [$restockId, $user['id']]);
            if (!$restocking) not_found();
        }
        $id=number('edit',0,$_GET);$editing=$id?DB::one('SELECT * FROM products WHERE id=? AND owner_user_id=?',[$id,$user['id']]):null;
        if ($id&&!$editing) not_found();
        if (is_post()) try {
            $id=number('id');$old=$id?DB::one('SELECT * FROM products WHERE id=? AND owner_user_id=?',[$id,$user['id']]):null;
            if ($id&&!$old) not_found();
            if ($action === 'restock') {
                if (!$old) not_found();
                $restocking = $old;
                $qty = filter_var(input('quantity'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>1000000]]);
                if ($qty === false) throw new \InvalidArgumentException('Masukkan jumlah tambahan berupa bilangan bulat antara 1 dan 1.000.000.');
                $stock = DB::transaction(function() use($id,$qty,$user) {
                    $p=DB::one('SELECT * FROM products WHERE id=? AND owner_user_id=? FOR UPDATE',[$id,$user['id']]);
                    if (!$p || $p['stock']+$qty>1000000) throw new \InvalidArgumentException('Batas stok maksimum 1.000.000.');
                    DB::query('UPDATE products SET stock=stock+? WHERE id=?',[$qty,$id]);
                    DB::query("INSERT INTO stock_movements(product_id,movement_type,quantity,notes,created_by) VALUES(?,'purchase',?,'Restok seller',?)",[$id,$qty,$user['id']]);
                    return (int) $p['stock'] + $qty;
                });
                flash($old['name'].': stok bertambah '.$qty.' unit menjadi '.$stock.' unit.');
                redirect('seller/products');
            }
            if ($action==='archive') {if (!$old) not_found();DB::query('UPDATE products SET is_active=0 WHERE id=? AND owner_user_id=?',[$id,$user['id']]);flash('Produk dinonaktifkan.');redirect('seller/products');}
            if ($action !== 'save') throw new \InvalidArgumentException('Tindakan produk tidak dikenali.');
            $name=input('name');$description=input('description');$category=input('category');$price=number('price');$stock=number('stock');
            require_length($name,3,180,'Nama produk');require_length($description,10,2000,'Deskripsi');require_length($category,2,100,'Kategori');
            if ($price<1000||$price>999999999||$stock<0||$stock>1000000) throw new \InvalidArgumentException('Periksa harga dan stok.');
            $ids=$_POST['recipe_ids']??[];if (!is_array($ids)||count($ids)>30) throw new \InvalidArgumentException('Pilihan resep tidak valid.');
            $ids=array_unique(array_map(fn($v)=>is_scalar($v)?(int)$v:0,$ids));
            foreach ($ids as $rid) if (!DB::one('SELECT id FROM resep WHERE id=? AND creator_user_id=?',[$rid,$user['id']])) throw new \InvalidArgumentException('Hanya resep milik toko yang dapat dihubungkan.');
            $photo=Upload::image('image')??($old['image']??'');
            DB::transaction(function() use($id,$old,$name,$description,$category,$price,$stock,$photo,$ids,$user) {
                if ($old) DB::query("UPDATE products SET name=?,description=?,category=?,price=?,image=?,moderation_status='Pending',rejection_reason='',is_active=0 WHERE id=? AND owner_user_id=?",[$name,$description,$category,$price,$photo,$id,$user['id']]);
                else {DB::query("INSERT INTO products(owner_user_id,name,description,category,price,stock,image,is_active,moderation_status) VALUES(?,?,?,?,?,?,?,0,'Pending')",[$user['id'],$name,$description,$category,$price,$stock,$photo]);$id=(int)DB::connection()->lastInsertId();if ($stock) DB::query("INSERT INTO stock_movements(product_id,movement_type,quantity,notes,created_by) VALUES(?,'initial',?,'Stok awal seller',?)",[$id,$stock,$user['id']]);}
                DB::query('DELETE FROM recipe_products WHERE product_id=?',[$id]);foreach ($ids as $rid) DB::query('INSERT INTO recipe_products(recipe_id,product_id) VALUES(?,?)',[$rid,$id]);
            });flash('Produk dikirim untuk validasi admin.');redirect('seller/products');
        } catch (\InvalidArgumentException $e) {
            if ($action === 'restock') {
                $restockErrors[] = $e->getMessage();
                $restocking = DB::one('SELECT * FROM products WHERE id=? AND owner_user_id=?', [$id, $user['id']]);
            } else {
                $errors[] = $e->getMessage();
                $editing = $_POST + ($old ?? []);
            }
        }
        $products=DB::all('SELECT * FROM products WHERE owner_user_id=? ORDER BY id DESC',[$user['id']]);
        $recipes=DB::all('SELECT id,nama_resep FROM resep WHERE creator_user_id=? ORDER BY nama_resep',[$user['id']]);
        $selected=$errors&&is_array($_POST['recipe_ids']??null)?array_map(fn($v)=>is_scalar($v)?(int)$v:0,$_POST['recipe_ids']):array_map('intval',array_column(DB::all('SELECT recipe_id FROM recipe_products WHERE product_id=?',[$editing['id']??0]),'recipe_id'));
        $this->view('seller/products',compact('products','recipes','editing','selected','errors','restocking','restockErrors'),'Produk saya');
    }
    public function orders(): void
    {
        $user=$this->roles('seller');$errors=[];
        if (is_post()) try {Shop::fulfill(number('item_id'),(int)$user['id'],input('status'));flash('Status item pesanan diperbarui.');redirect('seller/orders');} catch (\InvalidArgumentException $e) {$errors[]=$e->getMessage();}
        $items=DB::all("SELECT i.*,o.order_code,o.order_status,o.payment_status,o.recipient_name,o.shipping_address,o.phone,o.created_at FROM order_items i JOIN orders o ON o.id=i.order_id WHERE i.seller_user_id=? ORDER BY o.id DESC,i.id",[$user['id']]);
        $this->view('seller/orders',compact('items','errors'),'Pesanan masuk');
    }
}
