<?php
$catalogRoute=$isFavorites?'favorites':'home';
$category=$filters['kategori']??'';
$hasFilters=($filters['q']??'')!=='' || $category!=='' || ($filters['daerah']??'')!=='' || ($filters['waktu']??'')!=='';
?>
<section class="catalog" id="resep" aria-label="<?= $isFavorites?'Resep tersimpan':'Koleksi resep' ?>">
    <div class="catalog-heading">
        <div>
            <?php if (!$isFavorites): ?><h2><?= $filters['q']?'Hasil pencarian':'Koleksi resep' ?></h2><?php endif; ?>
            <p class="catalog-count" role="status">
                <strong><?= (int)$total ?></strong> resep<?= $isFavorites?' tersimpan':'' ?><?= $filters['q']?' untuk “'.e($filters['q']).'”':'' ?>
            </p>
        </div>
        <form method="get" class="catalog-sort" action="<?= e(url()) ?>#resep">
            <input type="hidden" name="r" value="<?= e($catalogRoute) ?>">
            <?php foreach ($filters as $key=>$value): if ($key!=='sort' && $value!==''): ?>
                <input type="hidden" name="<?= e($key) ?>" value="<?= e($value) ?>">
            <?php endif; endforeach; ?>
            <label for="sort">Urutkan</label>
            <select name="sort" id="sort" data-autosubmit>
                <option value="latest" <?= ($filters['sort']??'latest')==='latest'?'selected':'' ?>>Terbaru</option>
                <option value="popular" <?= ($filters['sort']??'')==='popular'?'selected':'' ?>>Paling disimpan</option>
                <option value="quick" <?= ($filters['sort']??'')==='quick'?'selected':'' ?>>Paling cepat</option>
            </select>
            <noscript><button class="btn btn-outline btn-small">Terapkan</button></noscript>
        </form>
    </div>

    <?php if (!$isFavorites): ?>
    <div class="catalog-toolbar">
        <nav class="catalog-categories" aria-label="Kategori resep">
            <a class="<?= $category===''?'active':'' ?>" <?= $category===''?'aria-current="page"':'' ?> href="<?= e(url('home',array_filter(array_merge($filters,['kategori'=>''])))) ?>#resep">
                <?= icon('grid',17) ?>Semua resep
            </a>
            <?php foreach (\App\Models\Recipe::CATEGORIES as $cat): ?>
                <a class="<?= $category===$cat?'active':'' ?>" <?= $category===$cat?'aria-current="page"':'' ?> href="<?= e(url('home',array_filter(array_merge($filters,['kategori'=>$cat])))) ?>#resep"><?= e($cat) ?></a>
            <?php endforeach; ?>
        </nav>

        <form class="catalog-filters" method="get" action="<?= e(url()) ?>#resep">
            <input type="hidden" name="r" value="home">
            <input type="hidden" name="kategori" value="<?= e($category) ?>">
            <input type="hidden" name="sort" value="<?= e($filters['sort']??'latest') ?>">
            <div class="catalog-field catalog-search-field">
                <label for="catalog-q">Cari resep</label>
                <div class="catalog-search">
                    <?= icon('search',19) ?>
                    <input id="catalog-q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Nama masakan atau bahan" maxlength="100">
                </div>
            </div>
            <div class="catalog-field">
                <label for="region">Asal daerah</label>
                <select name="daerah" id="region">
                    <option value="">Semua daerah</option>
                    <?php foreach ($regions as $region): ?><option <?= ($filters['daerah']??'')===$region?'selected':'' ?>><?= e($region) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="catalog-field">
                <label for="time">Waktu memasak</label>
                <select name="waktu" id="time">
                    <option value="">Semua durasi</option>
                    <?php foreach ([15,30,60] as $time): ?><option value="<?= $time ?>" <?= (int)($filters['waktu']??0)===$time?'selected':'' ?>>Maks. <?= $time ?> menit</option><?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary catalog-apply" type="submit">Tampilkan resep</button>
            <?php if ($hasFilters): ?><a class="catalog-reset" href="<?= e(url()) ?>#resep">Hapus filter</a><?php endif; ?>
        </form>
    </div>
    <?php endif; ?>

    <?php if ($items): ?>
        <div class="recipe-grid">
            <?php foreach ($items as $item): require ROOT.'/app/Views/partials/recipe-card.php'; endforeach; ?>
        </div>
    <?php else: ?>
        <div class="catalog-empty empty-state">
            <?= icon($isFavorites?'heart':'search',36) ?>
            <h3><?= $isFavorites?'Belum ada resep tersimpan.':'Resep belum ditemukan.' ?></h3>
            <p><?= $isFavorites?'Simpan resep favorit untuk menemukannya di sini.':'Coba bahan lain atau ubah filter pencarian.' ?></p>
            <a class="btn btn-outline" href="<?= e(url()) ?>#resep"><?= $isFavorites?'Jelajahi resep':'Lihat semua resep' ?></a>
        </div>
    <?php endif; ?>

    <?php if ($pages>1): ?>
        <nav class="pagination" aria-label="Halaman resep">
            <?php for ($p=1;$p<=$pages;$p++): ?>
                <a class="<?= $page===$p?'active':'' ?>" <?= $page===$p?'aria-current="page"':'' ?> href="<?= e(url($catalogRoute,array_filter($filters)+['page'=>$p])) ?>#resep"><?= $p ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</section>
