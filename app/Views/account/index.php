
<div class="page-heading profile-heading"><span class="avatar avatar-large"><?= e(mb_strtoupper(mb_substr($user['username'],0,1))) ?></span><div><h1><?= e($user['username']) ?></h1><p>Bergabung <?= date_id($user['created_at']) ?> · <?= e(role_label($user['role'])) ?></p></div><a class="btn btn-outline" href="<?= e(url('account/edit')) ?>"><?= icon('edit',18) ?>Edit profil</a></div>
<div class="stats-grid stats-three"><?php foreach (['recipes'=>'Resep dibagikan','saved'=>'Resep tersimpan','points'=>'Apresiasi resep'] as $key=>$label): ?><div class="stat-card"><span><?= e($label) ?></span><strong><?= (int)$stats[$key] ?></strong></div><?php endforeach; ?></div>
<section class="panel form-panel">
    <h2>Profil saya</h2>
    <dl>
        <dt>Email</dt><dd><?= e($user['email']) ?></dd>
        <dt>Tentang dapur Anda</dt><dd><?= nl2br(e($user['bio'] ?: 'Belum ada bio.')) ?></dd>
    </dl>
</section>
<?php if ($points): ?><section class="panel section-block"><h2>Riwayat poin</h2><p class="muted">Apresiasi dari aktivitas Anda.</p><?php foreach ($points as $point): ?><div class="list-row"><span><?= e($point['description']) ?><small><?= date_id($point['created_at']) ?></small></span><strong><?= $point['points']>0?'+':'' ?><?= (int)$point['points'] ?> poin</strong></div><?php endforeach; ?></section><?php endif; ?>

