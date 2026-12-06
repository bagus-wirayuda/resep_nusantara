<div class="page-heading"><p class="eyebrow">RACIKAN TOKO</p><h1>Produk saya</h1><p>Produk baru dan perubahan informasi ditinjau admin sebelum terbit.</p></div><?php require ROOT.'/app/Views/partials/errors.php'; ?>
<details class="panel form-panel" <?= $editing||$errors?'open':'' ?>><summary class="detail-summary"><?= icon($editing?'edit':'plus',20) ?><?= $editing?'Edit produk':'Tambah produk' ?></summary><form method="post" enctype="multipart/form-data"><?= csrf() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($editing['id']??0) ?>"><div class="form-grid"><?php foreach(['name'=>'Nama produk','category'=>'Kategori'] as $key=>$label): ?><div class="field"><label for="<?= $key ?>"><?= $label ?></label><input id="<?= $key ?>" name="<?= $key ?>" value="<?= e($editing[$key]??($key==='category'?'Bumbu instan':'')) ?>" maxlength="<?= $key==='name'?180:100 ?>" required></div><?php endforeach; ?><div class="field"><label for="price">Harga (Rp)</label><input type="number" id="price" name="price" min="1000" max="999999999" value="<?= (int)($editing['price']??25000) ?>" required></div><?php if(empty($editing['id'])): ?><div class="field"><label for="stock">Stok awal</label><input type="number" id="stock" name="stock" min="0" max="1000000" value="<?= (int)($editing['stock']??10) ?>" required></div><?php endif; ?><div class="field"><label for="image">Foto produk</label><input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp"><small>Maksimal 5 MB</small></div></div><div class="field"><label for="description">Deskripsi produk</label><textarea id="description" name="description" rows="4" minlength="10" maxlength="2000" required><?= e($editing['description']??'') ?></textarea></div><fieldset class="recipe-options"><legend>Rekomendasikan pada resep</legend><?php foreach($recipes as $r): ?><label class="check-label"><input type="checkbox" name="recipe_ids[]" value="<?= (int)$r['id'] ?>" <?= in_array((int)$r['id'],$selected,true)?'checked':'' ?>><?= e($r['nama_resep']) ?></label><?php endforeach; ?><?php if(!$recipes): ?><p class="muted">Buat resep terlebih dahulu untuk menghubungkan racikan.</p><?php endif; ?></fieldset><div class="row-actions"><button class="btn btn-primary">Kirim untuk ditinjau</button><a class="btn btn-text" href="<?= e(url('seller/products')) ?>">Batal</a></div></form></details>
<?php if ($restocking): ?>
    <?php $remaining = max(0, 1000000 - (int) $restocking['stock']); ?>
    <section class="panel section-block stock-panel" id="tambah-stok" aria-labelledby="stock-title">
        <h2 id="stock-title">Tambah stok</h2>
        <p><strong><?= e($restocking['name']) ?></strong> · Stok saat ini <?= (int) $restocking['stock'] ?> unit</p>
        <?php foreach ($restockErrors as $error): ?>
            <p class="alert alert-danger" role="alert"><?= e($error) ?></p>
        <?php endforeach; ?>
        <?php if ($remaining): ?>
            <form method="post" action="<?= e(url('seller/products',['restock'=>$restocking['id']])) ?>#tambah-stok">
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
<?php endif; ?>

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
                    <a class="btn btn-secondary" href="<?= e(url('seller/products',['restock'=>$product['id']])) ?>#tambah-stok"><?= icon('plus') ?>Tambah stok</a>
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
