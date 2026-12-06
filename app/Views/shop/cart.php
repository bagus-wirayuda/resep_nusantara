<div class="page-heading"><h1>Keranjang Anda</h1></div>
<?php if (!$items): ?>
    <div class="empty-state">
        <?= icon('bag',42) ?>
        <h2>Keranjang masih kosong.</h2>
        <p>Temukan bumbu dan pelengkap di toko dapur.</p>
        <a class="btn btn-primary" href="<?= e(url('shop')) ?>">Jelajahi toko</a>
    </div>
<?php else: ?>
    <div class="checkout-layout">
        <section class="panel cart-items" aria-label="Produk di keranjang">
            <?php foreach ($items as $item): ?>
                <?php $stock = (int) $item['stock']; ?>
                <article class="cart-item">
                    <div class="cart-photo"><?= food_photo($item['image'], '') ?></div>
                    <div>
                        <h2><?= e($item['name']) ?></h2>
                        <p><?= money($item['price']) ?> / unit</p>
                        <?php if ($item['quantity'] > $stock): ?>
                            <p class="danger-text"><?= $stock ? 'Stok tersisa '.$stock.' unit. Sesuaikan jumlah.' : 'Stok habis. Hapus produk ini untuk melanjutkan.' ?></p>
                        <?php endif; ?>
                        <form class="quantity-form" method="post" action="<?= e(url('cart')) ?>">
                            <?= csrf() ?>
                            <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                            <?php if ($stock): ?>
                                <label class="sr-only" for="qty-<?= (int) $item['id'] ?>">Jumlah <?= e($item['name']) ?></label>
                                <input id="qty-<?= (int) $item['id'] ?>" type="number" name="quantity" value="<?= (int) $item['quantity'] ?>" min="1" max="<?= min(99, $stock) ?>" required>
                                <button class="btn btn-small btn-outline" name="action" value="update">Ubah jumlah</button>
                            <?php endif; ?>
                            <button class="btn btn-text danger-text" name="action" value="remove" formnovalidate>Hapus</button>
                        </form>
                    </div>
                    <strong><?= money($item['subtotal']) ?></strong>
                </article>
            <?php endforeach; ?>
        </section>
        <aside class="panel order-summary">
            <h2>Ringkasan</h2>
            <div class="list-row"><span>Subtotal</span><strong><?= money($total) ?></strong></div>
            <div class="list-row"><span>Ongkir demo</span><strong>Gratis</strong></div>
            <div class="summary-total"><span>Total</span><strong><?= money($total) ?></strong></div>
            <?php if ($stockIssue): ?>
                <p class="alert alert-info">Perbarui jumlah atau hapus produk yang stoknya habis untuk melanjutkan checkout.</p>
            <?php else: ?>
                <a class="btn btn-primary btn-block" href="<?= e(url('checkout')) ?>">Lanjut checkout</a>
            <?php endif; ?>
            <a class="btn btn-text btn-block" href="<?= e(url('shop')) ?>">Lanjut belanja</a>
        </aside>
    </div>
<?php endif; ?>
