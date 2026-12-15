<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Models\Recipe;
use App\Models\Shop;
use App\Services\Upload;

final class AdminController extends Controller
{
    public function index(): void
    {
        $this->admin();
        $stats=['recipes'=>(int)DB::value("SELECT COUNT(*) FROM resep WHERE moderation_status='Approved'"),'pending'=>(int)DB::value("SELECT COUNT(*) FROM resep WHERE moderation_status='Pending'"),'users'=>(int)DB::value('SELECT COUNT(*) FROM users'),'orders'=>(int)DB::value("SELECT COUNT(*) FROM orders WHERE order_status IN('Paid','Processing','Shipped')")];
        $recent=DB::all(Recipe::selection().' ORDER BY r.created_at DESC,r.id DESC LIMIT 6');
        $orders=DB::all('SELECT o.*,u.username FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.id DESC LIMIT 5');
        $this->view('admin/dashboard',compact('stats','recent','orders'),'Ringkasan');
    }

    public function recipes(): void
    {
        $this->admin(); $pending=current_route()==='admin/submissions'; $q=mb_substr(get('q'),0,100); $status=$pending?'Pending':get('status');
        $params=['%'.$q.'%']; $where='r.nama_resep LIKE ?';
        if (in_array($status,['Approved','Pending','Rejected'],true)) { $where.=' AND r.moderation_status=?'; $params[]=$status; }
        $recipes=DB::all(Recipe::selection().' WHERE '.$where.' ORDER BY r.created_at DESC,r.id DESC LIMIT 200',$params);
        $this->view('admin/recipes',compact('recipes','pending','q','status'),$pending?'Tinjauan resep':'Kelola resep');
    }

    public function moderate(): void
    {
        $this->admin(); $id=number('recipe_id'); $action=input('action'); $reason=input('reason');
        try {
            if (!in_array($action,['approve','reject'],true) || ($action==='reject' && ($reason==='' || mb_strlen($reason)>500))) throw new \InvalidArgumentException('Isi alasan penolakan maksimal 500 karakter.');
            DB::transaction(function() use($id,$action,$reason) {
                $recipe=DB::one("SELECT * FROM resep WHERE id=? AND moderation_status='Pending' FOR UPDATE",[$id]);
                if (!$recipe) throw new \InvalidArgumentException('Resep sudah ditinjau atau tidak ditemukan.');
                DB::query('UPDATE resep SET moderation_status=?,rejection_reason=?,reviewed_at=NOW() WHERE id=?',[$action==='approve'?'Approved':'Rejected',$action==='reject'?$reason:'',$id]);
                if ($recipe['creator_user_id']) {
                    if ($action==='approve') {
                        $points=max(0,(int)DB::value("SELECT setting_value FROM store_settings WHERE setting_key='recipe_approval_points'"));
                        if (!DB::one("SELECT id FROM points_transactions WHERE user_id=? AND source_type='recipe_approval' AND source_id=?",[$recipe['creator_user_id'],$id])) DB::query("INSERT INTO points_transactions(user_id,points_delta,description,source_type,source_id) VALUES(?,?,?,'recipe_approval',?)",[$recipe['creator_user_id'],$points,'Resep terbit: '.$recipe['nama_resep'],$id]);
                    }
                    notify((int)$recipe['creator_user_id'],$action==='approve'?'Resep Anda terbit':'Resep perlu diperbaiki',$recipe['nama_resep'].($action==='approve'?' telah disetujui.':' · '.$reason),$id);
                }
            }); flash('Hasil tinjauan disimpan.');
        } catch (\InvalidArgumentException $e) { flash($e->getMessage(),'danger'); }
        redirect('admin/submissions');
    }

    public function users(): void
    {
        $actor=$this->admin(); $q=mb_substr(get('q'),0,100);$errors=[];
        if (is_post()) try {
            $id=number('id');$role=input('role');$active=input('is_active')==='1'?1:0;$password=password_input();
            if (!in_array($role,['customer','seller','admin','pimpinan'],true)) throw new \InvalidArgumentException('Peran tidak valid.');
            if ($password!=='') validate_password($password);
            DB::transaction(function() use($id,$role,$active,$password,$actor) {
                $admins=DB::all("SELECT id FROM users WHERE role='admin' AND is_active=1 ORDER BY id FOR UPDATE");
                $old=DB::one('SELECT * FROM users WHERE id=? FOR UPDATE',[$id]);if (!$old) not_found();
                if ($id===(int)$actor['id'] && ($role!=='admin'||!$active)) throw new \InvalidArgumentException('Akun admin yang sedang digunakan harus tetap aktif sebagai admin.');
                if ($old['role']==='admin' && $old['is_active'] && count($admins)<2 && ($role!=='admin'||!$active)) throw new \InvalidArgumentException('Sistem membutuhkan minimal satu admin aktif.');
                if ($old['role']==='seller' && $role!=='seller' && DB::value("SELECT COUNT(*) FROM order_items i JOIN orders o ON o.id=i.order_id WHERE i.seller_user_id=? AND o.payment_status='Paid' AND i.fulfillment_status IN('Paid','Processing','Shipped')",[$id])) throw new \InvalidArgumentException('Selesaikan pesanan seller sebelum mengganti peran.');
                DB::query('UPDATE users SET role=?,is_active=?,auth_version=auth_version+1 WHERE id=?',[$role,$active,$id]);
                if ($password!=='') DB::query('UPDATE users SET password=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$id]);
                if ($role==='seller') DB::query('INSERT IGNORE INTO stores(user_id,name,slug,description) VALUES(?,?,?,?)',[$id,'Dapur '.$old['username'],'toko-'.$id,'Resep dan racikan bumbu dari dapur kami.']);
                if ($id===(int)$actor['id']) $_SESSION['auth_version']=(int)$old['auth_version']+1;
            });flash('Akun pengguna diperbarui.');redirect('admin/users');
        } catch (\InvalidArgumentException $e) {$errors[]=$e->getMessage();}
        $users=DB::all('SELECT id,username,email,role,is_active,created_at FROM users WHERE username LIKE ? OR email LIKE ? ORDER BY id DESC LIMIT 200',['%'.$q.'%','%'.$q.'%']);
        $this->view('admin/users',compact('users','q','errors'),'Pengguna');
    }

    public function products(): void
    {
        $user=$this->admin(); $errors=[]; $editId=number('edit',0,$_GET); $editing=$editId?DB::one('SELECT * FROM products WHERE id=?',[$editId]):null;
        if ($editId && !$editing) not_found();
        if (is_post()) {
            try {
                $id=number('id');
                if (input('action')==='toggle') { DB::query("UPDATE products SET is_active=1-is_active WHERE id=? AND moderation_status='Approved'",[$id]); flash('Status produk diperbarui.'); redirect('admin/products'); }
                $name=input('name'); $description=input('description'); $category=input('category'); $price=number('price'); $stock=number('stock');
                require_length($name,3,180,'Nama produk'); require_length($description,10,2000,'Deskripsi'); require_length($category,2,100,'Kategori');
                if ($price<1000 || $price>999999999 || $stock<0 || $stock>1000000) throw new \InvalidArgumentException('Periksa harga dan stok produk.');
                $old=$id?DB::one('SELECT * FROM products WHERE id=?',[$id]):null; if ($id && !$old) not_found();
                $owner=$old?(int)$old['owner_user_id']:number('owner_user_id');
                if (!DB::one("SELECT id FROM users WHERE id=? AND role='seller' AND is_active=1",[$owner])) throw new \InvalidArgumentException('Pilih seller aktif sebagai pemilik produk.');
                $image=Upload::image('image')??($old['image']??''); $recipeId=number('recipe_id');
                if ($recipeId && !DB::one('SELECT id FROM resep WHERE id=?',[$recipeId])) throw new \InvalidArgumentException('Resep terkait tidak ditemukan.');
                DB::transaction(function() use($id,$old,$user,$owner,$name,$description,$category,$price,$stock,$image,$recipeId) {
                    if ($old) DB::query('UPDATE products SET name=?,description=?,category=?,price=?,image=? WHERE id=?',[$name,$description,$category,$price,$image,$id]);
                    else {
                        DB::query('INSERT INTO products(owner_user_id,name,description,category,price,stock,image) VALUES(?,?,?,?,?,?,?)',[$owner,$name,$description,$category,$price,$stock,$image]); $id=(int)DB::connection()->lastInsertId();
                        if ($stock) DB::query("INSERT INTO stock_movements(product_id,movement_type,quantity,notes,created_by) VALUES(?,'initial',?,'Stok awal',?)",[$id,$stock,$user['id']]);
                    }
                    DB::query('DELETE FROM recipe_products WHERE product_id=?',[$id]); if ($recipeId) DB::query('INSERT INTO recipe_products(recipe_id,product_id) VALUES(?,?)',[$recipeId,$id]);
                }); flash('Produk disimpan.'); redirect('admin/products');
            } catch (\InvalidArgumentException $e) { $errors[]=$e->getMessage(); $editing=$_POST+($editing??[]); }
        }
        if ($editing === null && current_route() !== 'admin/products/create') {
            $products=DB::all('SELECT p.*,u.username AS seller FROM products p LEFT JOIN users u ON u.id=p.owner_user_id ORDER BY p.id DESC LIMIT 200');
            $this->view('admin/products',compact('products','errors'),'Kelola produk');
            return;
        }
        $recipes=DB::all("SELECT id,nama_resep FROM resep WHERE moderation_status='Approved' ORDER BY nama_resep");
        $selectedRecipe=$editing?(int)DB::value('SELECT recipe_id FROM recipe_products WHERE product_id=? LIMIT 1',[$editing['id']??0]):0;
        $sellers=DB::all("SELECT id,username FROM users WHERE role='seller' AND is_active=1 ORDER BY username");
        $this->view('admin/product-form',compact('editing','errors','recipes','selectedRecipe','sellers'),empty($editing['id'])?'Tambah produk':'Edit produk');
    }

    public function productSubmissions(): void
    {
        $user=$this->admin();
        if (is_post()) {
            try {
                $action=input('action'); $reason=input('reason'); $id=number('submission_id');
                if (!in_array($action,['approve','reject'],true) || ($action==='reject' && ($reason==='' || mb_strlen($reason)>500))) throw new \InvalidArgumentException('Isi alasan penolakan maksimal 500 karakter.');
                DB::transaction(function() use($action,$reason,$id,$user) {
                    $p=DB::one("SELECT * FROM products WHERE id=? AND moderation_status='Pending' FOR UPDATE",[$id]);if (!$p) throw new \InvalidArgumentException('Produk sudah ditinjau atau tidak ditemukan.');
                    if ($action==='approve'&&!DB::one("SELECT id FROM users WHERE id=? AND role='seller' AND is_active=1",[$p['owner_user_id']])) throw new \InvalidArgumentException('Pemilik produk bukan seller aktif.');
                    DB::query('UPDATE products SET moderation_status=?,rejection_reason=?,is_active=? WHERE id=?',[$action==='approve'?'Approved':'Rejected',$action==='reject'?$reason:'',$action==='approve'?1:0,$id]);
                    notify((int)$p['owner_user_id'],$action==='approve'?'Produk disetujui':'Produk ditolak',$p['name'].($action==='reject'?' · '.$reason:' kini tersedia di toko.'));
                }); flash('Hasil tinjauan produk disimpan.');
            } catch (\InvalidArgumentException $e) { flash($e->getMessage(),'danger'); }
            redirect('admin/product-submissions');
        }
        $submissions=DB::all("SELECT p.*,u.username FROM products p JOIN users u ON u.id=p.owner_user_id WHERE p.moderation_status='Pending' ORDER BY p.id");
        $this->view('admin/product-submissions',compact('submissions'),'Tinjauan produk');
    }

    public function orders(): void
    {
        $user=$this->admin(); $id=number('id',0,$_GET);
        if (is_post()) {
            $id=number('order_id'); $newStatus=input('order_status');
            try {
                if ($newStatus==='Cancelled') Shop::cancel($id,(int)$user['id'],true);
                else Shop::advance($id,$newStatus);
                flash('Status pesanan diperbarui.');
            } catch (\InvalidArgumentException $e) { flash($e->getMessage(),'danger'); }
            redirect('admin/orders',['id'=>$id]);
        }
        $status=get('status'); $params=[]; $where='';
        if (in_array($status,['Pending','Paid','Processing','Shipped','Completed','Cancelled'],true)) { $where=' WHERE o.order_status=?'; $params[]=$status; }
        $orders=DB::all('SELECT o.*,u.username FROM orders o JOIN users u ON u.id=o.user_id'.$where.' ORDER BY o.id DESC LIMIT 200',$params);
        $order=$id?DB::one('SELECT o.*,o.shipping_address AS address,u.username FROM orders o JOIN users u ON u.id=o.user_id WHERE o.id=?',[$id]):null; if ($id && !$order) not_found();
        $items=$order?DB::all('SELECT i.*,i.unit_price AS price,i.line_total AS subtotal FROM order_items i WHERE order_id=?',[$id]):[];
        $this->view('admin/orders',compact('orders','order','items','status'),'Pesanan');
    }

    public function finance(): void
    {
        $user=$this->admin(); $errors=[];
        if (is_post()) {
            try {
                $date=input('expense_date'); $category=input('category'); $description=input('description'); $amount=number('amount'); $productId=number('product_id'); $quantity=number('stock_quantity');
                $parsed=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);
                if (!$parsed || $parsed->format('Y-m-d')!==$date || $amount<1 || $amount>999999999999 || $quantity<0 || $quantity>1000000 || ($productId && !$quantity) || (!$productId && $quantity)) throw new \InvalidArgumentException('Periksa tanggal, nominal, dan jumlah stok.');
                require_length($category,2,100,'Kategori'); require_length($description,3,255,'Deskripsi');
                DB::transaction(function() use($date,$category,$description,$amount,$productId,$quantity,$user) {
                    if ($productId) { $p=DB::one('SELECT * FROM products WHERE id=? AND is_active=1 FOR UPDATE',[$productId]); if (!$p || (int)$p['stock']+$quantity>1000000) throw new \InvalidArgumentException('Produk tidak aktif atau stok melebihi batas.'); }
                    DB::query('INSERT INTO cash_expenses(expense_date,category,description,amount,product_id,stock_quantity,notes,created_by) VALUES(?,?,?,?,?,?,?,?)',[$date,$category,$description,$amount,$productId?:null,$quantity,'',$user['id']]); $expenseId=(int)DB::connection()->lastInsertId();
                    if ($productId) { DB::query('UPDATE products SET stock=stock+? WHERE id=?',[$quantity,$productId]); DB::query("INSERT INTO stock_movements(product_id,movement_type,quantity,notes,reference_type,reference_id,created_by) VALUES(?,'purchase',?,?,'expense',?,?)",[$productId,$quantity,$description,$expenseId,$user['id']]); }
                }); flash('Pengeluaran dicatat.'); redirect('admin/finance');
            } catch (\InvalidArgumentException $e) { $errors[]=$e->getMessage(); }
        }
        if (current_route()==='admin/finance/restock' || $errors) {
            $products=DB::all('SELECT id,name FROM products WHERE is_active=1 ORDER BY name');
            $this->view('admin/restock',compact('products','errors'),'Catat pengeluaran atau tambah stok');
            return;
        }
        $income=DB::value("SELECT COALESCE(SUM(total),0) FROM orders WHERE payment_status='Paid'"); $expense=DB::value('SELECT COALESCE(SUM(amount),0) FROM cash_expenses');
        $expenses=DB::all('SELECT e.*,p.name AS product_name FROM cash_expenses e LEFT JOIN products p ON p.id=e.product_id ORDER BY e.expense_date DESC,e.id DESC LIMIT 100');
        $movements=DB::all('SELECT s.*,p.name FROM stock_movements s JOIN products p ON p.id=s.product_id ORDER BY s.id DESC LIMIT 50');
        $this->view('admin/finance',compact('income','expense','expenses','errors','movements'),'Keuangan & stok');
    }
}

