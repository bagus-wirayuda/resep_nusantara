<?php
declare(strict_types=1);
// Jalankan hanya dengan DB_NAME=resep_nusantara_qa_* dan server QA terpisah.
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\Database as DB;
if (!str_starts_with(config('db')['name'],'resep_nusantara_qa_')) exit("Gunakan database QA terpisah.\n");
$base=rtrim($argv[1]??'http://127.0.0.1:8001','/');
$checks=0;
function ok(bool $condition,string $label): void { global $checks; if (!$condition) throw new RuntimeException('FAIL: '.$label); $checks++; echo "PASS: $label\n"; }
function request(string $route,array $data=[],string $method='GET',string $session='guest'): array {
    global $base;
    static $cookies=[];
    $cookies[$session]??=ROOT.'/tests/.runtime/'.config('db')['name'].'-cookie-'.$session.'.txt';
    $url=$base.'/index.php'.($route!==''?'?'.$route:'');
    $curl=curl_init($url);
    curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_COOKIEJAR=>$cookies[$session],CURLOPT_COOKIEFILE=>$cookies[$session],CURLOPT_TIMEOUT=>15]);
    if ($method==='POST') curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>array_filter($data,fn($v)=>$v instanceof CURLFile)?$data:http_build_query($data)]);
    $raw=curl_exec($curl); if ($raw===false) throw new RuntimeException(curl_error($curl));
    $status=curl_getinfo($curl,CURLINFO_HTTP_CODE); $headerSize=curl_getinfo($curl,CURLINFO_HEADER_SIZE);
    $headers=substr($raw,0,$headerSize); $body=substr($raw,$headerSize);
    preg_match('/^Location:\s*(.*)$/mi',$headers,$match);
    return ['status'=>$status,'body'=>$body,'headers'=>$headers,'location'=>trim($match[1]??'')];
}
function token(string $session='guest',string $route='r=login'): string {
    $page=request($route,[], 'GET',$session);
    if ($page['status']===303) $page=request('r=account',[],'GET',$session);
    preg_match('/name="csrf_token" value="([a-f0-9]+)"/',$page['body'],$m);
    if (!isset($m[1])) throw new RuntimeException('CSRF token missing on '.$route.' HTTP '.$page['status']);
    return $m[1];
}
function post(string $route,array $data,string $session): array { return request($route,['csrf_token'=>token($session)]+$data,'POST',$session); }
function loginAs(string $name,string $session): void {
    $response=post('r=login',['identifier'=>$name,'password'=>'QaRecipe!2026'],$session);
    ok($response['status']===303 && !str_contains($response['location'],'r=login'),'Login '.$name);
}
function sellerOrderSection(string $body,int $id): string {
    $code=DB::value('SELECT order_code FROM orders WHERE id=?',[$id]);
    preg_match_all('~<section class="panel seller-order">.*?</section>~s',$body,$sections);
    foreach ($sections[0] as $section) if (str_contains($section,e($code))) return $section;
    throw new RuntimeException('Seller order section missing.');
}
try {
    @mkdir(ROOT.'/tests/.runtime',0775,true);
    foreach (['guest','member','other','admin'] as $session) {
        $cookie=ROOT.'/tests/.runtime/'.config('db')['name'].'-cookie-'.$session.'.txt';
        if (is_file($cookie)) unlink($cookie);
    }
    foreach (['qa_admin'=>'admin','qa_member'=>'user','qa_other'=>'user'] as $name=>$role) {
        if (!DB::one('SELECT id FROM users WHERE username=?',[$name])) DB::query('INSERT INTO users(username,email,password,role) VALUES(?,?,?,?)',[$name,$name.'@example.test',password_hash('QaRecipe!2026',PASSWORD_DEFAULT),$role]);
        else DB::query('UPDATE users SET password=? WHERE username=?',[password_hash('QaRecipe!2026',PASSWORD_DEFAULT),$name]);
    }
    $member=(int)DB::value("SELECT id FROM users WHERE username='qa_member'");
    $admin=(int)DB::value("SELECT id FROM users WHERE username='qa_admin'");
    $recipeId=(int)DB::value("SELECT id FROM resep WHERE moderation_status='Approved' ORDER BY id LIMIT 1");
    if (!$recipeId) throw new RuntimeException('Seed resep diperlukan.');
    foreach (['','r=shop','r=cart','r=login','r=register','r=forgot-password','r=recipe&id='.$recipeId,'r=home&q=jahe','r=home&kategori=Makanan+Utama','r=home&waktu=30','r=home&sort=popular','r=home&sort=quick','r=home&q=%27%20OR%201%3D1--','r=home&q%5B%5D=x','r=recipe&id%5B%5D=1'] as $route) {
        $response=request($route); ok(in_array($response['status'],[200,404],true),'Guest '.$route);
    }
    ok(request('r=not-found')['status']===404,'404 unknown route');
    ok(request('r=logout')['status']===405,'Logout requires POST');
    ok(request('r=favorite',['recipe_id'=>$recipeId],'POST')['status']===419,'CSRF rejected');
    ok(request('r=admin')['status']===303,'Guest admin blocked');
    ok(request('r=reset-password&token=invalid')['status']===400,'Invalid reset link blocked');
    ok(str_contains(request('')['headers'],'X-Content-Type-Options: nosniff'),'Security headers');
    $response=post('r=register',['username'=>'short','email'=>'invalid','password'=>'123','password_confirmation'=>'123'],'guest');
    ok($response['status']===200 && !DB::one("SELECT id FROM users WHERE username='short'"),'Invalid registration rejected');
    $unicodePassword=str_repeat('🍳',25);
    ok(post('r=register',['username'=>'qa_unicode_long','email'=>'qa_unicode_long@example.test','password'=>$unicodePassword,'password_confirmation'=>$unicodePassword],'guest')['status']===200 && !DB::one("SELECT id FROM users WHERE username='qa_unicode_long'"),'Long Unicode password safely rejected');
    loginAs('qa_member','member'); loginAs('qa_other','other'); loginAs('qa_admin','admin');
    foreach (['dashboard','account','settings','favorites','my-recipes','notifications','premium','orders','seller/orders','donation/history','donation/incoming','product/submit','recipe/create'] as $route) ok(request('r='.urlencode($route),[],'GET','member')['status']===200,'Member page '.$route);
    $memberDashboard=request('r=dashboard',[],'GET','member')['body'];
    ok(substr_count($memberDashboard,'class="sidebar-parent ')===3,'Member sidebar has three main groups');
    ok(!str_contains($memberDashboard,'r=logout') && str_contains($memberDashboard,'r=settings'),'Settings replaces sidebar logout');
    ok(str_contains(request('r=account',[],'GET','member')['body'],'r=logout'),'Logout remains inside profile');
    ok(request('r=seller%2Forders')['status']===303,'Guest seller inbox blocked');
    foreach (['admin','admin/recipes','admin/submissions','admin/products','admin/product-submissions','admin/orders','admin/donations','admin/finance','admin/users'] as $route) ok(request('r='.urlencode($route),[],'GET','admin')['status']===200,'Admin page '.$route);
    ok(substr_count(request('r=admin',[],'GET','admin')['body'],'class="sidebar-parent ')===5,'Admin sidebar has five main groups');
    ok(request('r=admin',[],'GET','member')['status']===403,'Member cannot access admin');
    post('r=favorite',['recipe_id'=>$recipeId,'action'=>'add'],'member'); post('r=favorite',['recipe_id'=>$recipeId,'action'=>'add'],'member');
    ok((int)DB::value('SELECT COUNT(*) FROM favorit WHERE user_id=? AND resep_id=?',[$member,$recipeId])===1,'Favorite idempotent');
    post('r=favorite',['recipe_id'=>$recipeId,'action'=>'remove'],'member');
    ok(!(int)DB::value('SELECT COUNT(*) FROM favorit WHERE user_id=? AND resep_id=?',[$member,$recipeId]),'Remove favorite');
    post('r=rate',['recipe_id'=>$recipeId,'rating'=>5],'member'); post('r=rate',['recipe_id'=>$recipeId,'rating'=>4],'member');
    ok((int)DB::value('SELECT rating FROM recipe_ratings WHERE user_id=? AND recipe_id=?',[$member,$recipeId])===4,'One rating per user');
    ok(post('r=rate',['recipe_id'=>$recipeId,'rating'=>6],'member')['status']===422,'Rating range enforced');
    post('r=comment',['recipe_id'=>$recipeId,'comment'=>'<script>alert(1)</script> Catatan uji'],'member');
    $commentId=(int)DB::value('SELECT MAX(id) FROM komentar WHERE user_id=?',[$member]);
    ok(str_contains(request('r=recipe&id='.$recipeId,[],'GET','member')['body'],'&lt;script&gt;alert(1)&lt;/script&gt;'),'Comment XSS escaped');
    ok(post('r=comment',['recipe_id'=>$recipeId,'action'=>'delete','comment_id'=>$commentId],'other')['status']===403,'Comment ownership checked');
    post('r=comment',['recipe_id'=>$recipeId,'parent_id'=>$commentId,'comment'=>'Balasan pengujian'],'other');
    ok((int)DB::value('SELECT COUNT(*) FROM komentar WHERE parent_id=?',[$commentId])===1,'Reply belongs to recipe');
    $form=['nama_resep'=>'QA Resep Pengujian','deskripsi'=>'Resep untuk pengujian integrasi aplikasi.','kategori'=>'Makanan Utama','asal_daerah'=>'Sulawesi Selatan','waktu_memasak'=>25,'porsi'=>2,'tingkat_kesulitan'=>'Mudah','bahan'=>"2 butir telur\n1 sdt garam",'langkah'=>"Campurkan semua bahan sampai rata.\nMasak sampai matang lalu sajikan."];
    ok(post('r=recipe%2Fcreate',$form,'member')['status']===303,'Submit recipe');
    $submitted=(int)DB::value('SELECT MAX(id) FROM resep WHERE creator_user_id=?',[$member]);
    ok(DB::value('SELECT moderation_status FROM resep WHERE id=?',[$submitted])==='Pending','User recipe requires moderation');
    ok(request('r=recipe&id='.$submitted)['status']===404,'Pending recipe hidden from public');
    ok(request('r=recipe%2Fedit&id='.$submitted,[],'GET','other')['status']===403,'Recipe ownership checked');
    ok(post('r=admin%2Fmoderate',['recipe_id'=>$submitted,'action'=>'approve'],'admin')['status']===303,'Approve recipe');
    post('r=admin%2Fmoderate',['recipe_id'=>$submitted,'action'=>'approve'],'admin');
    ok((int)DB::value("SELECT COUNT(*) FROM points_transactions WHERE user_id=? AND source_type='recipe_approval' AND source_id=?",[$member,$submitted])===1,'Approval points awarded once');
    ok(request('r=recipe&id='.$submitted)['status']===200,'Approved recipe public');
    ok(post('r=product%2Fsubmit',['recipe_id'=>$submitted,'name'=>'QA Bumbu Pengujian','description'=>'Produk bumbu untuk pengujian integrasi.','category'=>'Bumbu','price'=>15000,'stock'=>5],'member')['status']===303,'Submit product');
    $submissionId=(int)DB::value('SELECT MAX(id) FROM product_submissions WHERE submitted_by=?',[$member]);
    ok(post('r=admin%2Fproduct-submissions',['submission_id'=>$submissionId,'action'=>'approve'],'admin')['status']===303,'Approve product');
    $productId=(int)DB::value('SELECT approved_product_id FROM product_submissions WHERE id=?',[$submissionId]);
    ok($productId>0 && (int)DB::value('SELECT COUNT(*) FROM recipe_products WHERE recipe_id=? AND product_id=?',[$submitted,$productId])===1,'Product linked to recipe');
    ok(post('r=cart',['product_id'=>$productId,'quantity'=>2,'action'=>'add'],'member')['status']===303,'Add to cart');
    $checkout=request('r=checkout',[],'GET','member');
    preg_match('/name="request_key" value="([a-f0-9]+)"/',$checkout['body'],$key);
    ok($checkout['status']===200 && isset($key[1]),'Checkout form');
    $checkoutData=['recipient_name'=>'Penerima QA','phone'=>'081234567890','address'=>'Alamat pengujian lokal nomor 1','request_key'=>$key[1]];
    $response=post('r=checkout',$checkoutData,'member');
    ok($response['status']===303 && str_contains($response['location'],'r=order'),'Checkout creates order');
    $orderId=(int)DB::value('SELECT MAX(id) FROM orders WHERE user_id=?',[$member]);
    ok((int)DB::value('SELECT stock FROM products WHERE id=?',[$productId])===3,'Checkout reserves stock');
    ok((int)DB::value('SELECT total FROM orders WHERE id=?',[$orderId])===30000,'Price calculated from database');
    post('r=checkout',$checkoutData,'member');
    ok((int)DB::value('SELECT COUNT(*) FROM orders WHERE request_key=?',[$key[1]])===1,'Duplicate checkout prevented');
    ok(request('r=order&id='.$orderId,[],'GET','other')['status']===404,'Order privacy');
    $otherId=(int)DB::value("SELECT id FROM users WHERE username='qa_other'");
    DB::query("INSERT INTO products(owner_user_id,name,description,category,price,stock) VALUES(?,'QA Barang Penjual Lain','Produk penjual lain dalam pesanan campuran','Bumbu',9999,5)",[$otherId]);
    $otherProduct=(int)DB::connection()->lastInsertId();
    DB::query("INSERT INTO order_items(order_id,product_id,seller_user_id,product_name,unit_price,quantity,line_total) VALUES(?,?,?,'QA Barang Penjual Lain',9999,1,9999)",[$orderId,$otherProduct,$otherId]);
    DB::query('UPDATE orders SET subtotal=subtotal+9999,total=total+9999 WHERE id=?',[$orderId]);
    $sellerPage=sellerOrderSection(request('r=seller%2Forders',[],'GET','member')['body'],$orderId);
    $ownName=DB::value('SELECT name FROM products WHERE id=?',[$productId]);
    ok(str_contains($sellerPage,$ownName) && !str_contains($sellerPage,'QA Barang Penjual Lain'),'Seller sees only own items in a mixed order');
    ok(str_contains($sellerPage,money(30000)) && !str_contains($sellerPage,money(39999)),'Seller total excludes other sellers');
    ok(!str_contains($sellerPage,'Alamat pengujian lokal nomor 1'),'Unpaid order hides recipient address');
    $otherSellerPage=request('r=seller%2Forders',[],'GET','other')['body'];
    ok(str_contains($otherSellerPage,'QA Barang Penjual Lain') && !str_contains($otherSellerPage,$ownName),'Other seller item isolation');
    $myProducts=request('r=product%2Fsubmit',[],'GET','member')['body'];
    ok(str_contains($myProducts,$ownName) && !str_contains($myProducts,'QA Barang Penjual Lain'),'My products ownership');
    ok(post('r=order&id='.$orderId,['action'=>'pay'],'member')['status']===303,'Pay simulated order');
    ok(str_contains(sellerOrderSection(request('r=seller%2Forders',[],'GET','member')['body'],$orderId),'Alamat pengujian lokal nomor 1'),'Paid seller order exposes shipping address');
    post('r=order&id='.$orderId,['action'=>'pay'],'member');
    ok((int)DB::value('SELECT stock FROM products WHERE id=?',[$productId])===3,'Repeated payment does not reduce stock');
    foreach (['Processing','Shipped','Completed'] as $status) post('r=admin%2Forders',['order_id'=>$orderId,'order_status'=>$status],'admin');
    ok(DB::value('SELECT order_status FROM orders WHERE id=?',[$orderId])==='Completed','Order fulfillment transitions');
    post('r=admin%2Forders',['order_id'=>$orderId,'order_status'=>'Cancelled'],'admin');
    ok(DB::value('SELECT order_status FROM orders WHERE id=?',[$orderId])==='Completed','Paid order cancellation blocked');
    post('r=cart',['product_id'=>$productId,'quantity'=>1,'action'=>'add'],'member');
    $checkout=request('r=checkout',[],'GET','member'); preg_match('/name="request_key" value="([a-f0-9]+)"/',$checkout['body'],$key);
    post('r=checkout',array_merge($checkoutData,['request_key'=>$key[1]]),'member');
    $cancelId=(int)DB::value('SELECT MAX(id) FROM orders WHERE user_id=?',[$member]);
    post('r=order&id='.$cancelId,['action'=>'cancel'],'member'); post('r=order&id='.$cancelId,['action'=>'cancel'],'member');
    ok((int)DB::value('SELECT stock FROM products WHERE id=?',[$productId])===3,'Cancellation returns stock exactly once');
    ok(post('r=admin%2Ffinance',['expense_date'=>date('Y-m-d'),'category'=>'Restok QA','description'=>'Pembelian stok pengujian','amount'=>40000,'product_id'=>$productId,'stock_quantity'=>4],'admin')['status']===303,'Record restock expense');
    ok((int)DB::value('SELECT stock FROM products WHERE id=?',[$productId])===7,'Restock updates stock');
    ok((int)DB::value('SELECT COUNT(*) FROM cash_expenses WHERE product_id=?',[$productId])===1,'Expense recorded');
    $response=post('r=donate&id='.$recipeId,['amount'=>25000,'message'=>'Donasi pengujian'],'member');
    preg_match('/name="request_key" value="([a-f0-9]+)"/',$response['body'],$donationKey);
    ok($response['status']===200 && isset($donationKey[1]),'Donation review step');
    ok(post('r=donate&id='.$recipeId,['action'=>'create','request_key'=>$donationKey[1]],'member')['status']===303,'Create donation');
    $donationId=(int)DB::value('SELECT MAX(id) FROM donations WHERE donor_user_id=?',[$member]);
    ok(DB::value('SELECT status FROM donations WHERE id=?',[$donationId])==='Pending','Donation starts pending');
    ok(request('r=donation%2Freceipt&id='.$donationId,[],'GET','other')['status']===404,'Donation privacy');
    ok(post('r=donation%2Fpayment&id='.$donationId,['action'=>'pay'],'member')['status']===303,'Simulate donation payment');
    ok(DB::value('SELECT status FROM donations WHERE id=?',[$donationId])==='Berhasil (Simulasi)','Donation explicitly simulated');
    ok(request('r=donation%2Freceipt&id='.$donationId,[],'GET','member')['status']===200,'Donation receipt');
    ok(request('r=admin%2Forders&id='.$orderId,[],'GET','admin')['status']===200,'Admin order details');
    ok(post('r=account',['action'=>'profile','username'=>'qa_member','email'=>'qa_member@example.test','bio'=>'Dapur pengujian integrasi.'],'member')['status']===303,'Update profile');
    ok(DB::value('SELECT bio FROM users WHERE id=?',[$member])==='Dapur pengujian integrasi.','Profile persisted');
    $authVersion=(int)DB::value('SELECT auth_version FROM users WHERE id=?',[$member]);
    $passwordChange=['action'=>'password','current_password'=>'incorrect','password'=>'QaSettings!2026','password_confirmation'=>'QaSettings!2026'];
    ok(post('r=settings',$passwordChange,'member')['status']===200 && (int)DB::value('SELECT auth_version FROM users WHERE id=?',[$member])===$authVersion,'Settings rejects incorrect current password');
    $passwordChange['current_password']='QaRecipe!2026';
    $response=post('r=settings',$passwordChange,'member');
    ok($response['status']===303 && str_contains($response['location'],'r=settings') && password_verify('QaSettings!2026',DB::value('SELECT password FROM users WHERE id=?',[$member])),'Password change through Settings');
    ok(request('r=dashboard',[],'GET','member')['status']===200 && (int)DB::value('SELECT auth_version FROM users WHERE id=?',[$member])===$authVersion+1,'Settings preserves current session and increments auth version');
    ok(post('r=notifications',[],'member')['status']===303,'Mark notifications read');
    ok(!(int)DB::value('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0',[$member]),'Only own notifications read');
    $imagePath=ROOT.'/tests/.runtime/valid.png';
    $image=imagecreatetruecolor(64,64); imagepng($image,$imagePath);
    $response=post('r=recipe%2Fcreate',$form+['foto'=>new CURLFile($imagePath,'image/png','test.png')],'member');
    ok($response['status']===303,'Upload valid image');
    $uploaded=DB::one('SELECT id,foto FROM resep WHERE creator_user_id=? ORDER BY id DESC LIMIT 1',[$member]);
    $savedPath=ROOT.'/static/uploads/'.$uploaded['foto'];
    ok(is_file($savedPath) && getimagesize($savedPath)[2]===IMAGETYPE_WEBP,'Upload reencoded as WebP');
    $badPath=ROOT.'/tests/.runtime/fake.png'; file_put_contents($badPath,'<?php echo "invalid";');
    $before=(int)DB::value('SELECT COUNT(*) FROM resep WHERE creator_user_id=?',[$member]);
    ok(post('r=recipe%2Fcreate',$form+['foto'=>new CURLFile($badPath,'image/png','fake.png')],'member')['status']===200,'Fake image rejected');
    ok((int)DB::value('SELECT COUNT(*) FROM resep WHERE creator_user_id=?',[$member])===$before,'Rejected image creates no recipe');
    ok(post('r=recipe%2Fdelete',['recipe_id'=>$uploaded['id']],'member')['status']===303,'Delete own recipe');
    if (is_file($savedPath)) unlink($savedPath);
    $form['nama_resep']='QA Resep Direvisi';
    ok(post('r=recipe%2Fedit&id='.$submitted,$form,'member')['status']===303,'Edit own recipe');
    ok(DB::value('SELECT moderation_status FROM resep WHERE id=?',[$submitted])==='Pending','Edited recipe reviewed again');
    post('r=admin%2Fmoderate',['recipe_id'=>$submitted,'action'=>'approve'],'admin');
    ok((int)DB::value("SELECT COUNT(*) FROM points_transactions WHERE user_id=? AND source_type='recipe_approval' AND source_id=?",[$member,$submitted])===1,'Reapproval does not duplicate points');
    $productForm=['name'=>'QA Produk Admin','description'=>'Deskripsi produk admin untuk pengujian.','category'=>'Bumbu','price'=>20000,'stock'=>2,'recipe_id'=>$recipeId];
    ok(post('r=admin%2Fproducts',$productForm,'admin')['status']===303,'Admin creates product');
    $adminProduct=(int)DB::value("SELECT MAX(id) FROM products WHERE name='QA Produk Admin'");
    ok(request('r=admin%2Fproducts&edit='.$adminProduct,[],'GET','admin')['status']===200,'Admin product editor');
    $productForm['price']=23000; $productForm['id']=$adminProduct;
    ok(post('r=admin%2Fproducts',$productForm,'admin')['status']===303,'Admin edits product');
    ok((int)DB::value('SELECT price FROM products WHERE id=?',[$adminProduct])===23000,'Product price persisted');
    post('r=admin%2Fproducts',['action'=>'toggle','id'=>$adminProduct],'admin');
    ok((int)DB::value('SELECT is_active FROM products WHERE id=?',[$adminProduct])===0,'Deactivate product');
    // Single-use reset, password hashing, and revocation of existing sessions.
    $resetToken=bin2hex(random_bytes(32)); DB::query('INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 30 MINUTE))',[$member,hash('sha256',$resetToken)]);
    $newPassword='QaChanged!2026';
    ok(post('r=reset-password&token='.$resetToken,['password'=>$newPassword,'password_confirmation'=>$newPassword],'guest')['status']===303,'Token password reset');
    ok(request('r=reset-password&token='.$resetToken)['status']===400,'Reset token single use');
    ok(request('r=account',[],'GET','member')['status']===303,'Password reset revokes old sessions');
    ok(password_verify($newPassword,DB::value('SELECT password FROM users WHERE id=?',[$member])),'Password stored hashed');
    echo "\n$checks checks passed.\n";
} catch (Throwable $error) { fwrite(STDERR,$error->getMessage()."\n"); exit(1); }
