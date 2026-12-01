<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database as DB;
use App\Models\Recipe;

final class DonationController extends Controller
{
    public function form(): void
    {
        $user=$this->login(); $errors=[]; $confirm=false;
        $id=number('id',0,$_GET); $recipe=Recipe::find($id);
        if (!$recipe || $recipe['moderation_status']!=='Approved') not_found();
        if (is_post()) {
            try {
                if (input('action')==='create') {
                    $draft=$_SESSION['donation_draft']??[];
                    if (($draft['user_id']??null)!==(int)$user['id'] || ($draft['recipe_id']??null)!==$id || !hash_equals($draft['key']??'',input('request_key'))) throw new \InvalidArgumentException('Ringkasan donasi kedaluwarsa. Isi kembali nominal.');
                    $existing=DB::one('SELECT id FROM donations WHERE request_key=? AND donor_user_id=?',[$draft['key'],$user['id']]);
                    if ($existing) redirect('donation/payment',['id'=>$existing['id']]);
                    $code='DNS-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
                    DB::query("INSERT INTO donations(transaction_code,donor_user_id,recipe_id,recipe_name,recipe_creator_user_id,purpose,amount,orphanage_amount,message,request_key,status,payment_method) VALUES(?,?,?,?,?,'orphanage',?,?,?,?,'Pending','QRIS (Simulasi)')",[$code,$user['id'],$id,$recipe['nama_resep'],$recipe['creator_user_id'],$draft['amount'],$draft['amount'],$draft['message'],$draft['key']]);
                    $donationId=(int)DB::connection()->lastInsertId(); unset($_SESSION['donation_draft']);
                    redirect('donation/payment',['id'=>$donationId]);
                }
                $amount=number('amount'); $message=input('message');
                if ($amount<5000 || $amount>100000000) throw new \InvalidArgumentException('Nominal donasi antara Rp5.000 dan Rp100.000.000.');
                if (mb_strlen($message)>500) throw new \InvalidArgumentException('Pesan maksimal 500 karakter.');
                $_SESSION['donation_draft']=['user_id'=>(int)$user['id'],'recipe_id'=>$id,'amount'=>$amount,'message'=>$message,'key'=>bin2hex(random_bytes(32))];
                $confirm=true;
            } catch (\InvalidArgumentException $e) { $errors[]=$e->getMessage(); }
        }
        $draft=$_SESSION['donation_draft']??[];
        $this->view('donations/form',compact('recipe','errors','confirm','draft'),'Berbagi kebaikan');
    }

    public function payment(): void
    {
        $user=$this->login(); $id=number('id',0,$_GET);
        $donation=DB::one('SELECT * FROM donations WHERE id=? AND donor_user_id=?',[$id,$user['id']]);
        if (!$donation) not_found();
        if (is_post()) {
            if (input('action')==='cancel') DB::query("UPDATE donations SET status='Cancelled' WHERE id=? AND donor_user_id=? AND status='Pending'",[$id,$user['id']]);
            elseif (input('action')==='pay') DB::query("UPDATE donations SET status='Berhasil (Simulasi)',paid_at=NOW() WHERE id=? AND donor_user_id=? AND status='Pending'",[$id,$user['id']]);
            redirect('donation/receipt',['id'=>$id]);
        }
        if ($donation['status']!=='Pending') redirect('donation/receipt',['id'=>$id]);
        $this->view('donations/receipt',compact('donation')+['payment'=>true],'Konfirmasi donasi');
    }

    public function receipt(): void
    {
        $user=$this->login();
        $donation=DB::one('SELECT * FROM donations WHERE id=? AND donor_user_id=?',[number('id',0,$_GET),$user['id']]);
        if (!$donation) not_found();
        $this->view('donations/receipt',compact('donation')+['payment'=>false],'Bukti donasi');
    }

    public function history(): void
    {
        $user=$this->login();
        $donations=DB::all('SELECT * FROM donations WHERE donor_user_id=? ORDER BY id DESC',[$user['id']]);
        $this->view('donations/history',compact('donations'),'Riwayat donasi');
    }

    public function incoming(): void
    {
        $user=$this->login();
        $donations=DB::all("SELECT d.*,u.username AS donor FROM donations d JOIN users u ON u.id=d.donor_user_id WHERE d.recipe_creator_user_id=? AND d.creator_amount>0 AND d.status IN('Berhasil (Simulasi)','Berhasil (Simulasi QRIS)') ORDER BY d.id DESC",[$user['id']]);
        $total=DB::value("SELECT COALESCE(SUM(creator_amount),0) FROM donations WHERE recipe_creator_user_id=? AND status IN('Berhasil (Simulasi)','Berhasil (Simulasi QRIS)')",[$user['id']]);
        $this->view('donations/incoming',compact('donations','total'),'Dukungan untuk resep saya');
    }
}
