<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database as DB;

final class Shop
{
    public static function cart(): array
    {
        $items=[]; $total=0; $cart=$_SESSION['cart']??[];
        if (!is_array($cart)) $cart=[];
        foreach (array_slice($cart,0,50,true) as $id=>$quantity) {
            $product=DB::one('SELECT * FROM products WHERE id=? AND is_active=1',[(int)$id]);
            if (!$product) continue;
            $product['quantity']=max(1,min(99,(int)$quantity));
            $product['subtotal']=(int)$product['price']*$product['quantity'];
            $items[]=$product; $total+=$product['subtotal'];
        }
        return compact('items','total');
    }

    public static function checkout(array $user, array $address, string $requestKey): int
    {
        return DB::transaction(function() use($user,$address,$requestKey) {
            // Kunci akun untuk mencegah checkout ganda pada pengguna yang sama.
            DB::one('SELECT id FROM users WHERE id=? FOR UPDATE',[$user['id']]);
            $existing=DB::one('SELECT id FROM orders WHERE request_key=? AND user_id=?',[$requestKey,$user['id']]);
            if ($existing) return (int)$existing['id'];
            $cart=self::cart();
            if (!$cart['items']) throw new \InvalidArgumentException('Keranjang masih kosong.');
            $items=[]; $total=0;
            // Urutan kunci konsisten mengurangi deadlock pada checkout bersamaan.
            usort($cart['items'],fn($a,$b)=>(int)$a['id']<=>(int)$b['id']);
            foreach ($cart['items'] as $item) {
                $p=DB::one('SELECT * FROM products WHERE id=? FOR UPDATE',[$item['id']]);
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
        });
    }
}
