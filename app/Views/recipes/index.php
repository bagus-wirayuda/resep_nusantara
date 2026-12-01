<?php if (!$isFavorites): ?>
<section class="hero" aria-labelledby="hero-heading">
    <div class="hero-copy">
        <h1 id="hero-heading">Masakan Nusantara<br>untuk dapur sehari-hari.</h1>
        <p>Temukan lauk rumahan, kue tradisional, dan minuman favorit untuk dimasak di rumah.</p>
        <form class="hero-search" action="<?= e(url()) ?>#resep" method="get">
            <label class="sr-only" for="hero-q">Cari resep atau bahan</label>
            <?= icon('search',21) ?>
            <input id="hero-q" type="search" name="q" placeholder="Nama resep atau bahan" value="<?= e($filters['q']) ?>" maxlength="100">
            <button type="submit">Cari resep</button>
        </form>
    </div>
    <div class="hero-photo">
        <img src="<?= e(asset('images/nusantara-feast.png')) ?>" alt="Nasi tumpeng dengan lauk rumahan dan rendang" fetchpriority="high" width="1536" height="1024">
    </div>
</section>
<?php else: require ROOT.'/app/Views/partials/account-nav.php'; ?><div class="page-heading"><p class="eyebrow">BUKU RESEP PRIBADI</p><h1>Resep tersimpan</h1><p>Favorit yang ingin Anda masak lagi.</p></div><?php endif; ?>
<?php require ROOT.'/app/Views/recipes/catalog.php'; ?>
<?php if (!$isFavorites): ?>
<section class="share-banner">
    <div><h2>Bagikan resep dari dapur Anda.</h2><p>Tambahkan resep andalan ke koleksi Nusantara.</p></div>
    <a href="<?= e(url('recipe/create')) ?>" class="btn btn-primary"><?= icon('plus',18) ?>Bagikan resep</a>
</section>
<?php endif; ?>

