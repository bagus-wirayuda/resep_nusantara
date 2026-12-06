<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\HttpException;

final class AuthController extends Controller
{
    private function throttle(string $identifier): string
    {
        $key=hash('sha256',strtolower($identifier).'|'.($_SERVER['REMOTE_ADDR']??'local'));
        $attempts=(int)DB::value('SELECT COUNT(*) FROM login_attempts WHERE identifier_hash=? AND created_at>DATE_SUB(NOW(),INTERVAL 15 MINUTE)',[$key]);
        if ($attempts>=8) throw new HttpException(429,'Terlalu banyak percobaan. Coba lagi dalam 15 menit.');
        DB::query('DELETE FROM login_attempts WHERE created_at<DATE_SUB(NOW(),INTERVAL 1 DAY)');
        return $key;
    }

    public function loginForm(): void
    {
        if ($active=current_user()) redirect(role_home($active['role']));
        $errors=[];
        if (is_post()) {
            $identifier=input('identifier'); $password=password_input('password');
            $key=$this->throttle($identifier);
            $user=DB::one('SELECT * FROM users WHERE username=? OR email=? LIMIT 1',[$identifier,$identifier]);
            $valid=password_verify($password,$user['password']??'$2y$10$123456789012345678901u1Qd3nEtxo/48pO5PN5.KbL3mlQYyZzP2');
            if ($user && $valid && $user['is_active']) {
                session_regenerate_id(true);
                $_SESSION['user_id']=$user['id']; $_SESSION['auth_version']=$user['auth_version'];
                DB::query('DELETE FROM login_attempts WHERE identifier_hash=?',[$key]);
                if (password_needs_rehash($user['password'],PASSWORD_DEFAULT)) DB::query('UPDATE users SET password=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$user['id']]);
                $intended=$_SESSION['intended']??''; unset($_SESSION['intended']);
                redirect(in_array($intended,['account','settings','favorites','my-recipes','cart','orders','seller/orders'],true) && can_route($intended,$user['role'])?$intended:role_home($user['role']));
            }
            DB::query('INSERT INTO login_attempts(identifier_hash) VALUES(?)',[$key]);
            $errors[]='Username, email, atau kata sandi tidak sesuai.';
        }
        $mode='login'; $this->view('auth/form',compact('errors','mode'),'Masuk');
    }

    public function register(): void
    {
        if (current_user()) redirect('account');
        $errors=[];
        if (is_post()) {
            try {
                $username=input('username'); $email=strtolower(input('email')); $password=password_input('password');
                require_length($username,3,50,'Username');
                if (!preg_match('/^[\p{L}\p{N}_. -]+$/uD',$username)) throw new \InvalidArgumentException('Username hanya boleh berisi huruf, angka, spasi, titik, dan garis bawah.');
                if (!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>100) throw new \InvalidArgumentException('Alamat email tidak valid.');
                validate_password($password);
                if ($password!==password_input('password_confirmation')) throw new \InvalidArgumentException('Konfirmasi kata sandi tidak sesuai.');
                if (DB::one('SELECT id FROM users WHERE username=? OR email=?',[$username,$email])) throw new \InvalidArgumentException('Username atau email sudah digunakan.');
                $role=input('role','customer');
                if (!in_array($role,['customer','seller'],true)) throw new \InvalidArgumentException('Pilih Customer atau Seller.');
                DB::transaction(function() use($username,$email,$password,$role) {
                    DB::query('INSERT INTO users(username,email,password,role) VALUES(?,?,?,?)',[$username,$email,password_hash($password,PASSWORD_DEFAULT),$role]);
                    if ($role==='seller') { $id=(int)DB::connection()->lastInsertId();DB::query('INSERT INTO stores(user_id,name,slug,description) VALUES(?,?,?,?)',[$id,'Dapur '.$username,'toko-'.$id,'Resep dan racikan bumbu dari dapur kami.']); }
                });
                flash('Akun berhasil dibuat. Silakan masuk.'); redirect('login');
            } catch (\InvalidArgumentException $e) { $errors[]=$e->getMessage(); }
            catch (\PDOException $e) { if ($e->getCode()!=='23000') throw $e; $errors[]='Username atau email sudah digunakan.'; }
        }
        $mode='register'; $this->view('auth/form',compact('errors','mode'),'Buat akun');
    }

    public function logout(): void
    {
        $_SESSION=[]; session_regenerate_id(true); redirect('login');
    }

    public function forgot(): void
    {
        $errors=[]; $mode='forgot';
        if (is_post()) {
            $email=strtolower(input('email')); $key=$this->throttle($email);
            DB::query('INSERT INTO login_attempts(identifier_hash) VALUES(?)',[$key]);
            $user=DB::one('SELECT id FROM users WHERE email=?',[$email]);
            if ($user && config('mail_from')) {
                $token=bin2hex(random_bytes(32));
                DB::query('DELETE FROM password_resets WHERE user_id=?',[$user['id']]);
                DB::query('INSERT INTO password_resets(user_id,token_hash,expires_at) VALUES(?,?,DATE_ADD(NOW(),INTERVAL 30 MINUTE))',[$user['id'],hash('sha256',$token)]);
                // APP_URL wajib berasal dari konfigurasi; Host header tidak dipakai dalam email.
                $origin=rtrim(config('app_url')?:'', '/');
                if ($origin && filter_var($origin,FILTER_VALIDATE_URL)) {
                    @mail($email,'Atur ulang kata sandi Resep Nusantara',"Buka tautan berikut dalam 30 menit:\n".$origin.'/index.php?r=reset-password&token='.$token,"From: ".config('mail_from'));
                }
            }
            flash(config('mail_from')?'Jika email terdaftar, tautan pemulihan akan dikirim.':'Pemulihan email belum tersedia. Hubungi pengelola untuk mendapatkan tautan pemulihan.','info');
            redirect('forgot-password');
        }
        $this->view('auth/form',compact('errors','mode'),'Pulihkan akun');
    }

    public function reset(): void
    {
        $token=get('token'); $errors=[]; $mode='reset';
        $reset=preg_match('/^[a-f0-9]{64}$/D',$token) ? DB::one('SELECT * FROM password_resets WHERE token_hash=? AND expires_at>NOW()',[hash('sha256',$token)]) : null;
        if (!$reset) throw new HttpException(400,'Tautan pemulihan tidak valid atau sudah kedaluwarsa.');
        if (is_post()) {
            try {
                $password=password_input('password'); validate_password($password);
                if ($password!==password_input('password_confirmation')) throw new \InvalidArgumentException('Konfirmasi kata sandi tidak sesuai.');
                DB::transaction(function() use($reset,$password,$token) {
                    $locked=DB::one('SELECT * FROM password_resets WHERE token_hash=? AND expires_at>NOW() FOR UPDATE',[hash('sha256',$token)]);
                    if (!$locked) throw new \InvalidArgumentException('Tautan pemulihan sudah digunakan.');
                    DB::query('UPDATE users SET password=?,auth_version=auth_version+1 WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$reset['user_id']]);
                    DB::query('DELETE FROM password_resets WHERE user_id=?',[$reset['user_id']]);
                });
                unset($_SESSION['user_id']); flash('Kata sandi diperbarui. Silakan masuk.'); redirect('login');
            } catch (\InvalidArgumentException $e) { $errors[]=$e->getMessage(); }
        }
        $this->view('auth/form',compact('errors','mode','token'),'Kata sandi baru');
    }
}


