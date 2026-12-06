<?php
declare(strict_types=1);
namespace App\Services;

final class Upload
{
    public static function video(string $field): ?string
    {
        $file=$_FILES[$field]??null;
        if (!$file || $file['error']===UPLOAD_ERR_NO_FILE) return null;
        if (is_array($file['error']) || $file['error']!==UPLOAD_ERR_OK || $file['size']>50*1024*1024 || !is_uploaded_file($file['tmp_name'])) throw new \InvalidArgumentException('Gunakan video MP4 atau WebM maksimal 50 MB.');
        $type=(new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext=['video/mp4'=>'mp4','video/webm'=>'webm'][$type]??null;
        if (!$ext) throw new \InvalidArgumentException('Format video harus MP4 atau WebM.');
        $name=bin2hex(random_bytes(16)).'.'.$ext;
        if (!is_dir(ROOT.'/static/videos')) mkdir(ROOT.'/static/videos',0775,true);
        if (!move_uploaded_file($file['tmp_name'],ROOT.'/static/videos/'.$name)) throw new \RuntimeException('Video tidak dapat disimpan.');
        return $name;
    }
    public static function image(string $field): ?string
    {
        $file = $_FILES[$field] ?? null;
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
        if (is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK || $file['size'] > 5 * 1024 * 1024) {
            throw new \InvalidArgumentException('Foto gagal diunggah. Gunakan JPG, PNG, atau WebP maksimal 5 MB.');
        }
        $type = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $types = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        if (!isset($types[$type]) || !($size = @getimagesize($file['tmp_name'])) || $size[0] * $size[1] > 25000000) {
            throw new \InvalidArgumentException('Gunakan foto JPG, PNG, atau WebP yang valid.');
        }
        // Re-encode menghapus payload tambahan dan metadata yang tidak diperlukan.
        $raw = file_get_contents($file['tmp_name']);
        $image = @imagecreatefromstring($raw);
        if (!$image) throw new \InvalidArgumentException('Foto tidak dapat dibaca.');
        $name = bin2hex(random_bytes(16)) . '.webp';
        $path = ROOT . '/static/uploads/' . $name;
        if (!imagewebp($image, $path, 85)) throw new \RuntimeException('Gagal menyimpan foto.');
        return $name;
    }
}
