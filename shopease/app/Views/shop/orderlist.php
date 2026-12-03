<article><?php if (!$orders): ?>
<p>Belum ada pesanan.</p><?php endif; foreach ($orders as $o): ?>
<div class="line">
<div><b><a href="/orders/<?= $o['id'] ?>"><?= esc($o['order_number']) ?></a></b>
<p><?= esc($o['created_at']) ?>
</p>
</div><strong><?= rupiah($o['total']) ?></strong><span class="badge">Pesanan · <?= label_status($o['order_status']) ?></span><span class="badge">Bayar · <?= label_status($o['payment_status']) ?></span><a href="/orders/<?= $o['id'] ?>">Lihat detail →</a>
</div><?php endforeach ?>
</article>
