<article class="recipe-card">
    <div class="recipe-picture"><a href="<?= e(url('recipe',['id'=>$item['id']])) ?>" tabindex="-1" aria-hidden="true"><?= food_photo($item['foto'],$item['nama_resep']) ?></a>
    <?php $isSaved=in_array((int)$item['id'],$savedIds??[],true); if ($user && can_route('favorite',$user['role'])): ?><form method="post" action="<?= e(url('favorite')) ?>" class="save-form"><?= csrf() ?><input type="hidden" name="recipe_id" value="<?= (int)$item['id'] ?>"><input type="hidden" name="action" value="<?= $isSaved?'remove':'add' ?>"><input type="hidden" name="return" value="<?= !empty($isFavorites)?'favorites':'home' ?>"><button type="submit" class="save-button <?= $isSaved?'is-saved':'' ?>" aria-label="<?= $isSaved?'Hapus':'Simpan' ?> <?= e($item['nama_resep']) ?>"><?= icon('heart',19) ?></button></form><?php elseif (!$user): ?><a href="<?= e(url('login')) ?>" class="save-button" aria-label="Masuk untuk menyimpan <?= e($item['nama_resep']) ?>"><?= icon('heart',19) ?></a><?php endif; ?>
    </div>
    <div class="recipe-card-body">
        <div class="recipe-region">
            <span><?= e(($item['asal_daerah']??'Nusantara')==='Nusantara' ? $item['kategori'] : $item['asal_daerah']) ?></span>
            <?php if ($item['rating_count']): ?><span class="recipe-rating"><?= icon('star',14) ?> <?= e($item['rating']) ?></span><?php endif; ?>
        </div>
        <h3><a href="<?= e(url('recipe',['id'=>$item['id']])) ?>"><?= e(mb_convert_case($item['nama_resep'],MB_CASE_TITLE,'UTF-8')) ?></a></h3>
        <div class="recipe-meta">
            <span><?= icon('clock',16) ?><?= (int)$item['waktu_memasak'] ?> menit</span>
            <span><?= icon('users',16) ?><?= max(1,(int)($item['porsi']??2)) ?> porsi</span>
            <span><?= e($item['tingkat_kesulitan']) ?></span>
        </div>
    </div>
    <div class="recipe-card-footer">
        <span class="recipe-byline">
            <span class="recipe-author-initial" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($item['author'],0,1))) ?></span>
            <span><?= e($item['author']) ?></span>
        </span>
        <a class="recipe-open" href="<?= e(url('recipe',['id'=>$item['id']])) ?>" aria-label="Lihat resep <?= e($item['nama_resep']) ?>">Lihat resep</a>
    </div>
</article>
