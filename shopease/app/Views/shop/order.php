<p><?= esc($o['created_at']) ?>
</p>
<h1><?= esc($o['order_number']) ?>
</h1>
<div class="split">
<article>
<h2>Rincian pesanan</h2><?php foreach ($items as $item): ?>
<div class="line">
<div><?= esc($item['product_name']) ?><br><small><?= rupiah($item['price']) ?> × <?= $item['quantity'] ?></small>
</div><b><?= rupiah($item['subtotal']) ?></b>
</div><?php endforeach ?>
<div class="line"><b>Total pembayaran</b><b class="price"><?= rupiah($o['total']) ?></b>
</div>
<h2>Alamat pengiriman</h2>
<p><?= esc($o['recipient']??'') ?> · <?= esc($o['phone']??'') ?><br><?= esc($o['address']??'') ?>
</p>
<p>Kurir · <?= esc($o['courier']??'Belum ditentukan') ?><br>Nomor resi · <?= esc($o['tracking_number']??'Belum tersedia') ?>
</p><?php if ($events): ?>
<h2>Riwayat status</h2><?php foreach ($events as $event): ?>
<div class="line"><small><?= esc($event['occurred_at']) ?></small><?= label_status($event['order_status']) ?>
</div><?php endforeach; endif ?>
</article>
<article>
<h2>Status transaksi</h2>
<p>Pesanan <span class="badge"><?= label_status($o['order_status']) ?></span>
</p>
<p>Pembayaran <span class="badge"><?= label_status($o['payment_status']) ?></span>
</p>
<p>Pengiriman <span class="badge"><?= label_status($o['shipment_status']) ?></span>
</p><?php $id=$o['id']; if ($o['proof_file'] && session('role')!=='operator'): ?>
<p><a href="/orders/<?= $id ?>/proof">Lihat bukti pembayaran →</a>
</p><?php endif; if (session('role')==='customer' && $o['order_status']==='pending_payment'): ?>
<h2>Transfer manual</h2>
<p><?= esc(env('shop.paymentInstructions','Simulasi praktikum. Gunakan gambar bukti transfer contoh.')) ?>
</p>
<form class="stack" enctype="multipart/form-data" method="post" action="/orders/<?= $id ?>/proof"><?= csrf_field() ?>
<label>Bukti transfer · maksimal 2 MB<input name="proof" type="file" accept="image/jpeg,image/png,image/webp" required>
</label><button>Kirim bukti</button>
</form><?php elseif (session('role')==='admin' && $o['order_status']==='waiting_verification'): ?>
<form class="row" method="post" action="/admin/orders/<?= $id ?>/verify"><?= csrf_field() ?><button name="decision" value="verified">Terima bukti</button><button class="light" name="decision" value="rejected">Tolak</button>
</form><?php elseif (session('role')!=='customer' && in_array($o['order_status'],['processing','shipped'])): ?>
<form class="stack" method="post" action="/admin/orders/<?= $id ?>/shipment"><?= csrf_field() ?><?php if ($o['order_status']==='processing'): ?>
<label>Kurir<input name="courier" required>
</label>
<label>Nomor resi<input name="tracking_number" required>
</label><button>Kirim pesanan</button><?php else: ?><button name="action" value="complete">Tandai diterima</button><?php endif ?>
</form><?php endif ?>
</article>
</div>
