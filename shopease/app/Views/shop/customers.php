<h1>Pelanggan</h1>
<article><?php foreach ($rows as $r): ?>
<div class="line"><strong><?= esc($r['name']) ?></strong><span><?= esc($r['email']) ?></span><small><?= esc($r['created_at']) ?></small>
</div><?php endforeach ?>
</article>
