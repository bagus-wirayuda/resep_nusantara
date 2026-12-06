<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404);exit; }
require dirname(__DIR__).'/app/bootstrap.php';
use App\Core\Database as DB;
if (!in_array('--apply',$argv,true)) exit("Jalankan --apply untuk backup dan migrasi marketplace; --demo-accounts menyiapkan akun pengujian sederhana.\n");
$dir=ROOT.'/storage/backups/marketplace-'.date('Ymd-His');mkdir($dir,0775,true);
$out=fopen($dir.'/database.sql','wb');fwrite($out,"SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");
foreach (DB::all('SHOW TABLES') as $row) {
    $table=reset($row);$quoted='`'.str_replace('`','``',$table).'`';
    $create=DB::one('SHOW CREATE TABLE '.$quoted);fwrite($out,"DROP TABLE IF EXISTS $quoted;\n".$create['Create Table'].";\n");
    foreach (DB::all('SELECT * FROM '.$quoted) as $record) fwrite($out,'INSERT INTO '.$quoted.' (`'.implode('`,`',array_keys($record)).'`) VALUES('.implode(',',array_map(fn($v)=>$v===null?'NULL':DB::connection()->quote((string)$v),array_values($record))).");\n");
}
fwrite($out,"SET FOREIGN_KEY_CHECKS=1;\n");fclose($out);
require ROOT.'/database/marketplace.php';
if (in_array('--demo-accounts',$argv,true) && !DB::one("SELECT version FROM app_migrations WHERE version='20261206_simple_accounts'")) {
 DB::transaction(function() {
    $users=DB::all('SELECT id,username,role FROM users ORDER BY id');$counts=[];
    foreach ($users as $u) DB::query('UPDATE users SET username=? WHERE id=?',['rn_migrated_'.$u['id'],$u['id']]);
    foreach ($users as $u) {
        $role=in_array($u['role'],['customer','seller','admin','pimpinan'],true)?$u['role']:'customer';
        $n=($counts[$role]??0)+1;$counts[$role]=$n;$name=$role.($n>1?$n:'');
        DB::query('UPDATE users SET username=?,role=?,password=?,auth_version=auth_version+1 WHERE id=?',[$name,$role,password_hash($role.'123',PASSWORD_DEFAULT),$u['id']]);
    }
    foreach (['customer','seller','admin','pimpinan'] as $role) if (empty($counts[$role])) DB::query('INSERT INTO users(username,email,password,role) VALUES(?,?,?,?)',[$role,$role.'@nusantara.test',password_hash($role.'123',PASSWORD_DEFAULT),$role]);
    for ($i=2;$i<=5;$i++) if (!DB::one('SELECT id FROM users WHERE username=?',['customer'.$i])) DB::query('INSERT INTO users(username,email,password,role) VALUES(?,?,?,?)',['customer'.$i,'customer'.$i.'@nusantara.test',password_hash('customer123',PASSWORD_DEFAULT),'customer']);
    DB::query("INSERT INTO app_migrations(version) VALUES('20261206_simple_accounts')");
 });
}
$seller=(int)DB::value("SELECT id FROM users WHERE role='seller' ORDER BY id LIMIT 1");
if ($seller) DB::query("UPDATE products p LEFT JOIN users u ON u.id=p.owner_user_id SET p.owner_user_id=? WHERE u.id IS NULL OR u.role<>'seller'",[$seller]);
$names=['Dapur Pusaka','Rempah Ranah Minang','Pawon Pertiwi','Warisan Sulawesi','Dapur Bali Asli','Racik Jawa','Rasa Borneo','Selera Maluku','Rempah Aceh','Dapur Serumpun'];
foreach (DB::all("SELECT id,username FROM users WHERE role='seller' ORDER BY id") as $i=>$u) DB::query('INSERT IGNORE INTO stores(user_id,name,slug,description,city) VALUES(?,?,?,?,?)',[$u['id'],$names[$i%count($names)],'toko-'.$u['id'],'Racikan bumbu pilihan dan resep rumahan dari dapur kami.','Indonesia']);
echo "Backup: $dir\nMarketplace siap.\n";
foreach (DB::all('SELECT username,role FROM users ORDER BY role,id') as $u) echo $u['username'].' | '.$u['role']."\n";
