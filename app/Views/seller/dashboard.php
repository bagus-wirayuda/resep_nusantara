<?php
$metrics = [
    'Produk' => ['bag', 'seller/products'],
    'Resep terbit' => ['book', 'my-recipes'],
    'Pesanan aktif' => ['grid', 'seller/orders'],
    'Penjualan simulasi' => ['chart', 'seller/orders'],
];
?>
<section class="hero seller-hero" aria-labelledby="seller-title">
    <img class="hero-image" src="<?= e(asset('images/rempah-editorial.webp')) ?>" alt="" width="1600" height="800" fetchpriority="high">
    <div class="hero-copy">
        <p class="eyebrow">Ruang penjual</p>
        <h1 id="seller-title"><?= e($store['name']) ?></h1>
        <p><?= e($store['description']) ?></p>
        <div class="row-actions">
            <a class="btn btn-primary" href="<?= e(url('recipe/create')) ?>"><?= icon('plus') ?>Buat resep</a>
            <a class="btn btn-outline" href="<?= e(url('seller/store')) ?>">Kelola toko</a>
        </div>
    </div>
</section>

<div class="workspace-metrics">
    <?php foreach ($metrics as $label => [$glyph, $route]): ?>
        <a class="workspace-metric<?= $label === 'Penjualan simulasi' ? ' workspace-metric-money' : '' ?>" href="<?= e(url($route)) ?>">
            <span class="workspace-metric-icon"><?= icon($glyph,30) ?></span>
            <span><span class="workspace-metric-label"><?= e($label) ?></span>
            <strong><?= $label === 'Penjualan simulasi' ? money($stats[$label]) : (int) $stats[$label] ?></strong></span>
        </a>
    <?php endforeach; ?>
</div>

<section class="panel workspace-panel" aria-labelledby="recent-products">
    <div class="section-heading">
        <h2 id="recent-products"><span class="workspace-section-icon"><?= icon('bag',20) ?></span>Produk terbaru</h2>
        <a class="workspace-section-link" href="<?= e(url('seller/products')) ?>">Semua produk <?= icon('chevron',18) ?></a>
    </div>
    <?php if (!$products): ?><p class="muted">Belum ada produk.</p><?php endif; ?>
    <div class="seller-latest">
        <?php foreach ($products as $product): ?>
            <a class="seller-latest-item" href="<?= e(url('seller/products',['edit'=>$product['id']])) ?>">
                <span class="seller-latest-photo" aria-hidden="true"><?= food_photo($product['image'], '') ?></span>
                <span class="seller-latest-name"><strong><?= e($product['name']) ?></strong><small><?= money($product['price']) ?> · <?= (int) $product['stock'] ?> unit</small></span>
                <?= badge($product['moderation_status'] === 'Approved' && !$product['is_active'] ? 'Inactive' : $product['moderation_status']) ?>
                <?= icon('chevron',18) ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>
