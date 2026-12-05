<h1><?= esc($title) ?>
</h1><?php if (!$items): ?>
<article>
<p>Keranjang masih kosong.</p><a class="btn" href="/catalog">Lihat katalog</a>
</article><?php else: ?>
<div class="split">
<article>
<h2>Produk pesanan</h2><?php $total=0; foreach ($items as $p): $subtotal=$p['price']*$p['quantity']; $total+=$subtotal; ?>
<div class="line">
<div><a href="/product/<?= $p['id_product'] ?>"><b><?= esc($p['name']) ?></b></a>
<p><?= rupiah($p['price']) ?> × <?= $p['quantity'] ?>
</p>
</div><b><?= rupiah($subtotal) ?></b><?php if (!$checkout): ?>
<div class="actions">
<form method="post" action="/cart/<?= $p['id_product'] ?>/set"><?= csrf_field() ?><input aria-label="Jumlah" type="number" min="1" max="<?= $p['stock'] ?>" name="quantity" value="<?= $p['quantity'] ?>"><button class="light">Ubah</button>
</form>
<form method="post" action="/cart/<?= $p['id_product'] ?>/remove"><?= csrf_field() ?><button class="light">Hapus</button>
</form>
</div><?php endif ?>
</div><?php endforeach ?>
</article>
<article>
<h2>Ringkasan pesanan</h2>
<p>Total <b class="price"><?= rupiah($total) ?></b>
</p><?php if (!$checkout): ?><a class="btn" href="/checkout">Lanjut checkout</a><?php else: ?>
<form class="stack" method="post"><?= csrf_field() ?>
<label>Alamat pengiriman<select name="address_id"><option value="">Gunakan alamat baru</option><?php foreach ($addresses as $a): ?><option value="<?= $a['id'] ?>"><?= esc($a['recipient'].' · '.$a['address']) ?></option><?php endforeach ?></select>
</label><small>Untuk alamat baru, isi ketiga kolom berikut.</small>
<label>Nama penerima<input name="recipient" maxlength="100">
</label>
<label>Telepon<input type="tel" name="phone">
</label>
<label>Alamat lengkap<textarea name="address"></textarea>
</label>
<p>Pembayaran melalui transfer bank manual.</p><button>Buat pesanan</button>
</form><?php endif ?>
</article>
</div><?php endif ?>
