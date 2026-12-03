<?php if ($p['image']): ?><img onerror="this.hidden=true;this.nextElementSibling.hidden=false" class="photo" src="<?= esc(image_url($p['image'])) ?>" alt="<?= esc($p['name']) ?>">
<div class="placeholder" hidden><?= esc($p['category']??'Foto produk') ?>
</div><?php else: ?>
<div class="placeholder">Foto belum tersedia</div><?php endif ?>
