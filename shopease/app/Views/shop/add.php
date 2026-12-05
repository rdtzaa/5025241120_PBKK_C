<?php if (!session('role')): ?><a class="btn" href="/login">+ Keranjang</a><?php elseif (session('role')==='customer'): ?>
<form method="post" action="/cart/<?= $p['id_product'] ?>/add"><?= csrf_field() ?><?php if (!empty($detail)): ?>
<label>Jumlah<input type="number" name="quantity" value="1" min="1" max="<?= $p['stock'] ?>">
</label><?php else: ?><input type="hidden" name="quantity" value="1"><?php endif ?><button <?= $p['stock']<1?'disabled':'' ?>><?= $p['stock']<1?'Stok habis':'+ Keranjang' ?></button>
</form><?php endif ?>
