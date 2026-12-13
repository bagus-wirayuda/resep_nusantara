<?php
$route = current_route();
$role = $user['role'] ?? '';
$auth = !$user;
$home = role_home($role);
$onHome = $route === $home;
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#143b32"><meta name="description" content="Resep, cerita dapur, dan racikan bumbu pilihan Indonesia."><title><?= e($pageTitle) ?> · Resep Nusantara</title><link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml"><link rel="stylesheet" href="<?= e(asset('css/marketplace.css')) ?>?v=<?= filemtime(ROOT.'/static/css/marketplace.css') ?>"><link rel="stylesheet" href="<?= e(asset('css/nusantara.css')) ?>?v=<?= filemtime(ROOT.'/static/css/nusantara.css') ?>"><?php if (!$auth): ?><link rel="stylesheet" href="<?= e(asset('css/workspace.css')) ?>?v=<?= filemtime(ROOT.'/static/css/workspace.css') ?>"><?php endif; ?><script src="<?= e(asset('js/app.js')) ?>?v=<?= filemtime(ROOT.'/static/js/app.js') ?>" defer></script></head>
<body class="<?= $auth?'auth-page':'app-page' ?><?= !$auth ? ' workspace-theme' : '' ?><?= in_array($route,['admin','leader'],true) ? ' workspace-overview' : '' ?>"><a class="skip-link" href="#main">Lewati ke konten</a>
<?php if (!$auth): ?>
<aside class="sidebar" id="workspace-nav">
    <div class="brand"><span class="workspace-brand-icon"><?= icon('pot',42) ?></span><span>Resep<strong>Nusantara<span class="gold">.</span></strong></span></div>
    <p class="nav-label"><?= e(['admin'=>'Panel admin','seller'=>'Ruang penjual','customer'=>'Dapur Anda','pimpinan'=>'Ruang pimpinan'][$role] ?? role_label($role)) ?></p>
    <?php $menus = match ($role) {
        'customer'=>[['shop','bag','Pasar rempah'],['favorites','heart','Resep tersimpan'],['orders','grid','Pesanan saya']],
        'seller'=>[['my-recipes','book','Resep saya'],['seller/products','bag','Produk saya'],['seller/orders','grid','Pesanan masuk'],['seller/store','pot','Profil toko']],
        'admin'=>[['admin/recipes','book','Kelola resep'],['admin/finance','chart','Keuangan'],['admin/orders','bag','Pesanan'],['admin/users','users','Pengguna']],
        'pimpinan'=>[['home','book','Koleksi resep'],['shop','bag','Katalog produk']],
        default=>[],
    }; ?>
    <nav class="side-links" aria-label="Navigasi utama">
        <?php foreach ($menus as [$target,$glyph,$label]): ?>
            <?php if (!$onHome): ?>
                <span class="side-link-disabled" aria-disabled="true"><?= icon($glyph,20) ?><span><?= e($label) ?></span></span>
            <?php elseif ($target === 'admin/recipes'): ?>
                <details class="side-group">
                    <summary><?= icon($glyph,20) ?><span><?= e($label) ?></span></summary>
                    <?php foreach (['admin/recipes'=>'Semua resep','admin/submissions'=>'Validasi resep','admin/products'=>'Produk bumbu','admin/product-submissions'=>'Validasi produk'] as $child=>$name): ?>
                        <a href="<?= e(url($child)) ?>"><?= e($name) ?></a>
                    <?php endforeach; ?>
                </details>
            <?php else: ?>
                <a href="<?= e(url($target)) ?>"><?= icon($glyph,20) ?><span><?= e($label) ?></span></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <?php if ($role !== 'seller'): ?>
            <?php if ($onHome): ?>
                <a class="settings-link" href="<?= e(url('settings')) ?>"><?= icon('settings',20) ?>Pengaturan akun</a>
            <?php else: ?>
                <span class="settings-link side-link-disabled" aria-disabled="true"><?= icon('settings',20) ?>Pengaturan akun</span>
            <?php endif; ?>
        <?php endif; ?>
        <small>RESEP NUSANTARA · <?= date('Y') ?></small>
    </div>
</aside>
<div class="app-shell"><header class="app-header"><button class="icon-button mobile-toggle" type="button" aria-expanded="false" aria-controls="workspace-nav" aria-label="Buka navigasi" data-menu><?= icon('menu',24) ?></button>
<?php if (!$onHome): ?><a class="btn btn-outline return-home" href="<?= e(url($home)) ?>">Kembali</a><?php endif; ?>
<div class="header-actions"><?php if($role==='customer'): ?><a class="icon-button cart-link" href="<?= e(url('cart')) ?>" aria-label="Keranjang"><?= icon('bag',21) ?><?php $count=array_sum($_SESSION['cart']??[]); ?><span class="counter" data-cart-count <?= $count?'':'hidden' ?>><?= (int)$count ?></span></a><?php endif; ?><a class="icon-button notification-link" href="<?= e(url('notifications')) ?>" aria-label="Notifikasi"><?= icon('bell',21) ?><?php if($unread): ?><span class="unread-dot"></span><?php endif; ?></a><?php require ROOT.'/app/Views/partials/account-menu.php'; ?></div></header>
<?php endif; ?>
<main id="main" class="<?= $auth?'auth-main':'main-content' ?>"><?php foreach(flashes() as $flash): ?><div class="alert alert-<?= e($flash['type']) ?>" role="status"><span><?= e($flash['message']) ?></span><button class="icon-button" type="button" data-dismiss aria-label="Tutup"><?= icon('close',16) ?></button></div><?php endforeach; ?><?= $content ?></main><?php if(!$auth): ?><footer class="app-footer"><span>Resep Nusantara</span><span>Warisan rasa, diracik bersama.</span></footer></div><?php endif; ?></body></html>
