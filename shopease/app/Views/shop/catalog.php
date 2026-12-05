<?php if ($home): ?><?= view('shop/hero') ?>
<h2>Kategori Populer</h2>
<div class="row"><?php foreach ($categories as $c): ?><a class="chip" href="/catalog?category=<?= $c['id_category'] ?>"><?= esc($c['name']) ?></a><?php endforeach ?>
</div>
<h2 id="unggulan">Produk Terbaru</h2><?php else: ?>
<h1>Katalog Produk</h1>
<div class="catalog-layout">
<form class="panel stack filters" method="get">
<h2>Filter Produk</h2>
<label>Cari produk<input name="q" value="<?= esc($q) ?>">
</label>
<label>Kategori<select name="category"><option value="">Semua kategori</option><?php foreach ($categories as $c): ?><option value="<?= $c['id_category'] ?>" <?= $category==$c['id_category']?'selected':'' ?>><?= esc($c['name']) ?></option><?php endforeach ?></select>
</label>
<label>Urutkan<select name="sort"><?php foreach ([''=>'Terbaru','asc'=>'Harga terendah','desc'=>'Harga tertinggi'] as $v=>$name): ?><option value="<?= $v ?>" <?= $sort===$v?'selected':'' ?>><?= $name ?></option><?php endforeach ?></select>
</label><button>Terapkan</button>
</form><?php endif ?>
<div class="catalog-results">
<div class="grid"><?php foreach ($products as $p): ?>
<article class="card"><a href="/product/<?= $p['id_product'] ?>"><?= view('shop/photo',['p'=>$p]) ?></a>
<div class="content"><small><?= esc($p['category']) ?></small>
<h3><a href="/product/<?= $p['id_product'] ?>"><?= esc($p['name']) ?></a>
</h3><span class="price"><?= rupiah($p['price']) ?></span><small>Stok <?= $p['stock'] ?></small><?= view('shop/add',['p'=>$p]) ?>
</div>
</article><?php endforeach ?>
</div><?php if (!$products): ?>
<p>Produk tidak ditemukan.</p><?php endif ?>
<?= $home?'<a class="btn light" href="/catalog">Lihat semua produk</a>':$pager->only(['category','sort','q'])->links() ?>
</div><?php if (!$home): ?>
</div><?php endif ?>
<?php if ($popular): ?>
<h2>Produk Terlaris</h2>
<div class="row"><?php foreach ($popular as $p): ?><a class="chip" href="/product/<?= $p['id_product'] ?>"><?= esc($p['name']) ?> · <?= $p['sold'] ?> terjual</a><?php endforeach ?>
</div><?php endif ?>
