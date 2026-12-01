<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database as DB;

final class AccountController extends Controller
{
    public function dashboard(): void
    {
        $user=$this->login();
        if ($user['role']==='admin') redirect('admin');
        $stats=[
            'recipes'=>(int)DB::value('SELECT COUNT(*) FROM resep WHERE creator_user_id=?',[$user['id']]),
            'saved'=>(int)DB::value('SELECT COUNT(*) FROM favorit WHERE user_id=?',[$user['id']]),
            'pending'=>(int)DB::value("SELECT COUNT(*) FROM resep WHERE creator_user_id=? AND moderation_status='Pending'",[$user['id']]),
        ];
        $recipes=DB::all('SELECT id,nama_resep,moderation_status,created_at FROM resep WHERE creator_user_id=? ORDER BY id DESC LIMIT 5',[$user['id']]);
        $this->view('account/dashboard',compact('stats','recipes'),'Dashboard');
    }

    public function index(): void
    {
        $user=$this->login(); $errors=[];
        if (is_post()) {
            try {
                if (input('action')==='password') {
                    $stored=DB::one('SELECT password FROM users WHERE id=?',[$user['id']]);
                    if (!password_verify(password_input('current_password'),$stored['password'])) throw new \InvalidArgumentException('Kata sandi saat ini tidak sesuai.');
                    $password=password_input('password'); validate_password($password);
                    if ($password!==password_input('password_confirmation')) throw new \InvalidArgumentException('Konfirmasi kata sandi tidak sesuai.');
                    DB::query('UPDATE users SET password=?,auth_version=auth_version+1 WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$user['id']]);
                    $_SESSION['auth_version']=(int)$user['auth_version']+1; session_regenerate_id(true);
                    flash('Kata sandi diperbarui. Sesi pada perangkat lain telah diakhiri.');
                } else {
                    $username=input('username'); $email=strtolower(input('email')); $bio=input('bio');
                    require_length($username,3,50,'Username');
                    if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>100 || mb_strlen($bio)>500) throw new \InvalidArgumentException('Periksa alamat email dan bio (maksimal 500 karakter).');
                    if (DB::one('SELECT id FROM users WHERE (username=? OR email=?) AND id<>?',[$username,$email,$user['id']])) throw new \InvalidArgumentException('Username atau email sudah digunakan.');
                    DB::query('UPDATE users SET username=?,email=?,bio=? WHERE id=?',[$username,$email,$bio,$user['id']]);
                    flash('Profil diperbarui.');
                }
                redirect(current_route()==='settings'?'settings':'account');
            } catch (\InvalidArgumentException $e) { $errors[]=$e->getMessage(); }
            catch (\PDOException $e) { if ($e->getCode()!=='23000') throw $e; $errors[]='Username atau email sudah digunakan.'; }
        }
        $stats=['recipes'=>(int)DB::value('SELECT COUNT(*) FROM resep WHERE creator_user_id=?',[$user['id']]),'saved'=>(int)DB::value('SELECT COUNT(*) FROM favorit WHERE user_id=?',[$user['id']]),'points'=>(int)DB::value('SELECT COALESCE(SUM(points_delta),0) FROM points_transactions WHERE user_id=?',[$user['id']])];
        $points=DB::all('SELECT p.*,p.points_delta AS points FROM points_transactions p WHERE user_id=? ORDER BY id DESC LIMIT 20',[$user['id']]);
        $this->view(current_route()==='settings'?'account/settings':'account/index',compact('errors','stats','points'),current_route()==='settings'?'Pengaturan':'Profil saya');
    }

    public function notifications(): void
    {
        $user=$this->login();
        if (is_post()) {
            DB::query('UPDATE notifications SET is_read=1 WHERE user_id=?',[$user['id']]);
            flash('Semua notifikasi telah dibaca.'); redirect('notifications');
        }
        $items=DB::all('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC,id DESC LIMIT 100',[$user['id']]);
        $this->view('account/notifications',compact('items'),'Notifikasi');
    }

    public function premium(): void
    {
        $user=$this->login();
        if (is_post()) {
            DB::query('UPDATE users SET is_premium=1 WHERE id=?',[$user['id']]);
            flash('Akses video premium demo diaktifkan. Tidak ada pembayaran uang sungguhan.'); redirect('account');
        }
        $this->view('account/premium',[],'Video premium');
    }
}



