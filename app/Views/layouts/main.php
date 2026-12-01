<?php $route=current_route(); $workspace=$user && !in_array($route,['home','recipe'],true); $isAdmin=$workspace && $user['role']==='admin'; ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="description" content="Resep masakan Indonesia, cerita dari dapur, dan inspirasi untuk masakan sehari-hari.">
    <meta name="theme-color" content="#0f2d26">
    <title><?= e($pageTitle) ?> · Resep Nusantara</title>
    <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>?v=<?= filemtime(ROOT.'/static/css/style.css') ?>">
    <link rel="stylesheet" href="<?= e(asset('css/editorial.css')) ?>?v=<?= filemtime(ROOT.'/static/css/editorial.css') ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="<?= $workspace?'has-workspace':'' ?>">
<a class="skip-link" href="#main">Lewati ke konten</a>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url()) ?>"><span class="brand-mark"><?= icon('pot',29) ?></span><span>Resep<span class="brand-second">Nusantara<span class="brand-dot">.</span></span></span></a>
        <button class="icon-button mobile-toggle" type="button" aria-expanded="false" aria-controls="<?= $workspace?'workspace-nav':'main-nav' ?>" aria-label="Buka navigasi" data-menu><?= icon('menu',24) ?></button>
        <?php if ($workspace): ?>
        <form class="header-search" method="get" action="<?= e(url()) ?>" role="search"><input type="hidden" name="r" value="home"><label class="sr-only" for="header-q">Cari resep</label><?= icon('search',19) ?><input type="search" id="header-q" name="q" placeholder="Cari resep atau bahan" maxlength="100"><button class="icon-button" aria-label="Cari resep" type="submit"><?= icon('chevron',18) ?></button></form>
        <?php else: ?>
        <nav class="main-nav" id="main-nav" aria-label="Navigasi utama">
            <a class="<?= in_array($route,['home','recipe'])?'active':'' ?>" href="<?= e(url()) ?>">Jelajahi resep</a>
            <a class="<?= $route==='shop'?'active':'' ?>" href="<?= e(url('shop')) ?>">Toko dapur</a>
            <?php if ($user): ?><a href="<?= e(url($user['role']==='admin'?'admin':'dashboard')) ?>">Dashboard</a><?php endif; ?>
        </nav>
        <?php endif; ?>
        <div class="header-actions">
            <a class="icon-button cart-link" href="<?= e(url('cart')) ?>" aria-label="Keranjang"><?= icon('bag',21) ?><?php $cartCount=array_sum($_SESSION['cart']??[]); if ($cartCount): ?><span class="counter"><?= (int)$cartCount ?></span><?php endif; ?></a>
            <?php if ($user): ?>
                <a class="icon-button notification-link" href="<?= e(url('notifications')) ?>" aria-label="Notifikasi<?= $unread?' · '.$unread.' belum dibaca':'' ?>"><?= icon('bell',21) ?><?php if ($unread): ?><span class="unread-dot"></span><?php endif; ?></a>
                <a class="avatar" href="<?= e(url('account')) ?>" aria-label="Profil <?= e($user['username']) ?>"><?= e(mb_strtoupper(mb_substr($user['username'],0,1))) ?></a>
            <?php else: ?><a class="login-link" href="<?= e(url('login')) ?>">Masuk</a><?php endif; ?>
            <?php if (!$workspace): ?><a class="btn btn-primary header-share" href="<?= e(url('recipe/create')) ?>"><?= icon('plus',18) ?> Bagikan resep</a><?php endif; ?>
        </div>
    </div>
</header>
<main id="main" class="container main-container <?= $workspace?'workspace-shell':'' ?>">
    <?php if ($workspace): require ROOT.'/app/Views/partials/'.($isAdmin?'admin-nav.php':'member-nav.php'); ?><div class="workspace-content"><?php endif; ?>
    <?php foreach (flashes() as $flash): ?><div class="alert alert-<?= e($flash['type']) ?>" role="status"><span><?= e($flash['message']) ?></span><button class="icon-button" type="button" data-dismiss aria-label="Tutup pemberitahuan"><?= icon('close',16) ?></button></div><?php endforeach; ?>
    <?= $content ?>
    <?php if ($workspace): ?></div><?php endif; ?>
</main>
<footer class="site-footer">
    <div class="container footer-inner"><div><a class="brand footer-brand" href="<?= e(url()) ?>"><?= icon('pot',27) ?><span>Resep Nusantara<span class="brand-dot">.</span></span></a><p>Resep masakan Indonesia.</p></div><div class="footer-links"><a href="<?= e(url()) ?>">Koleksi resep</a><a href="<?= e(url('recipe/create')) ?>">Bagikan resep</a><a href="<?= e(url('shop')) ?>">Toko dapur</a></div><p class="copyright">© <?= date('Y') ?> Resep Nusantara</p></div>
</footer>
</body></html>

