<div class="heading-row workspace-intro">
    <div>
        <p class="workspace-intro-label">Laporan pimpinan</p>
        <h1>Ikhtisar usaha</h1>
        <p>Performa toko dan transaksi pada periode terpilih.</p>
    </div>
    <a class="btn btn-outline" href="<?= e(url('leader/export',['from'=>$from,'to'=>$to])) ?>"><?= icon('chart',18) ?>Unduh CSV</a>
</div>
<form method="get" class="panel report-filter workspace-panel"><input type="hidden" name="r" value="leader"><div class="field"><label for="from">Dari tanggal</label><input id="from" type="date" name="from" value="<?= e($from) ?>" required></div><div class="field"><label for="to">Sampai tanggal</label><input id="to" type="date" name="to" value="<?= e($to) ?>" required></div><button class="btn btn-primary">Tampilkan laporan</button></form>
<?php
$metrics = [
    'orders' => ['Pesanan dibayar', 'bag'],
    'revenue' => ['Penjualan simulasi', 'chart'],
    'average' => ['Rata-rata transaksi', 'clock'],
    'sellers' => ['Penjual aktif', 'users'],
];
?>
<div class="workspace-metrics report-metrics">
    <?php foreach ($metrics as $key => [$label, $glyph]): ?>
        <?php $isMoney = in_array($key,['revenue','average'],true); ?>
        <article class="workspace-metric<?= $isMoney ? ' workspace-metric-money' : '' ?>">
            <span class="workspace-metric-icon"><?= icon($glyph,30) ?></span>
            <span><span class="workspace-metric-label"><?= e($label) ?></span>
            <strong><?= $isMoney ? money($stats[$key]) : (int) $stats[$key] ?></strong></span>
        </article>
    <?php endforeach; ?>
</div>
<div class="two-columns report-panels"><section class="panel workspace-panel"><div class="section-heading"><h2><span class="workspace-section-icon"><?= icon('chart',20) ?></span>Penjualan per bulan</h2></div><?php $max=max([1,...array_column($monthly,'revenue')]);foreach($monthly as $m): ?><div class="chart-row"><div><strong><?= e($m['month']) ?></strong><span><?= money($m['revenue']) ?></span></div><meter min="0" max="<?= (int)$max ?>" value="<?= (int)$m['revenue'] ?>"><?= money($m['revenue']) ?></meter></div><?php endforeach; ?><?php if(!$monthly): ?><p class="empty-message">Belum ada penjualan pada periode ini.</p><?php endif; ?></section><section class="panel workspace-panel"><div class="section-heading"><h2><span class="workspace-section-icon"><?= icon('bag',20) ?></span>Produk terlaris</h2></div><?php foreach($products as $i=>$p): ?><div class="list-row"><span class="rank"><?= $i+1 ?></span><span><strong><?= e($p['product_name']) ?></strong><small><?= (int)$p['units'] ?> unit</small></span><strong><?= money($p['revenue']) ?></strong></div><?php endforeach; ?><?php if(!$products): ?><p class="empty-message">Belum ada produk terjual.</p><?php endif; ?></section></div>
<section class="panel workspace-panel"><div class="section-heading"><h2><span class="workspace-section-icon"><?= icon('users',20) ?></span>Kinerja toko</h2><span class="muted"><?= date_id($from) ?> — <?= date_id($to) ?></span></div><div class="table-wrap"><table><thead><tr><th>Toko</th><th>Kota</th><th>Pesanan</th><th>Unit terjual</th><th>Penjualan simulasi</th></tr></thead><tbody><?php foreach($stores as $s): ?><tr><td><strong><?= e($s['name']) ?></strong></td><td><?= e($s['city']) ?></td><td><?= (int)$s['orders'] ?></td><td><?= (int)$s['units'] ?></td><td><?= money($s['revenue']) ?></td></tr><?php endforeach; ?><?php if(!$stores): ?><tr><td colspan="5" class="table-empty">Belum ada transaksi pada periode ini.</td></tr><?php endif; ?></tbody></table></div></section><p class="muted report-note">Menunggu tinjauan: <?= $pending['recipes'] ?> resep · <?= $pending['products'] ?> produk. Nilai penjualan berasal dari pembayaran simulasi.</p>
<section class="financial-summary" aria-label="Ringkasan keuangan"><div><span>Pengeluaran tercatat</span><strong><?= money($expenses) ?></strong></div><div><span>Selisih penjualan & pengeluaran</span><strong><?= money((int)$stats['revenue']-$expenses) ?></strong></div></section>
