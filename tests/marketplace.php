<?php
declare(strict_types=1);
// Dedicated QA database only. Run after install --seed and upgrade-marketplace --demo-accounts.
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\Database as DB;
use App\Models\Shop;
if (!str_starts_with(config('db')['name'],'resep_nusantara_qa_')) exit("Gunakan database QA terpisah.\n");
$base=rtrim($argv[1]??'http://127.0.0.1:8013','/');$checks=0;$run=bin2hex(random_bytes(3));
@mkdir(ROOT.'/tests/.runtime',0775,true);
function ok(bool $yes,string $label): void {global $checks;if(!$yes)throw new RuntimeException('FAIL: '.$label);$checks++;echo "PASS: $label\n";}
function req(string $route,array $data=[],string $method='GET',string $session='guest',array $headers=[]): array {
 global $base,$run;$cookie=ROOT.'/tests/.runtime/market-'.$run.'-'.$session.'.txt';$c=curl_init($base.'/index.php?r='.$route);
 curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_COOKIEJAR=>$cookie,CURLOPT_COOKIEFILE=>$cookie,CURLOPT_TIMEOUT=>20,CURLOPT_HTTPHEADER=>$headers]);
 if($method==='POST')curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>array_filter($data,fn($v)=>$v instanceof CURLFile)?$data:http_build_query($data)]);
 $raw=curl_exec($c);if($raw===false)throw new RuntimeException(curl_error($c));$size=curl_getinfo($c,CURLINFO_HEADER_SIZE);$headers=substr($raw,0,$size);preg_match('/^Location:\s*(.*)$/mi',$headers,$m);
 return ['status'=>curl_getinfo($c,CURLINFO_HTTP_CODE),'body'=>substr($raw,$size),'location'=>trim($m[1]??''),'headers'=>$headers];
}
function tok(string $s): string {$p=req($s==='guest'?'login':'account',[],'GET',$s);preg_match('/name="csrf_token" value="([a-f0-9]+)"/',$p['body'],$m);if(!isset($m[1]))throw new RuntimeException('Missing CSRF '.$s.' '.$p['status']);return $m[1];}
function post(string $r,array $d,string $s='guest'): array {return req($r,['csrf_token'=>tok($s)]+$d,'POST',$s);}
function signIn(string $role): void {$p=req('login',[],'GET',$role);preg_match('/name="csrf_token" value="([a-f0-9]+)"/',$p['body'],$m);$r=req('login',['csrf_token'=>$m[1],'identifier'=>$role,'password'=>$role.'123'],'POST',$role);ok($r['status']===303&&!str_contains($r['location'],'r=login'),'login '.$role);}
try{
 foreach(['home','shop','recipe&id=1','cart','admin','seller','leader'] as $route)ok(req($route)['status']===303&&str_contains(req($route)['location'],'r=login'),'private '.$route);
 foreach(['login','register','forgot-password'] as $route)ok(req($route)['status']===200,'auth page '.$route);
 foreach(['admin','customer','seller','pimpinan'] as $role)signIn($role);
 foreach(['customer'=>['home','shop','favorites','orders','cart','account','notifications'],'seller'=>['home','seller/store','seller/products','seller/orders','my-recipes','recipe/create'],'admin'=>['admin','admin/users','admin/products','admin/product-submissions','admin/orders','admin/finance','admin/recipes','admin/submissions'],'pimpinan'=>['leader','shop','home']] as $role=>$routes)foreach($routes as $route)ok(req($route,[],'GET',$role)['status']===200,$role.' page '.$route);
 $sellerDashboard=req('home&sort=popular',[],'GET','seller');
 ok(!str_contains($sellerDashboard['body'],'<span>Dashboard</span>')&&str_contains($sellerDashboard['body'],'<span>Resep saya</span></a>')&&!str_contains($sellerDashboard['body'],'return-home'),'seller dashboard has enabled menu links and no dashboard entry');
 foreach (['seller'=>'seller/store','customer'=>'orders','admin'=>'admin/users','pimpinan'=>'shop'] as $role=>$route) {
     $page=req($route,[],'GET',$role)['body'];
     preg_match('/<aside class="sidebar".*?<\/aside>/s',$page,$sidebar);
     ok(!empty($sidebar[0])&&!str_contains($sidebar[0],'<a ')&&str_contains($sidebar[0],'aria-disabled="true"')&&str_contains($page,'return-home'),$role.' sidebar is locked outside the dashboard');
 }
 $profile=req('account',[],'GET','customer')['body'];
 ok(str_contains($profile,'Edit profil')&&!str_contains($profile,'name="current_password"'),'account profile opens in read-only mode');
 ok(str_contains(req('account/edit',[],'GET','customer')['body'],'name="current_password"'),'password fields are on the edit page');
 ok(!str_contains(req('seller/store',[],'GET','seller')['body'],'name="is_open"')&&str_contains(req('seller/store/edit',[],'GET','seller')['body'],'name="is_open"'),'seller storefront and editing use separate pages');
 ok(str_contains($sellerDashboard['body'],'value="popular" selected>Favorit</option>'),'favorite sort keeps its selected state and label');
 $legacyDashboard=req('seller',[],'GET','seller');
 ok($legacyDashboard['status']===303&&str_ends_with($legacyDashboard['location'],'/index.php'),'old seller dashboard redirects to recipe catalog');
 foreach(['customer'=>['admin','seller','leader','recipe/create'],'seller'=>['admin','leader','cart','checkout'],'pimpinan'=>['admin','seller','checkout'],'admin'=>['seller','leader','checkout']] as $role=>$routes)foreach($routes as $route)ok(req($route,[],'GET',$role)['status']===403,'role guard '.$role.' '.$route);
 ok(req('favorite',['recipe_id'=>1],'POST','customer')['status']===419,'CSRF blocks mutation');
 ok(req('logout',[],'GET','customer')['status']===405,'logout is POST only');
 foreach(['donate','admin/donations','premium'] as $route)ok(req($route,[],'GET','admin')['status']===404,'removed route '.$route);
 $seller=(int)DB::value("SELECT id FROM users WHERE username='seller'");$customer=(int)DB::value("SELECT id FROM users WHERE username='customer'");$admin=(int)DB::value("SELECT id FROM users WHERE username='admin'");
 $name='qa_other_'.$run;DB::query("INSERT INTO users(username,email,password,role) VALUES(?,?,?,'seller')",[$name,$name.'@example.test',password_hash('seller123',PASSWORD_DEFAULT)]);$other=(int)DB::connection()->lastInsertId();DB::query('INSERT INTO stores(user_id,name,slug,description,city) VALUES(?,?,?,?,?)',[$other,'Toko QA '.$run,'qa-'.$run,'Racikan khas dapur pengujian.','Makassar']);
 ok(post('register',['username'=>'qa_bad_'.$run,'email'=>'bad_'.$run.'@example.test','password'=>'password123','password_confirmation'=>'password123','role'=>'admin'])['status']===200&&!DB::value('SELECT id FROM users WHERE username=?',['qa_bad_'.$run]),'registration cannot grant admin');
 ok(post('register',['username'=>'qa_new_'.$run,'email'=>'new_'.$run.'@example.test','password'=>'password123','password_confirmation'=>'password123','role'=>'seller'])['status']===303,'seller registration');
 ok((bool)DB::one("SELECT s.id FROM stores s JOIN users u ON u.id=s.user_id WHERE u.username=?",['qa_new_'.$run]),'registration creates store');
 ok(post('seller/store/edit',['name'=>'Dapur QA '.$run,'description'=>'Racikan bumbu khas Nusantara dari dapur QA.','city'=>'Makassar','phone'=>'081234567890','is_open'=>'1'],'seller')['status']===303,'save seller store');
 $recipe=['nama_resep'=>'Resep QA '.$run,'deskripsi'=>'Resep pengujian alur dapur khas Nusantara.','kategori'=>'Makanan Utama','asal_daerah'=>'Sulawesi Selatan','bahan'=>"500 g ayam\n100 g bumbu",'langkah'=>"Tumis bumbu hingga harum.\nMasukkan ayam lalu masak hingga matang.",'waktu_memasak'=>'30','porsi'=>'4','tingkat_kesulitan'=>'Mudah'];
 $fixture=ROOT.'/tests/fixtures/cooking.webm';if(!is_file($fixture))throw new RuntimeException('Video fixture missing.');
 $recipe['foto']=new CURLFile(ROOT.'/static/images/nusantara-feast.webp','image/webp','masakan.webp');$recipe['video']=new CURLFile($fixture,'video/webm','masakan.webm');
 ok(post('recipe/create',$recipe,'seller')['status']===303,'seller uploads recipe photo and video');
 $r=DB::one('SELECT * FROM resep WHERE nama_resep=?',[$recipe['nama_resep']]);$rid=(int)$r['id'];ok($r['moderation_status']==='Pending'&&is_file(ROOT.'/static/videos/'.$r['video_file'])&&is_file(ROOT.'/static/uploads/'.$r['foto']),'recipe media saved and pending');
 ok(req('recipe&id='.$rid,[],'GET','customer')['status']===404,'pending recipe hidden');
 ok(req('recipe/edit&id='.$rid,[],'GET','customer')['status']===403,'customer cannot edit recipe');
 ok(post('admin/moderate',['recipe_id'=>$rid,'action'=>'approve'],'admin')['status']===303,'admin approves recipe');
 ok(str_contains(req('recipe&id='.$rid,[],'GET','customer')['body'],'<video controls'),'uploaded video visible without premium');
 post('favorite',['recipe_id'=>$rid,'action'=>'add'],'customer');post('favorite',['recipe_id'=>$rid,'action'=>'add'],'customer');
 ok((int)DB::value('SELECT COUNT(*) FROM favorit WHERE user_id=? AND resep_id=?',[$customer,$rid])===1,'favorites are idempotent');
 post('rate',['recipe_id'=>$rid,'rating'=>5],'customer');post('rate',['recipe_id'=>$rid,'rating'=>4],'customer');
 ok((int)DB::value('SELECT rating FROM recipe_ratings WHERE user_id=? AND recipe_id=?',[$customer,$rid])===4,'rating updates one customer vote');
 post('comment',['recipe_id'=>$rid,'comment'=>'<script>alert(1)</script> Catatan dapur QA'],'customer');
 ok(str_contains(req('recipe&id='.$rid,[],'GET','customer')['body'],'&lt;script&gt;alert(1)&lt;/script&gt;'),'comments render escaped text');
 $invalid=ROOT.'/tests/.runtime/invalid-video.txt';file_put_contents($invalid,'<?php echo "unsafe";');$recipe['nama_resep']='Rejected upload '.$run;$recipe['video']=new CURLFile($invalid,'video/mp4','fake.mp4');unset($recipe['foto']);
 ok(post('recipe/create',$recipe,'seller')['status']===200&&!DB::value('SELECT id FROM resep WHERE nama_resep=?',[$recipe['nama_resep']]),'invalid video rejected');
 $product=['action'=>'save','name'=>'Bumbu QA '.$run,'description'=>'Bumbu khusus resep ayam yang diuji secara terpisah.','category'=>'Bumbu instan','price'=>'25000','stock'=>'20','recipe_ids'=>[$rid]];
 ok(post('seller/products/create',$product,'seller')['status']===303,'seller submits linked product');$pid=(int)DB::value('SELECT id FROM products WHERE name=?',[$product['name']]);
 ok(!str_contains(req('shop',[],'GET','customer')['body'],e($product['name'])),'pending product hidden');
 ok(post('admin/product-submissions',['submission_id'=>$pid,'action'=>'approve'],'admin')['status']===303,'admin approves product');
 ok(req('product&id='.$pid,[],'GET','customer')['status']===200,'published product detail');
 $slug=DB::value('SELECT slug FROM stores WHERE user_id=?',[$seller]);
 ok(req('store&slug='.urlencode($slug),[],'GET','customer')['status']===200,'storefront with products and recipes');
 DB::query("INSERT INTO products(owner_user_id,name,description,category,price,stock) VALUES(?,?,'Racikan bumbu milik seller kedua.','Bumbu instan',18000,20)",[$other,'Bumbu lain '.$run]);$p2=(int)DB::connection()->lastInsertId();
 $detail=req('recipe&id='.$rid,[],'GET','customer')['body'];ok(str_contains($detail,e($product['name']))&&!str_contains($detail,'Bumbu lain '.$run),'recommendations contain only related products');
 ok(strpos($detail,'related-spices')<strpos($detail,'cooking-layout'),'related spices appear above ingredients');
 ok(req('seller/products&edit='.$p2,[],'GET','seller')['status']===404,'seller cannot edit another store product');
 ok(post('seller/products',['action'=>'restock','id'=>$p2,'quantity'=>5],'seller')['status']===404,'seller cannot restock another store');
 ok(req('seller/products/restock&id='.$p2,[],'GET','seller')['status']===404,'seller cannot open restock form for another store');
 $restockRoute='seller/products/restock&id='.$pid;
 ok(str_contains(req($restockRoute,[],'GET','seller')['body'],'Jumlah yang ditambahkan (unit)'),'restock form labels the increment');
 $invalidRestock=post($restockRoute,['action'=>'restock','id'=>$pid,'quantity'=>'1.5'],'seller');
 ok(str_contains($invalidRestock['body'],'bilangan bulat')&&(int)DB::value('SELECT stock FROM products WHERE id=?',[$pid])===20,'fractional restock is rejected without changing stock');
 ok(post($restockRoute,['action'=>'restock','id'=>$pid,'quantity'=>5],'seller')['status']===303&&(int)DB::value('SELECT stock FROM products WHERE id=?',[$pid])===25,'own restock and stock ledger');
 // Cart -> checkout -> pay -> independent per-store fulfillment -> receipt.
 $added=req('cart',['csrf_token'=>tok('customer'),'product_id'=>$pid,'quantity'=>2,'action'=>'add'],'POST','customer',['Accept: application/json']);
 ok($added['status']===200&&(json_decode($added['body'],true)['count']??0)===2,'cart addition updates quantity without redirect');
 $added=post('cart',['product_id'=>$p2,'quantity'=>1,'action'=>'add','return_route'=>'shop'],'customer');
 ok($added['status']===303&&str_contains($added['location'],'r=shop'),'cart form fallback returns to the catalog');
 $checkout=req('checkout',[],'GET','customer');preg_match('/name="request_key" value="([a-f0-9]+)"/',$checkout['body'],$key);
 $address=['request_key'=>$key[1],'recipient_name'=>'Penerima QA','phone'=>'081234567890','address'=>'Jalan Nusantara Nomor 10, Makassar'];$response=post('checkout',$address,'customer');parse_str(parse_url($response['location'],PHP_URL_QUERY),$query);$oid=(int)($query['id']??0);
 ok($oid>0&&$response['status']===303,'checkout multiple stores');ok((int)DB::value('SELECT stock FROM products WHERE id=?',[$pid])===23,'checkout reserves stock');
 $snapshot=DB::all('SELECT * FROM order_items WHERE order_id=? ORDER BY id',[$oid]);ok(count($snapshot)===2&&(int)$snapshot[0]['seller_user_id']===$seller,'order records seller ownership snapshot');
 $existing=Shop::checkout(['id'=>$customer],['recipient_name'=>'QA','phone'=>'081234567890','address'=>'Alamat pengujian saja'],$key[1]);ok($existing===$oid,'idempotent checkout prevents duplicate order');
 $response=post('order&id='.$oid,['action'=>'pay'],'customer');ok($response['status']===303&&DB::value('SELECT order_status FROM orders WHERE id=?',[$oid])==='Paid','simulation payment updates order and items');
 ok(str_contains(req('order&id='.$oid,[],'GET','customer')['body'],'Pembayaran simulasi berhasil'),'paid order shows payment confirmation');
 post('order&id='.$oid,['action'=>'pay'],'customer');ok(DB::value('SELECT order_status FROM orders WHERE id=?',[$oid])==='Paid','repeat payment cannot regress status');
 $own=(int)$snapshot[0]['id'];$foreign=(int)$snapshot[1]['id'];post('seller/orders',['item_id'=>$foreign,'status'=>'Processing'],'seller');ok(DB::value('SELECT fulfillment_status FROM order_items WHERE id=?',[$foreign])==='Paid','seller cannot process another seller item');
 post('seller/orders',['item_id'=>$own,'status'=>'Processing'],'seller');post('seller/orders',['item_id'=>$own,'status'=>'Shipped'],'seller');ok(DB::value('SELECT order_status FROM orders WHERE id=?',[$oid])==='Processing','one shipment does not mark whole order shipped');
 Shop::fulfill($foreign,$other,'Processing');Shop::fulfill($foreign,$other,'Shipped');ok(DB::value('SELECT order_status FROM orders WHERE id=?',[$oid])==='Shipped','all seller shipments aggregate correctly');
 post('seller/orders',['item_id'=>$own,'status'=>''],'seller');
 ok(DB::value('SELECT fulfillment_status FROM order_items WHERE id=?',[$own])==='Shipped','empty seller action cannot overwrite a shipped item');
 post('order&id='.$oid,['action'=>'complete'],'customer');ok(DB::value('SELECT order_status FROM orders WHERE id=?',[$oid])==='Completed','customer confirms receipt');
 $cust2=(int)DB::value("SELECT id FROM users WHERE username='customer2'");$_SESSION['cart']=[$pid=>1];$cancel=Shop::checkout(['id'=>$cust2],['recipient_name'=>'QA','phone'=>'081234567890','address'=>'Alamat penerima QA'],hash('sha256',$run));$before=(int)DB::value('SELECT stock FROM products WHERE id=?',[$pid]);Shop::cancel($cancel,$cust2);try{Shop::cancel($cancel,$cust2);}catch(InvalidArgumentException){}ok((int)DB::value('SELECT stock FROM products WHERE id=?',[$pid])===$before+1,'cancel returns stock once');
 ok(req('order&id='.$cancel,[],'GET','customer')['status']===404,'customer cannot read another customer order');
 post('cart',['product_id'=>$pid,'quantity'=>1,'action'=>'add'],'customer');
 DB::query('UPDATE products SET stock=0 WHERE id=?',[$pid]);
 $staleCart=req('cart',[],'GET','customer');
 ok(str_contains($staleCart['body'],'Stok habis. Hapus produk ini')&&!str_contains($staleCart['body'],'Lanjut checkout'),'stale cart provides a recovery action');
 $staleCheckout=req('checkout',[],'GET','customer');
 ok($staleCheckout['status']===303&&str_contains($staleCheckout['location'],'r=cart'),'checkout with insufficient stock returns to the cart');
 post('cart',['product_id'=>$pid,'action'=>'remove'],'customer');
 ok(str_contains(req('cart',[],'GET','customer')['body'],'Keranjang masih kosong'),'out-of-stock item can still be removed');
 DB::query('UPDATE products SET stock=? WHERE id=?',[$before+1,$pid]);
 post('cart',['product_id'=>$pid,'quantity'=>1,'action'=>'add'],'customer');
 post('seller/store/edit',['name'=>'Dapur QA '.$run,'description'=>'Racikan bumbu khas Nusantara dari dapur QA.','city'=>'Makassar','is_open'=>'0'],'seller');ok(!str_contains(req('shop&q='.urlencode($product['name']),[],'GET','customer')['body'],'class="product-card"'),'closed store hidden from shop');
 ok(str_contains(req('cart',[],'GET','customer')['body'],'produk tidak tersedia telah dihapus'),'unavailable cart items removed with explanation');
 ok(req('checkout',[],'GET','customer')['status']===303,'unavailable cart cannot leave checkout stuck');
 ok(req('product&id='.$pid,[],'GET','customer')['status']===404,'closed store product cannot be purchased by direct URL');
 post('seller/store/edit',['name'=>'Dapur QA '.$run,'description'=>'Racikan bumbu khas Nusantara dari dapur QA.','city'=>'Makassar','is_open'=>'1'],'seller');
 $report=req('leader&from='.date('Y-m-d').'&to='.date('Y-m-d'),[],'GET','pimpinan');ok($report['status']===200&&str_contains($report['body'],money(68000)),'leader date report includes paid transaction');
 $csv=req('leader/export&from='.date('Y-m-d').'&to='.date('Y-m-d'),[],'GET','pimpinan');ok($csv['status']===200&&str_contains($csv['headers'],'text/csv')&&str_contains($csv['body'],'Dapur QA'),'leader CSV export');
 DB::query("UPDATE stores SET name='=SUM(1,2)' WHERE user_id=?",[$other]);
 ok(str_contains(req('leader/export&from='.date('Y-m-d').'&to='.date('Y-m-d'),[],'GET','pimpinan')['body'],"'=SUM(1,2)"),'CSV neutralizes spreadsheet formulas');
 ok(req('leader&from=2026-02-30&to=2026-12-06',[],'GET','pimpinan')['status']===422,'report rejects invalid calendar date');
 ok(post('admin/users',['id'=>$admin,'role'=>'customer','is_active'=>0],'admin')['status']===200&&DB::value('SELECT role FROM users WHERE id=?',[$admin])==='admin','current admin cannot remove own access');
 post('admin/users',['id'=>$customer,'role'=>'customer','is_active'=>0],'admin');ok(req('account',[],'GET','customer')['status']===303,'deactivating account revokes existing session');
 post('admin/users',['id'=>$customer,'role'=>'customer','is_active'=>1],'admin');signIn('customer');
 foreach(['storage/backups','database/schema.sql','config/local.php','.user.ini','static/videos/.htaccess'] as $path){$c=curl_init($base.'/'.$path);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10]);curl_exec($c);ok(in_array(curl_getinfo($c,CURLINFO_HTTP_CODE),[403,404],true),'private path '.$path);}
 echo "\n$checks marketplace checks passed.\n";
}catch(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
