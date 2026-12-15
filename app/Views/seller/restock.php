<div class="page-heading"><h1>Tambah stok</h1></div>
    <?php $remaining = max(0, 1000000 - (int) $restocking['stock']); ?>
    <section class="panel section-block stock-panel" id="tambah-stok" aria-labelledby="stock-title">
        <h2 id="stock-title"><?= e($restocking['name']) ?></h2>
        <p>Stok saat ini <?= (int) $restocking['stock'] ?> unit</p>
        <?php foreach ($restockErrors as $error): ?>
            <p class="alert alert-danger" role="alert"><?= e($error) ?></p>
        <?php endforeach; ?>
        <?php if ($remaining): ?>
            <form method="post" action="<?= e(url('seller/products/restock',['id'=>$restocking['id']])) ?>">
                <?= csrf() ?>
                <input type="hidden" name="id" value="<?= (int) $restocking['id'] ?>">
                <input type="hidden" name="action" value="restock">
                <div class="field">
                    <label for="stock-addition">Jumlah yang ditambahkan (unit)</label>
                    <input id="stock-addition" type="number" name="quantity" value="<?= e(input('quantity')) ?>" min="1" max="<?= $remaining ?>" step="1" inputmode="numeric" required aria-describedby="stock-help">
                    <small id="stock-help">Jumlah ini akan ditambahkan ke stok saat ini.</small>
                </div>
                <div class="row-actions">
                    <button class="btn btn-primary" type="submit">Simpan tambahan stok</button>
                    <a class="btn btn-outline" href="<?= e(url('seller/products')) ?>">Batal</a>
                </div>
            </form>
        <?php else: ?>
            <p>Stok sudah mencapai batas 1.000.000 unit.</p>
            <a class="btn btn-outline" href="<?= e(url('seller/products')) ?>">Kembali ke daftar produk</a>
        <?php endif; ?>
    </section>
