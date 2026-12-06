<?php
declare(strict_types=1);
namespace App\Models;

use App\Core\Database as DB;

final class Recipe
{
    public const CATEGORIES = ['Makanan Utama','Lauk & Sayur','Camilan','Kue Tradisional','Minuman Tradisional'];
    public const DIFFICULTIES = ['Mudah','Sedang','Sulit'];

    public static function selection(): string
    {
        return "SELECT r.*, COALESCE(u.username,'Dapur Nusantara') AS author,s.name AS store_name,s.slug AS store_slug,
        (SELECT COUNT(*) FROM favorit f WHERE f.resep_id=r.id) AS saves,
        (SELECT ROUND(AVG(rating),1) FROM recipe_ratings rr WHERE rr.recipe_id=r.id) AS rating,
        (SELECT COUNT(*) FROM recipe_ratings rr WHERE rr.recipe_id=r.id) AS rating_count
        FROM resep r LEFT JOIN users u ON u.id=r.creator_user_id LEFT JOIN stores s ON s.user_id=u.id";
    }

    public static function find(int $id): ?array { return DB::one(self::selection() . ' WHERE r.id=?', [$id]); }

    public static function catalog(array $filters, int $page = 1, ?int $favoritesFor = null): array
    {
        $where = ["r.moderation_status='Approved'"];
        $params = [];
        if (!empty($filters['q'])) {
            $where[] = '(r.nama_resep LIKE ? OR r.bahan LIKE ? OR r.asal_daerah LIKE ?)';
            $term = '%' . str_replace(['!','%','_'],['!!','!%','!_'],$filters['q']) . '%';
            $where[count($where)-1] = "(r.nama_resep LIKE ? ESCAPE '!' OR r.bahan LIKE ? ESCAPE '!' OR r.asal_daerah LIKE ? ESCAPE '!')";
            array_push($params,$term,$term,$term);
        }
        if (!empty($filters['kategori'])) { $where[]='r.kategori=?'; $params[]=$filters['kategori']; }
        if (!empty($filters['daerah'])) { $where[]='r.asal_daerah=?'; $params[]=$filters['daerah']; }
        if (!empty($filters['waktu'])) { $where[]='r.waktu_memasak<=?'; $params[]=min(240,max(1,(int)$filters['waktu'])); }
        if ($favoritesFor) { $where[]='EXISTS(SELECT 1 FROM favorit f WHERE f.resep_id=r.id AND f.user_id=?)'; $params[]=$favoritesFor; }
        $clause = implode(' AND ', $where);
        $total = (int)DB::value('SELECT COUNT(*) FROM resep r WHERE ' . $clause, $params);
        $pages = max(1,(int)ceil($total/9));
        $page = max(1,min($page,$pages));
        $order = match($filters['sort'] ?? '') {'popular'=>'saves DESC, r.id DESC','quick'=>'r.waktu_memasak ASC, r.id DESC',default=>'r.created_at DESC,r.id DESC'};
        $items = DB::all(self::selection() . ' WHERE ' . $clause . ' ORDER BY ' . $order . ' LIMIT 9 OFFSET ' . (($page-1)*9), $params);
        return compact('items','total','pages','page');
    }

    public static function savedIds(int $userId): array { return array_map('intval',array_column(DB::all('SELECT resep_id FROM favorit WHERE user_id=?',[$userId]),'resep_id')); }
    public static function regions(): array { return array_column(DB::all("SELECT DISTINCT asal_daerah FROM resep WHERE moderation_status='Approved' ORDER BY asal_daerah"),'asal_daerah'); }

    public static function validated(): array
    {
        $name=input('nama_resep'); $description=input('deskripsi'); $category=input('kategori');
        $region=input('asal_daerah'); $ingredients=input('bahan'); $steps=input('langkah');
        $minutes=number('waktu_memasak'); $servings=number('porsi'); $difficulty=input('tingkat_kesulitan');
        require_length($name,3,160,'Nama resep'); require_length($description,10,600,'Deskripsi');
        require_length($region,2,100,'Asal daerah'); require_length($ingredients,10,15000,'Bahan'); require_length($steps,10,25000,'Langkah');
        if (!in_array($category,self::CATEGORIES,true) || !in_array($difficulty,self::DIFFICULTIES,true) || $minutes<1 || $minutes>1440 || $servings<1 || $servings>100) {
            throw new \InvalidArgumentException('Periksa kategori, tingkat kesulitan, waktu, dan jumlah porsi.');
        }
        $video=input('video_url');
        if ($video !== '' && !self::youtubeId($video)) throw new \InvalidArgumentException('Gunakan tautan video YouTube yang valid.');
        return ['nama_resep'=>$name,'deskripsi'=>$description,'kategori'=>$category,'asal_daerah'=>$region,'bahan'=>$ingredients,'langkah'=>$steps,'waktu_memasak'=>$minutes,'porsi'=>$servings,'tingkat_kesulitan'=>$difficulty,'video_url'=>$video];
    }

    public static function youtubeId(string $url): ?string
    {
        $host = strtolower(parse_url($url, PHP_URL_HOST) ?: '');
        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $id = null;
        if ($host === 'youtu.be') $id = ltrim($path,'/');
        elseif (in_array($host,['youtube.com','www.youtube.com','m.youtube.com'],true)) {
            parse_str(parse_url($url,PHP_URL_QUERY) ?: '',$q);
            $id = $q['v'] ?? (preg_match('~^/(?:embed|shorts)/([^/]+)~',$path,$m) ? $m[1] : null);
        }
        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D',$id) ? $id : null;
    }
}
