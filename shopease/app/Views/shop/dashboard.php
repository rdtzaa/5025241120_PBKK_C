<h1>Dashboard & Laporan</h1>
<div class="stats"><?php foreach ($stats as $label=>$n): ?>
<article><small><?= esc($label) ?></small><strong><?= $n ?></strong>
</article><?php endforeach ?>
</div>
<h2>Laporan penjualan</h2>
<form class="row">
<label>Dari<input type="date" name="from" value="<?= esc($from) ?>">
</label>
<label>Sampai<input type="date" name="to" value="<?= esc($to) ?>">
</label>
<label>Status pesanan<select name="status"><option value="">Semua status</option><?php foreach (['pending_payment','waiting_verification','processing','shipped','completed'] as $v): ?><option value="<?= $v ?>" <?= $status===$v?'selected':'' ?>><?= label_status($v) ?></option><?php endforeach ?></select>
</label><button>Terapkan</button>
</form>
<article><small>Omzet terverifikasi dalam periode</small>
<h2><?= rupiah($sum) ?>
</h2><?php if (!$daily): ?>
<p>Belum ada penjualan terverifikasi dalam periode ini.</p><?php endif; foreach ($daily as $day=>$amount): ?>
<div class="line"><?= esc($day) ?><meter min="0" max="<?= max($daily) ?>" value="<?= $amount ?>"></meter><?= rupiah($amount) ?>
</div><?php endforeach ?>
</article>
<div class="split">
<article>
<h2>Jumlah transaksi harian</h2>
<?php if (!$transactions): ?>
<p>Belum ada transaksi.</p><?php endif ?>
<?php foreach ($transactions as $day=>$count): ?>
<div class="line"><?= esc($day) ?><meter value="<?= $count ?>" max="<?= max($transactions) ?>"></meter><?= $count ?>
</div><?php endforeach ?>
<h2>Distribusi status</h2><?php foreach ($counts as $key=>$count): ?>
<div class="line"><?= label_status($key) ?><strong><?= $count ?></strong>
</div><?php endforeach ?>
</article>
<article>
<h2>Produk terlaris</h2><?php if (!$best): ?>
<p>Belum ada produk terjual dalam periode ini.</p><?php endif ?>
<?php foreach ($best as $p): ?>
<div class="line"><?= esc($p['product_name']) ?><strong><?= $p['sold'] ?> unit</strong>
</div><?php endforeach ?>
</article>
</div>
<h2>Transaksi dalam periode</h2><?= view('shop/orderlist',['orders'=>$orders]) ?>
