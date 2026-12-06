<?php
$metrics = [
    'recipes' => ['Resep terbit', 'book', 'admin/recipes'],
    'pending' => ['Perlu ditinjau', 'pot', 'admin/submissions'],
    'users' => ['Pengguna', 'users', 'admin/users'],
    'orders' => ['Pesanan aktif', 'bag', 'admin/orders'],
];
?>
<div class="workspace-intro">
    <p class="workspace-intro-label">Panel pengelola</p>
    <h1>Selamat datang, <?= e($user['username']) ?>.</h1>
    <p>Ringkasan aktivitas Resep Nusantara.</p>
</div>

<div class="workspace-metrics">
    <?php foreach ($metrics as $key => [$label, $glyph, $target]): ?>
        <a class="workspace-metric" href="<?= e(url($target)) ?>">
            <span class="workspace-metric-icon"><?= icon($glyph,30) ?></span>
            <span>
                <span class="workspace-metric-label"><?= e($label) ?></span>
                <strong><?= (int) $stats[$key] ?></strong>
            </span>
        </a>
    <?php endforeach; ?>
</div>

<section class="panel workspace-panel" aria-labelledby="recent-recipes">
    <div class="section-heading">
        <h2 id="recent-recipes"><span class="workspace-section-icon"><?= icon('book',20) ?></span>Resep terbaru</h2>
        <a class="workspace-section-link" href="<?= e(url('admin/recipes')) ?>">Ke daftar resep <?= icon('chevron',18) ?></a>
    </div>
    <?php if ($recent): ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th scope="col">Resep</th><th scope="col" class="admin-author-column">Penulis</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Tindakan</span></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($recent as $recipe): ?>
                        <tr>
                            <td>
                                <div class="admin-recipe">
                                    <div class="admin-recipe-photo" aria-hidden="true"><?= food_photo($recipe['foto'], '') ?></div>
                                    <div>
                                        <strong><?= e($recipe['nama_resep']) ?></strong>
                                        <small><?= icon('clock',15) ?><?= e(date_id($recipe['created_at'])) ?></small>
                                        <small class="admin-author-mobile"><?= e($recipe['author']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td class="admin-author-column"><?= e($recipe['author']) ?></td>
                            <td><?= badge($recipe['moderation_status']) ?></td>
                            <td><a class="admin-recipe-link" href="<?= e(url('recipe',['id'=>$recipe['id']])) ?>" aria-label="Lihat <?= e($recipe['nama_resep']) ?>">Lihat <?= icon('chevron',16) ?></a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="muted">Belum ada resep.</p>
    <?php endif; ?>
</section>

<section class="panel workspace-panel workspace-panel-orders" aria-labelledby="recent-orders">
    <div class="section-heading">
        <h2 id="recent-orders"><span class="workspace-section-icon"><?= icon('bag',20) ?></span>Pesanan terbaru</h2>
        <a class="workspace-section-link" href="<?= e(url('admin/orders')) ?>">Semua pesanan <?= icon('chevron',18) ?></a>
    </div>
    <?php foreach ($orders as $order): ?>
        <a class="list-row" href="<?= e(url('admin/orders',['id'=>$order['id']])) ?>">
            <span><?= e($order['order_code']) ?><small><?= e($order['username']) ?></small></span>
            <?= badge($order['order_status']) ?>
            <strong><?= money($order['total']) ?></strong>
        </a>
    <?php endforeach; ?>
    <?php if (!$orders): ?><p class="muted">Belum ada pesanan.</p><?php endif; ?>
</section>
