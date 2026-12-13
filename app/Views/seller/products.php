<div class="page-heading heading-row">
    <div><h1>Produk saya</h1><p>Produk baru dan perubahan informasi ditinjau admin sebelum terbit.</p></div>
    <a class="btn btn-primary" href="<?= e(url('seller/products/create')) ?>"><?= icon('plus',18) ?>Tambah produk</a>
</div>
<?php require ROOT.'/app/Views/partials/errors.php'; ?>
<section class="section-block" aria-labelledby="seller-products-title">
    <h2 id="seller-products-title">Daftar produk</h2>
    <?php if (!$products): ?><p class="muted">Belum ada produk. Pilih Tambah produk untuk mulai berjualan.</p><?php endif; ?>
    <div class="seller-product-grid">
        <?php foreach ($products as $product): ?>
            <article class="panel seller-product">
                <div class="seller-product-heading">
                    <div>
                        <h3><?= e($product['name']) ?></h3>
                        <p class="muted"><?= e($product['category']) ?></p>
                    </div>
                    <?= badge($product['moderation_status'] === 'Approved' && !$product['is_active'] ? 'Inactive' : $product['moderation_status']) ?>
                </div>
                <dl>
                    <div><dt>Harga</dt><dd><?= money($product['price']) ?></dd></div>
                    <div><dt>Stok</dt><dd><?= (int) $product['stock'] ?> unit</dd></div>
                </dl>
                <?php if ($product['rejection_reason']): ?><p class="danger-text"><?= e($product['rejection_reason']) ?></p><?php endif; ?>
                <div class="row-actions">
                    <a class="btn btn-secondary" href="<?= e(url('seller/products/restock',['id'=>$product['id']])) ?>"><?= icon('plus') ?>Tambah stok</a>
                    <a class="btn btn-outline" href="<?= e(url('seller/products',['edit'=>$product['id']])) ?>">Edit</a>
                    <?php if ($product['is_active']): ?>
                        <form method="post" data-confirm="Nonaktifkan produk ini?">
                            <?= csrf() ?>
                            <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                            <button name="action" value="archive" class="btn btn-text">Nonaktifkan</button>
                        </form>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</section>
