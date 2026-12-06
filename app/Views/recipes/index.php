<?php if (!$isFavorites): ?>
<section class="hero" aria-labelledby="hero-title">
    <img class="hero-image" src="<?= e(asset('images/rendang-editorial.webp')) ?>" alt="" width="1536" height="1024" fetchpriority="high">
    <div class="hero-copy">
        <p class="eyebrow">Jelajahi resep Indonesia</p>
        <h1 id="hero-title">Warisan rasa.<br>Inspirasi setiap hari.</h1>
        <p>Temukan masakan daerah dan racikan rempah untuk dapur Anda.</p>
        <div class="row-actions">
            <a class="btn btn-primary" href="#resep">Temukan resep <?= icon('chevron',22) ?></a>
            <?php if ($user['role'] === 'customer'): ?><a class="btn btn-outline" href="<?= e(url('shop')) ?>">Pasar Rempah</a><?php endif; ?>
        </div>
    </div>
</section>
<?php else: ?><div class="page-heading"><p class="eyebrow">BUKU RESEP ANDA</p><h1>Resep tersimpan</h1><p>Rasa favorit untuk dimasak kembali.</p></div><?php endif; ?>
<?php require ROOT.'/app/Views/recipes/catalog.php'; ?>
<?php if(!$isFavorites&&in_array($user['role'],['seller','admin'],true)): ?><section class="share-banner"><div><p class="eyebrow">CERITA BERIKUTNYA DARI ANDA</p><h2>Bagikan resep andalan.</h2></div><a href="<?= e(url('recipe/create')) ?>" class="btn btn-primary"><?= icon('plus',18) ?>Buat resep</a></section><?php endif; ?>
