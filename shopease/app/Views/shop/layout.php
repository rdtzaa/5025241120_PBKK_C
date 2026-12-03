<?php helper('shop'); $role=session('role'); $staff=in_array($role,['admin','operator'],true); ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= esc($title) ?> · ShopEase</title><link rel="stylesheet" href="<?= base_url('shop.css') ?>"></head><body class="<?= $staff?'staff':'' ?>">
<header>
<nav><a class="brand" href="/">Shop<span>Ease</span></a><a href="/catalog">Katalog</a><?php if (!$staff): ?><a href="/cart">Keranjang<?php if ($cartCount): ?> <span class="badge"><?= $cartCount ?></span><?php endif ?></a><a href="/orders">Pesanan</a><?php endif ?>
<form class="search" action="/catalog"><input name="q" aria-label="Cari produk" placeholder="Cari produk..." value="<?= esc((string)service('request')->getGet('q')) ?>">
</form>
<?php if ($role): ?>
<form action="/logout" method="post"><?= csrf_field() ?><button class="light">Keluar</button>
</form><?php else: ?><a class="btn" href="/login">Masuk</a><?php endif ?>
</nav>
</header>
<?php if ($staff): ?>
<aside><strong>ShopEase · <?= esc(ucfirst($role)) ?></strong><?php if ($role==='admin'): ?><a href="/admin/dashboard">Dashboard & laporan</a><a href="/admin/products">Produk</a><a href="/admin/categories">Kategori</a><a href="/admin/customers">Pelanggan</a><?php endif ?><a href="/admin/orders">Pesanan masuk</a>
</aside><?php endif ?>
<main><?php foreach (['error','message'] as $key): if ($msg=session()->getFlashdata($key)): ?>
<p class="notice" role="status"><?= esc($msg) ?>
</p><?php endif; endforeach ?><?= view('shop/'.$view,$data+['title'=>$title]) ?>
</main>
<footer><b>ShopEase</b>
<div class="row"><a href="/about">Tentang kami</a><a href="/contact">Hubungi kami</a>
</div>
<p>Toko online · Katalog, pembayaran dan pengiriman</p>
</footer></body></html>
