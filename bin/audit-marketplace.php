<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\Database as DB;
$checks=[
 'valid_roles'=>(int)DB::value("SELECT COUNT(*) FROM users WHERE role NOT IN('customer','seller','admin','pimpinan')")===0,
 'active_admin'=>(int)DB::value("SELECT COUNT(*) FROM users WHERE role='admin' AND is_active=1")>0,
 'seller_stores'=>(int)DB::value("SELECT COUNT(*) FROM users u LEFT JOIN stores s ON s.user_id=u.id WHERE u.role='seller' AND s.id IS NULL")===0,
 'product_owners'=>(int)DB::value("SELECT COUNT(*) FROM products p LEFT JOIN users u ON u.id=p.owner_user_id WHERE u.id IS NULL")===0,
 'stock_and_price'=>(int)DB::value('SELECT COUNT(*) FROM products WHERE stock<0 OR price<1000')===0,
 'order_totals'=>(int)DB::value('SELECT COUNT(*) FROM orders o WHERE o.subtotal<>(SELECT COALESCE(SUM(i.line_total),0) FROM order_items i WHERE i.order_id=o.id) OR o.total<>o.subtotal+o.shipping_fee')===0,
 'paid_dates'=>(int)DB::value("SELECT COUNT(*) FROM orders WHERE payment_status='Paid' AND paid_at IS NULL")===0,
];
echo json_encode(['database'=>config('db')['name'],'roles'=>DB::all('SELECT role,COUNT(*) AS count FROM users GROUP BY role'),'stores'=>(int)DB::value('SELECT COUNT(*) FROM stores'),'products'=>(int)DB::value('SELECT COUNT(*) FROM products'),'recipes'=>(int)DB::value('SELECT COUNT(*) FROM resep'),'checks'=>$checks],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n";
exit(in_array(false,$checks,true)?1:0);
