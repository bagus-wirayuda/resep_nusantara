<?php require ROOT.'/app/Views/partials/store-identity.php'; ?>
<section class="panel form-panel section-block">
    <div class="section-heading">
        <h2>Informasi toko</h2>
        <a class="btn btn-primary" href="<?= e(url('seller/store/edit')) ?>"><?= icon('edit',18) ?>Edit profil toko</a>
    </div>
    <p>Telepon toko: <?= e($store['phone'] ?: 'Belum dicantumkan') ?></p>
    <a class="btn btn-outline" href="<?= e(url('store',['slug'=>$store['slug']])) ?>">Lihat halaman toko untuk pelanggan</a>
</section>
