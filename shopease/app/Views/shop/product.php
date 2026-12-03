<p><a href="/catalog">Katalog</a> / <?= esc($p['category']) ?>
</p>
<div class="split">
<div><?= view('shop/photo',['p'=>$p]) ?>
</div>
<article><span class="tag"><?= esc($p['category']) ?></span>
<h1><?= esc($p['name']) ?>
</h1>
<p class="price"><?= rupiah($p['price']) ?>
</p>
<p><?= nl2br(esc($p['description'])) ?>
</p>
<p>Stok tersedia · <?= $p['stock'] ?>
</p><?= view('shop/add',['p'=>$p,'detail'=>true]) ?>
</article>
</div>
