<?php
/** @var array $e */
$avail = max(0, (int) $e['total_quota'] - (int) $e['total_sold'] - (int) $e['total_reserved']);
$state = (int) $e['total_quota'] > 0 ? stock_state($avail, (int) $e['total_quota']) : 'out';
$price = $e['min_price'];
?>
<a href="<?= site_url('events/' . $e['slug']) ?>" class="tk-event-card">
    <div class="tk-cover" style="background:<?= esc($e['color'], 'attr') ?>">
        <?php if (! empty($e['poster'])): ?>
            <img src="<?= base_url('uploads/posters/' . rawurlencode($e['poster'])) ?>" alt="" loading="lazy">
        <?php else: ?>
            <?= icon($e['icon'], 'fs-1') ?>
        <?php endif ?>
        <span class="tk-tag white"><?= esc(mb_strtoupper(explode(' ', $e['category_name'])[0])) ?></span>
    </div>
    <div class="body">
        <div class="meta"><?= tgl($e['event_date'], 'day') ?> · <?= jam($e['start_time']) ?></div>
        <div class="title"><?= esc($e['event_name']) ?></div>
        <div class="place"><?= esc($e['city']) ?></div>
        <div class="foot">
            <div>
                <span class="from">MULAI DARI</span>
                <span class="price"><?= $price === null ? '—' : ((float) $price == 0 ? 'Gratis' : rupiah($price)) ?></span>
            </div>
            <?= status_badge('stock', $state, null, 'sm') ?>
        </div>
    </div>
</a>
