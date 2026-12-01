<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\HttpException;
use App\Models\Shop;
use App\Services\Upload;

final class ShopController extends Controller
{
    public function index(): void
    {
        $q=mb_substr(get('q'),0,100);
        $term='%'.str_replace(['!','%','_'],['!!','!%','!_'],$q).'%';
        $params=[$term,$term];
        $where="p.is_active=1 AND (p.name LIKE ? ESCAPE '!' OR p.category LIKE ? ESCAPE '!')";
        $total=(int)DB::value('SELECT COUNT(*) FROM products p WHERE '.$where,$params);
        $pages=max(1,(int)ceil($total/24));
        $page=max(1,min(number('page',1,$_GET),$pages));
        $products=DB::all('SELECT p.*,u.username AS seller FROM products p LEFT JOIN users u ON u.id=p.owner_user_id WHERE '.$where.' ORDER BY p.stock>0 DESC,p.id DESC LIMIT 24 OFFSET '.(($page-1)*24),$params);
        $this->view('shop/index',compact('products','q','total','page','pages'),'Toko dapur');
    }

    public function cart(): void
    {
        if (is_post()) {
            $id=number('product_id'); $quantity=number('quantity',1); $action=input('action');
            $product=DB::one('SELECT * FROM products WHERE id=? AND is_active=1',[$id]);
            if (!$product) not_found();
            $_SESSION['cart']??=[];
            if ($action==='remove') unset($_SESSION['cart'][$id]);
            else {
                $quantity=$action==='add' ? (int)($_SESSION['cart'][$id]??0)+$quantity : $quantity;
                if ($quantity<1 || $quantity>99 || $quantity>(int)$product['stock']) flash('Jumlah melebihi stok yang tersedia.','danger');
                else { $_SESSION['cart'][$id]=$quantity; flash('Keranjang diperbarui.'); }
            }
            redirect('cart');
        }
        $this->view('shop/cart',Shop::cart(),'Keranjang');
    }

    public function checkout(): void
    {
        $user=$this->login(); $errors=[];
        $_SESSION['checkout_key']??=bin2hex(random_bytes(32));
        if (is_post()) {
            try {
                $key=input('request_key');
                if (!hash_equals($_SESSION['checkout_key'],$key)) throw new \InvalidArgumentException('Formulir checkout tidak valid. Muat ulang halaman.');
                $address=['recipient_name'=>input('recipient_name'),'phone'=>input('phone'),'address'=>input('address')];
                require_length($address['recipient_name'],3,100,'Nama penerima'); require_length($address['address'],10,1000,'Alamat');
                if (!preg_match('/^[+0-9 ()-]{8,25}$/D',$address['phone'])) throw new \InvalidArgumentException('Nomor telepon tidak valid.');
                $id=Shop::checkout($user,$address,$key);
                $_SESSION['cart']=[]; $_SESSION['checkout_key']=bin2hex(random_bytes(32));
                flash('Pesanan dibuat. Lanjutkan pembayaran simulasi.'); redirect('order',['id'=>$id]);
            } catch (\InvalidArgumentException $e) { $errors[]=$e->getMessage(); }
        }
        $data=Shop::cart();
        if (!$data['items']) { flash('Tambahkan produk ke keranjang terlebih dahulu.','info'); redirect('shop'); }
        $this->view('shop/checkout',$data+compact('errors'),'Checkout');
    }

    public function orders(): void
    {
        $user=$this->login();
        $orders=DB::all('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC',[$user['id']]);
        $this->view('shop/orders',compact('orders'),'Pesanan saya');
    }

    public function order(): void
    {
        $user=$this->login(); $id=number('id',0,$_GET);
        $order=DB::one('SELECT o.*,o.shipping_address AS address FROM orders o WHERE id=? AND user_id=?',[$id,$user['id']]);
        if (!$order) not_found();
        if (is_post()) {
            try {
                if (input('action')==='cancel') { Shop::cancel($id,(int)$user['id']); flash('Pesanan dibatalkan dan stok dikembalikan.'); }
                elseif (input('action')==='pay') {
                    $changed=DB::query("UPDATE orders SET payment_status='Paid',order_status='Paid',paid_at=NOW() WHERE id=? AND user_id=? AND payment_status='Pending' AND order_status='Pending'",[$id,$user['id']])->rowCount();
                    if ($changed) flash('Pembayaran simulasi berhasil.');
                } else throw new \InvalidArgumentException('Aksi tidak valid.');
            } catch (\InvalidArgumentException $e) { flash($e->getMessage(),'danger'); }
            redirect('order',['id'=>$id]);
        }
        $items=DB::all('SELECT i.*,i.unit_price AS price,i.line_total AS subtotal FROM order_items i WHERE order_id=?',[$id]);
        $this->view('shop/order',compact('order','items'),'Pesanan '.$order['order_code']);
    }

    public function incoming(): void
    {
        $user=$this->login();
        // Filter setiap item, termasuk pesanan yang berisi produk dari beberapa penjual.
        // seller_user_id adalah pemilik saat checkout; fallback untuk data lama saja.
        $items=DB::all('SELECT i.product_name,i.quantity,i.unit_price,i.line_total,
            o.id AS order_id,o.order_code,o.created_at,o.payment_status,o.order_status,
            o.recipient_name,o.phone,o.shipping_address
            FROM order_items i JOIN orders o ON o.id=i.order_id
            LEFT JOIN products p ON p.id=i.product_id
            WHERE COALESCE(i.seller_user_id,p.owner_user_id)=?
            ORDER BY o.id DESC,i.id',[$user['id']]);
        $orders=[];
        foreach ($items as $item) {
            $id=(int)$item['order_id'];
            if (!isset($orders[$id])) $orders[$id]=$item+['items'=>[],'seller_total'=>0];
            $orders[$id]['items'][]=$item;
            $orders[$id]['seller_total']+=(int)$item['line_total'];
        }
        $this->view('shop/incoming',compact('orders'),'Pesanan masuk');
    }

    public function submit(): void
    {
        $user=$this->login(); $errors=[];
        $recipes=DB::all("SELECT id,nama_resep FROM resep WHERE creator_user_id=? AND moderation_status='Approved'",[$user['id']]);
        if (is_post()) {
            try {
                $recipeId=number('recipe_id'); $name=input('name'); $description=input('description');
                $price=number('price'); $stock=number('stock'); $category=input('category');
                if (!in_array($recipeId,array_map('intval',array_column($recipes,'id')),true)) throw new \InvalidArgumentException('Pilih resep terbit milik Anda.');
                require_length($name,3,180,'Nama produk'); require_length($description,10,2000,'Deskripsi'); require_length($category,2,100,'Kategori');
                if ($price<1000 || $price>999999999 || $stock<0 || $stock>1000000) throw new \InvalidArgumentException('Periksa harga dan stok produk.');
                $photo=Upload::image('image')??'';
                DB::query('INSERT INTO product_submissions(submitted_by,recipe_id,name,description,category,price,stock,image) VALUES(?,?,?,?,?,?,?,?)',[$user['id'],$recipeId,$name,$description,$category,$price,$stock,$photo]);
                flash('Produk dikirim untuk ditinjau.'); redirect('product/submit');
            } catch (\InvalidArgumentException $e) { $errors[]=$e->getMessage(); }
        }
        $submissions=DB::all('SELECT * FROM product_submissions WHERE submitted_by=? ORDER BY id DESC',[$user['id']]);
        $products=DB::all('SELECT * FROM products WHERE owner_user_id=? ORDER BY id DESC',[$user['id']]);
        $this->view('shop/submit',compact('recipes','errors','submissions','products'),'Produk saya');
    }
}
