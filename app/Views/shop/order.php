<nav class="breadcrumb"><a href="<?= e(url('orders')) ?>">Pesanan saya</a><?= icon('chevron',14) ?><span>Detail pesanan</span></nav><section class="panel receipt-panel"><?php if ($order['payment_status']==='Paid'): ?>
    <div class="alert alert-success" role="status">
        <div><strong>Pembayaran simulasi berhasil</strong><p><?= money($order['total']) ?> · <?= e($order['order_code']) ?></p></div>
        <a class="btn btn-outline" href="<?= e(url('orders')) ?>">Lihat pesanan saya</a>
    </div>
<?php endif; ?>
<?php require ROOT.'/app/Views/partials/order-details.php'; ?><div class="simulation-note">Transaksi demo, tanpa pembayaran uang sungguhan.</div><?php if ($order['order_status']==='Pending'): ?><form method="post" class="row-actions"><?= csrf() ?><button class="btn btn-primary" name="action" value="pay">Bayar (simulasi)</button><button class="btn btn-outline" name="action" value="cancel">Batalkan pesanan</button></form><?php endif; ?><?php if ($order['order_status']==='Shipped'): ?><form method="post"><?= csrf() ?><button class="btn btn-primary" name="action" value="complete">Pesanan sudah diterima</button></form><?php endif; ?><button type="button" class="btn btn-text" data-print><?= icon('print',17) ?>Cetak pesanan</button></section>
