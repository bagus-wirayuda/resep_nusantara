<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\HttpException;
use App\Models\Recipe;
use App\Services\Upload;

final class RecipeController extends Controller
{
    public function index(): void
    {
        $filters=['q'=>mb_substr(get('q'),0,100),'kategori'=>get('kategori'),'daerah'=>get('daerah'),'waktu'=>get('waktu'),'sort'=>get('sort','latest')];
        $data=Recipe::catalog($filters,number('page',1,$_GET));
        $user=current_user();
        $data += ['filters'=>$filters,'regions'=>Recipe::regions(),'savedIds'=>$user ? Recipe::savedIds((int)$user['id']) : [],'isFavorites'=>false];
        $data['featured']=DB::one(Recipe::selection() . " WHERE r.moderation_status='Approved' ORDER BY saves DESC,r.id ASC LIMIT 1");
        $data['recipeCount']=(int)DB::value("SELECT COUNT(*) FROM resep WHERE moderation_status='Approved'");
        $this->view('recipes/index',$data,'Cerita rasa, dari dapur Nusantara');
    }

    public function favorites(): void
    {
        $user=$this->login();
        $filters=['q'=>get('q'),'sort'=>get('sort','latest')];
        $data=Recipe::catalog($filters,number('page',1,$_GET),(int)$user['id']);
        $this->view('recipes/index',$data+['filters'=>$filters,'savedIds'=>Recipe::savedIds((int)$user['id']),'isFavorites'=>true,'regions'=>[]],'Resep tersimpan');
    }

    public function show(): void
    {
        $recipe=Recipe::find(number('id',0,$_GET));
        $user=current_user();
        if (!$recipe || ($recipe['moderation_status']!=='Approved' && (!$user || ($user['role']!=='admin' && (int)$recipe['creator_user_id']!==(int)$user['id'])))) not_found();
        $comments=DB::all('SELECT k.*,u.username,pu.username AS reply_to FROM komentar k JOIN users u ON u.id=k.user_id LEFT JOIN komentar pk ON pk.id=k.parent_id AND pk.resep_id=k.resep_id LEFT JOIN users pu ON pu.id=pk.user_id WHERE k.resep_id=? ORDER BY k.created_at,k.id',[$recipe['id']]);
        $related=DB::all(Recipe::selection()." WHERE r.moderation_status='Approved' AND r.id<>? ORDER BY (r.kategori=?) DESC,r.id DESC LIMIT 3",[$recipe['id'],$recipe['kategori']]);
        $saved=$user && in_array((int)$recipe['id'],Recipe::savedIds((int)$user['id']),true);
        $myRating=$user ? (int)DB::value('SELECT rating FROM recipe_ratings WHERE user_id=? AND recipe_id=?',[$user['id'],$recipe['id']]) : 0;
        $products=DB::all('SELECT p.*,s.name AS store_name,s.slug AS store_slug FROM products p JOIN recipe_products rp ON rp.product_id=p.id JOIN stores s ON s.user_id=p.owner_user_id JOIN users u ON u.id=s.user_id WHERE rp.recipe_id=? AND p.is_active=1 AND p.moderation_status=\'Approved\' AND s.is_open=1 AND u.is_active=1 AND u.role=\'seller\' ORDER BY (p.owner_user_id=?) DESC,(p.stock>0) DESC,p.id DESC LIMIT 6',[$recipe['id'],$recipe['creator_user_id']]);
        $this->view('recipes/show',compact('recipe','comments','related','saved','myRating','products'),$recipe['nama_resep']);
    }

    public function favorite(): void
    {
        $user=$this->login(); $id=number('recipe_id',number('id',0,$_GET));
        $recipe=Recipe::find($id);
        if (!$recipe || $recipe['moderation_status']!=='Approved') not_found();
        if (input('action')==='remove') DB::query('DELETE FROM favorit WHERE user_id=? AND resep_id=?',[$user['id'],$id]);
        else DB::query('INSERT IGNORE INTO favorit(user_id,resep_id) VALUES(?,?)',[$user['id'],$id]);
        $return=input('return','recipe');
        flash(input('action')==='remove' ? 'Resep dihapus dari simpanan.' : 'Resep disimpan.');
        redirect(in_array($return,['home','favorites'],true)?$return:'recipe',$return==='recipe'?['id'=>$id]:[]);
    }

    public function comment(): void
    {
        $user=$this->login(); $id=number('recipe_id'); $recipe=Recipe::find($id);
        if (!$recipe || $recipe['moderation_status']!=='Approved') not_found();
        try {
            if (input('action')==='delete') {
                $commentId=number('comment_id');
                $existing=DB::one('SELECT * FROM komentar WHERE id=? AND resep_id=?',[$commentId,$id]);
                if (!$existing || ((int)$existing['user_id']!==(int)$user['id'] && $user['role']!=='admin')) throw new HttpException(403,'Komentar ini bukan milik Anda.');
                DB::transaction(function() use($commentId,$id) {
                    DB::query('UPDATE komentar SET parent_id=NULL WHERE parent_id=? AND resep_id=?',[$commentId,$id]);
                    DB::query('DELETE FROM komentar WHERE id=?',[$commentId]);
                });
                flash('Komentar dihapus.');
            } else {
                $text=input('comment'); require_length($text,1,1000,'Komentar');
                $parentId=number('parent_id');
                $parent=$parentId ? DB::one('SELECT * FROM komentar WHERE id=? AND resep_id=?',[$parentId,$id]) : null;
                if ($parentId && !$parent) throw new \InvalidArgumentException('Komentar balasan tidak ditemukan.');
                DB::transaction(function() use($user,$id,$recipe,$text,$parent) {
                    DB::query('INSERT INTO komentar(resep_id,user_id,parent_id,komentar) VALUES(?,?,?,?)',[$id,$user['id'],$parent['id']??null,$text]);
                    $recipients=array_unique(array_filter([(int)($parent['user_id']??0),(int)$recipe['creator_user_id']]));
                    foreach ($recipients as $recipient) if ($recipient !== (int)$user['id']) notify($recipient,'Komentar baru',$user['username'].' mengomentari '.$recipe['nama_resep'].'.',$id);
                });
                flash('Komentar terkirim.');
            }
        } catch (\InvalidArgumentException $e) { flash($e->getMessage(),'danger'); }
        redirect('recipe',['id'=>$id]);
    }

    public function rate(): void
    {
        $user=$this->login(); $id=number('recipe_id'); $rating=number('rating');
        $recipe=Recipe::find($id);
        if (!$recipe || $recipe['moderation_status']!=='Approved') not_found();
        if ($rating<1 || $rating>5) throw new HttpException(422,'Nilai harus antara 1 dan 5.');
        DB::query('INSERT INTO recipe_ratings(user_id,recipe_id,rating) VALUES(?,?,?) ON DUPLICATE KEY UPDATE rating=?',[$user['id'],$id,$rating,$rating]);
        flash('Terima kasih, penilaian Anda tersimpan.'); redirect('recipe',['id'=>$id]);
    }

    public function form(): void
    {
        $user=$this->login(); $id=number('id',0,$_GET); $recipe=$id ? Recipe::find($id) : null;
        if ($id && !$recipe) not_found();
        if ($recipe && $user['role']!=='admin' && (int)$recipe['creator_user_id']!==(int)$user['id']) throw new HttpException(403,'Resep ini bukan milik Anda.');
        $errors=[];
        if (is_post()) {
            try {
                $data=Recipe::validated(); $photo=Upload::image('foto');
                $data['foto']=$photo ?? ($recipe['foto']??'');
                $data['video_file']=Upload::video('video')??($recipe['video_file']??'');
                $data['moderation_status']=$user['role']==='admin'?'Approved':'Pending';
                $data['is_premium']=0;
                if ($recipe) {
                    $sets=implode(',',array_map(fn($key)=>"`$key`=?",array_keys($data)));
                    DB::query('UPDATE resep SET '.$sets.",rejection_reason='' WHERE id=?",[...array_values($data),$id]);
                } else {
                    $data['creator_user_id']=$user['id'];
                    DB::query('INSERT INTO resep(`'.implode('`,`',array_keys($data)).'`) VALUES('.implode(',',array_fill(0,count($data),'?')).')',array_values($data));
                    $id=(int)DB::connection()->lastInsertId();
                }
                flash($user['role']==='admin'?'Resep berhasil diterbitkan.':'Resep dikirim untuk ditinjau.');
                redirect($user['role']==='admin'?'admin/recipes':'my-recipes');
            } catch (\InvalidArgumentException $e) { $errors[]=$e->getMessage(); $recipe=$_POST+($recipe??[]); }
        }
        $this->view('recipes/form',compact('recipe','errors'),$id?'Edit resep':'Bagikan resep');
    }

    public function mine(): void
    {
        $user=$this->login();
        $recipes=DB::all(Recipe::selection().' WHERE r.creator_user_id=? ORDER BY r.created_at DESC,r.id DESC',[$user['id']]);
        $this->view('account/recipes',compact('recipes'),'Dapur saya');
    }

    public function delete(): void
    {
        $user=$this->login(); $id=number('recipe_id',number('id',0,$_GET)); $recipe=Recipe::find($id);
        if (!$recipe) not_found();
        if ($user['role']!=='admin' && (int)$recipe['creator_user_id']!==(int)$user['id']) throw new HttpException(403,'Resep ini bukan milik Anda.');
        DB::query('DELETE FROM resep WHERE id=?',[$id]); flash('Resep dihapus.');
        redirect($user['role']==='admin'?'admin/recipes':'my-recipes');
    }
}
