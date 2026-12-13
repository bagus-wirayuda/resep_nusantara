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
        $where=Shop::available()." AND (p.name LIKE ? ESCAPE '!' OR p.category LIKE ? ESCAPE '!' OR s.name LIKE ? ESCAPE '!')";
        $params[]=$term;
        $total=(int)DB::value('SELECT COUNT(*) FROM products p JOIN stores s ON s.user_id=p.owner_user_id JOIN users u ON u.id=p.owner_user_id WHERE '.$where,$params);
        $pages=max(1,(int)ceil($total/24));
        $page=max(1,min(number('page',1,$_GET),$pages));
        $products=DB::all(Shop::selection().' WHERE '.$where.' ORDER BY p.stock>0 DESC,p.id DESC LIMIT 24 OFFSET '.(($page-1)*24),$params);
        $this->view('shop/index',compact('products','q','total','page','pages'),'Toko dapur');
    }

    public function cart(): void
    {
        if (is_post()) {
            $id = number('product_id');
            $action = input('action');
            $_SESSION['cart'] ??= [];
            if ($action === 'remove') {
                unset($_SESSION['cart'][$id]);
                flash('Produk dihapus dari keranjang.');
                redirect('cart');
            }
            $quantity = filter_var(input('quantity'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>99]]);
            if ($quantity === false || !in_array($action, ['add', 'update'], true)) {
                $this->cartResult($action,'Masukkan jumlah antara 1 dan 99 unit.',false);
            }
            $product = DB::one(Shop::selection().' WHERE p.id=? AND '.Shop::available(), [$id]);
            if (!$product) {
                unset($_SESSION['cart'][$id]);
                $this->cartResult($action,'Produk ini sudah tidak tersedia. Pilih produk lain.',false);
            }
            if (!isset($_SESSION['cart'][$id]) && count($_SESSION['cart']) >= Shop::CART_PRODUCT_LIMIT) {
                $this->cartResult($action,'Keranjang dapat memuat maksimal '.Shop::CART_PRODUCT_LIMIT.' jenis produk.',false);
            }
            if ($action === 'add') $quantity += (int) ($_SESSION['cart'][$id] ?? 0);
            if ($quantity > 99 || $quantity > (int) $product['stock']) {
                $this->cartResult($action,'Jumlah maksimal untuk produk ini adalah '.min(99, (int) $product['stock']).' unit.',false);
            }
            $_SESSION['cart'][$id] = $quantity;
            $this->cartResult($action,$action==='add'?'Produk ditambahkan ke keranjang.':'Keranjang diperbarui.',true);
        }
        $data=Shop::cart();
        if ($data['unavailable']) flash($data['unavailable'].' produk tidak tersedia telah dihapus dari keranjang.','info');
        $this->view('shop/cart',$data,'Keranjang');
    }

    private function cartResult(string $action, string $message, bool $ok): never
    {
        if ($action==='add' && ($_SERVER['HTTP_ACCEPT']??'')==='application/json') {
            http_response_code($ok?200:422);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['message'=>$message,'count'=>array_sum($_SESSION['cart'])],JSON_THROW_ON_ERROR);
            exit;
        }

        flash($message,$ok?'success':'danger');
        if ($action!=='add') redirect('cart');

        $route=input('return_route');
        $params=match ($route) {
            'product','recipe'=>['id'=>number('return_id')],
            'store'=>['slug'=>input('return_slug')],
            'shop'=>array_filter(['q'=>input('return_q'),'page'=>number('return_page')]),
            default=>[],
        };
        redirect(in_array($route,['product','recipe','store'],true)?$route:'shop',$params);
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
        if (!$data['items']) { flash($errors?implode(' ',$errors):'Tambahkan produk ke keranjang terlebih dahulu.','info'); redirect('shop'); }
        if ($data['stockIssue'] || $data['unavailable']) {
            flash('Ketersediaan produk berubah. Periksa kembali keranjang sebelum checkout.', 'info');
            redirect('cart');
        }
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
                    Shop::pay($id,(int)$user['id']);
                } elseif (input('action')==='complete') {
                    Shop::complete($id,(int)$user['id']);flash('Pesanan selesai. Terima kasih telah berbelanja.');
                } else throw new \InvalidArgumentException('Aksi tidak valid.');
            } catch (\InvalidArgumentException $e) { flash($e->getMessage(),'danger'); }
            redirect('order',['id'=>$id]);
        }
        $items=DB::all('SELECT i.*,i.unit_price AS price,i.line_total AS subtotal FROM order_items i WHERE order_id=?',[$id]);
        $this->view('shop/order',compact('order','items'),'Pesanan '.$order['order_code']);
    }

    public function store(): void
    {
        $store=DB::one("SELECT s.* FROM stores s JOIN users u ON u.id=s.user_id WHERE s.slug=? AND u.role='seller' AND u.is_active=1",[get('slug')]);
        if (!$store) not_found();
        $products=DB::all(Shop::selection().' WHERE p.owner_user_id=? AND '.Shop::available().' ORDER BY p.stock>0 DESC,p.id DESC',[$store['user_id']]);
        $recipes=DB::all(\App\Models\Recipe::selection()." WHERE r.creator_user_id=? AND r.moderation_status='Approved' ORDER BY r.id DESC",[$store['user_id']]);
        $savedIds=\App\Models\Recipe::savedIds((int)current_user()['id']);
        $this->view('shop/store',compact('store','products','recipes','savedIds'),$store['name']);
    }
    public function product(): void
    {
        $product=DB::one(Shop::selection().' WHERE p.id=? AND '.Shop::available(),[number('id',0,$_GET)]);
        if (!$product) not_found();
        $recipes=DB::all(\App\Models\Recipe::selection()." JOIN recipe_products rp ON rp.recipe_id=r.id WHERE rp.product_id=? AND r.moderation_status='Approved' ORDER BY r.id DESC",[$product['id']]);
        $savedIds=\App\Models\Recipe::savedIds((int)current_user()['id']);
        $this->view('shop/product',compact('product','recipes','savedIds'),$product['name']);
    }

}
