<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database as DB;

final class Shop
{
    public const CART_PRODUCT_LIMIT = 50;
    public static function available(): string { return "p.is_active=1 AND p.moderation_status='Approved' AND s.is_open=1 AND u.is_active=1 AND u.role='seller'"; }
    public static function selection(): string { return 'SELECT p.*,s.name AS store_name,s.slug AS store_slug FROM products p JOIN stores s ON s.user_id=p.owner_user_id JOIN users u ON u.id=p.owner_user_id'; }
    public static function cart(): array
    {
        $items=[]; $total=0; $unavailable=0; $stockIssue=false; $cart=$_SESSION['cart']??[];
        if (!is_array($cart)) $cart=[];
        foreach ($cart as $id=>$quantity) {
            $product=DB::one(self::selection().' WHERE p.id=? AND '.self::available(),[(int)$id]);
            if (!$product) { unset($_SESSION['cart'][$id]);$unavailable++;continue; }
            $product['quantity']=max(1,min(99,(int)$quantity));
            $stockIssue = $stockIssue || (int) $product['stock'] < $product['quantity'];
            $product['subtotal']=(int)$product['price']*$product['quantity'];
            $items[]=$product; $total+=$product['subtotal'];
        }
        return compact('items','total','unavailable','stockIssue');
    }

    public static function checkout(array $user, array $address, string $requestKey): int
    {
        return DB::transaction(function() use($user,$address,$requestKey) {
            // Kunci akun untuk mencegah checkout ganda pada pengguna yang sama.
            DB::one('SELECT id FROM users WHERE id=? FOR UPDATE',[$user['id']]);
            $existing=DB::one('SELECT id FROM orders WHERE request_key=? AND user_id=?',[$requestKey,$user['id']]);
            if ($existing) return (int)$existing['id'];
            $cart=self::cart();
            if ($cart['unavailable']) throw new \InvalidArgumentException('Produk yang tidak tersedia telah dihapus. Periksa keranjang sebelum melanjutkan.');
            if (!$cart['items']) throw new \InvalidArgumentException('Keranjang masih kosong.');
            if (count($cart['items'])!==count($_SESSION['cart']??[])) throw new \InvalidArgumentException('Ada produk yang tidak tersedia. Periksa kembali keranjang Anda.');
            $items=[]; $total=0;
            // Urutan kunci konsisten mengurangi deadlock pada checkout bersamaan.
            usort($cart['items'],fn($a,$b)=>(int)$a['id']<=>(int)$b['id']);
            foreach ($cart['items'] as $item) {
                $p=DB::one(self::selection().' WHERE p.id=? AND '.self::available().' FOR UPDATE',[$item['id']]);
                if (!$p || !(int)$p['is_active'] || (int)$p['stock']<$item['quantity']) throw new \InvalidArgumentException('Stok '.$item['name'].' tidak mencukupi.');
                $p['quantity']=$item['quantity']; $p['subtotal']=(int)$p['price']*$p['quantity'];
                $items[]=$p; $total+=$p['subtotal'];
            }
            $code='RN-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
            DB::query("INSERT INTO orders(order_code,user_id,recipient_name,phone,shipping_address,subtotal,shipping_fee,total,payment_method,idempotency_key,request_key) VALUES(?,?,?,?,?,?,0,?,'Simulasi',?,?)",[$code,$user['id'],$address['recipient_name'],$address['phone'],$address['address'],$total,$total,$requestKey,$requestKey]);
            $orderId=(int)DB::connection()->lastInsertId();
            foreach ($items as $p) {
                DB::query('INSERT INTO order_items(order_id,product_id,seller_user_id,product_name,unit_price,quantity,line_total) VALUES(?,?,?,?,?,?,?)',[$orderId,$p['id'],$p['owner_user_id'],$p['name'],$p['price'],$p['quantity'],$p['subtotal']]);
                DB::query('UPDATE products SET stock=stock-? WHERE id=?',[$p['quantity'],$p['id']]);
                DB::query("INSERT INTO stock_movements(product_id,movement_type,quantity,notes,reference_type,reference_id,created_by) VALUES(?,'sale',?,?,'order',?,?)",[$p['id'],$p['quantity'],'Reservasi '.$code,$orderId,$user['id']]);
            }
            return $orderId;
        });
    }

    public static function cancel(int $id, int $actor, bool $admin = false): void
    {
        DB::transaction(function() use($id,$actor,$admin) {
            $order=DB::one('SELECT * FROM orders WHERE id=? FOR UPDATE',[$id]);
            if (!$order || (!$admin && (int)$order['user_id']!==$actor) || $order['order_status']!=='Pending' || $order['payment_status']!=='Pending') throw new \InvalidArgumentException('Pesanan ini tidak dapat dibatalkan.');
            $items=DB::all('SELECT * FROM order_items WHERE order_id=? ORDER BY product_id',[$id]);
            foreach ($items as $item) {
                if (!$item['product_id']) continue;
                DB::query('UPDATE products SET stock=stock+? WHERE id=?',[$item['quantity'],$item['product_id']]);
                DB::query("INSERT INTO stock_movements(product_id,movement_type,quantity,notes,reference_type,reference_id,created_by) VALUES(?,'cancel_return',?,?,'order',?,?)",[$item['product_id'],$item['quantity'],'Pembatalan '.$order['order_code'],$id,$actor]);
            }
            DB::query("UPDATE orders SET order_status='Cancelled' WHERE id=?",[$id]);
            DB::query("UPDATE order_items SET fulfillment_status='Cancelled' WHERE order_id=?",[$id]);
        });
    }

    public static function pay(int $id,int $buyer): void
    {
        DB::transaction(function() use($id,$buyer) {
            $o=DB::one('SELECT * FROM orders WHERE id=? AND user_id=? FOR UPDATE',[$id,$buyer]);
            if (!$o || $o['order_status']!=='Pending' || $o['payment_status']!=='Pending') throw new \InvalidArgumentException('Pesanan tidak dapat dibayar.');
            DB::query("UPDATE orders SET payment_status='Paid',order_status='Paid',paid_at=NOW() WHERE id=?",[$id]);
            DB::query("UPDATE order_items SET fulfillment_status='Paid' WHERE order_id=?",[$id]);
            foreach(DB::all('SELECT DISTINCT seller_user_id FROM order_items WHERE order_id=?',[$id]) as $s) if ($s['seller_user_id']) notify((int)$s['seller_user_id'],'Pesanan baru',$o['order_code'].' siap diproses.');
        });
    }
    private static function refreshStatus(int $id): void
    {
        $states=array_column(DB::all('SELECT fulfillment_status FROM order_items WHERE order_id=?',[$id]),'fulfillment_status');
        if (!$states) return;
        $status=!array_diff($states,['Completed'])?'Completed':(!array_diff($states,['Shipped','Completed'])?'Shipped':(array_intersect($states,['Processing','Shipped','Completed'])?'Processing':'Paid'));
        DB::query('UPDATE orders SET order_status=? WHERE id=?',[$status,$id]);
    }
    public static function fulfill(int $itemId,int $seller,string $next): void
    {
        $item=DB::one('SELECT order_id FROM order_items WHERE id=? AND seller_user_id=?',[$itemId,$seller]);
        if (!$item) throw new \InvalidArgumentException('Item pesanan tidak ditemukan.');
        DB::transaction(function() use($itemId,$seller,$next,$item) {
            $o=DB::one('SELECT * FROM orders WHERE id=? FOR UPDATE',[$item['order_id']]);
            $i=DB::one('SELECT * FROM order_items WHERE id=? AND seller_user_id=? FOR UPDATE',[$itemId,$seller]);
            if (!$i || $o['payment_status']!=='Paid' || $o['order_status']==='Cancelled' || (['Paid'=>'Processing','Processing'=>'Shipped'][$i['fulfillment_status']]??null)!==$next) throw new \InvalidArgumentException('Perubahan status item tidak diizinkan.');
            DB::query('UPDATE order_items SET fulfillment_status=? WHERE id=?',[$next,$itemId]);self::refreshStatus((int)$o['id']);
            notify((int)$o['user_id'],'Pesanan diperbarui',$i['product_name'].' · '.($next==='Shipped'?'Dikirim':'Diproses'));
        });
    }
    public static function complete(int $id,int $buyer): void
    {
        DB::transaction(function() use($id,$buyer) {
            $o=DB::one('SELECT * FROM orders WHERE id=? AND user_id=? FOR UPDATE',[$id,$buyer]);
            if (!$o || $o['payment_status']!=='Paid' || $o['order_status']!=='Shipped') throw new \InvalidArgumentException('Pesanan belum seluruhnya dikirim.');
            DB::query("UPDATE order_items SET fulfillment_status='Completed' WHERE order_id=?",[$id]);self::refreshStatus($id);
        });
    }
    public static function advance(int $id,string $next): void
    {
        DB::transaction(function() use($id,$next) {
            $o=DB::one('SELECT * FROM orders WHERE id=? FOR UPDATE',[$id]);
            if (!$o || $o['payment_status']!=='Paid' || (['Paid'=>'Processing','Processing'=>'Shipped','Shipped'=>'Completed'][$o['order_status']]??null)!==$next) throw new \InvalidArgumentException('Perubahan status pesanan tidak diizinkan.');
            $prior=['Processing'=>'Paid','Shipped'=>'Processing','Completed'=>'Shipped'][$next];
            DB::query('UPDATE order_items SET fulfillment_status=? WHERE order_id=? AND fulfillment_status=?',[$next,$id,$prior]);self::refreshStatus($id);
            notify((int)$o['user_id'],'Status pesanan diperbarui',$o['order_code'].' · '.$next);
        });
    }
}
