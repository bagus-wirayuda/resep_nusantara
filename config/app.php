<?php
declare(strict_types=1);

$settings = [
    'name' => 'Resep Nusantara',
    'env' => getenv('APP_ENV') ?: 'local',
    'debug' => getenv('APP_DEBUG') === '1',
    'base_path' => getenv('APP_BASE_PATH') ?: null,
    'timezone' => 'Asia/Makassar',
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'name' => getenv('DB_NAME') ?: 'resep_db',
        'user' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASSWORD') ?: '',
    ],
    'mail_from' => getenv('MAIL_FROM') ?: '',
    'app_url' => getenv('APP_URL') ?: '',
];
$localFile=__DIR__.'/local.php';
if (is_file($localFile)) $settings=array_replace_recursive($settings, require $localFile);
// Environment proses tetap menang agar server/test dapat memilih database terpisah.
foreach (['DB_HOST'=>'host','DB_PORT'=>'port','DB_NAME'=>'name','DB_USER'=>'user','DB_PASSWORD'=>'password'] as $env=>$key) {
    if (($value=getenv($env))!==false) $settings['db'][$key]=$value;
}
foreach (['APP_ENV'=>'env','APP_BASE_PATH'=>'base_path','APP_URL'=>'app_url','MAIL_FROM'=>'mail_from'] as $env=>$key) {
    if (($value=getenv($env))!==false) $settings[$key]=$value;
}
if (($value=getenv('APP_DEBUG'))!==false) $settings['debug']=$value==='1';
return $settings;
