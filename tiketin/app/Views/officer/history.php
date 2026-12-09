<?= $this->extend('layouts/officer') ?>

<?php $qs = static fn (array $o) => http_build_query(array_filter(array_merge(['q' => $q, 'f' => $filter ?: null], $o), static fn ($v) => $v !== null && $v !== '')); ?>

<?= $this->section('content') ?>
<header class="o-head" style="padding:20px 16px 16px;gap:14px">
    <div class="d-flex flex-column" style="gap:2px"><h1 style="font-size:20px">Riwayat check-in</h1><span class="fs-12" style="color:#CECECE"><?= esc($event['event_name']) ?><?= $gate ? ' · ' . esc($gate) : '' ?></span></div>
    <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px">
        <?php foreach ([[$mine ? 'Pindaian saya' : 'Total pindaian', $sums['all']], ['Berhasil', $sums['success']], ['Ditolak', $sums['rejected']]] as [$k, $v]): ?>
            <div class="d-flex flex-column" style="background:#fff;color:var(--tk-ink);border-radius:4px;padding:8px 10px"><span class="fw-800 tabular" style="font-size:18px"><?= nf($v) ?></span><span class="fs-11 text-n1"><?= $k ?></span></div>
        <?php endforeach ?>
    </div>
</header>
<form method="get" class="d-flex flex-column" style="padding:12px 16px 8px;gap:10px;background:#fff;border-bottom:1px solid var(--tk-hairline)">
    <?php if ($filter): ?><input type="hidden" name="f" value="<?= esc($filter) ?>"><?php endif ?>
    <div class="input-icon"><?= icon('search') ?><label for="hq" class="visually-hidden">Cari nama atau kode tiket</label><input id="hq" name="q" type="search" class="form-control" placeholder="Cari nama atau kode tiket" value="<?= esc($q) ?>"></div>
    <div class="d-flex gap-2" role="group" aria-label="Filter hasil">
        <?php foreach (['' => 'Semua', 'success' => 'Berhasil', 'rejected' => 'Ditolak'] as $k => $l): ?>
            <a href="<?= site_url('officer/history/' . $event['id']) . '?' . $qs(['f' => $k ?: null]) ?>" class="tk-chip<?= $filter === $k ? ' active' : '' ?>" aria-pressed="<?= $filter === $k ? 'true' : 'false' ?>"><?= $l ?></a>
        <?php endforeach ?>
    </div>
</form>
<div class="flex-grow-1">
    <ul class="list-unstyled m-0">
        <?php if (! $rows): ?><li class="text-center fs-13 text-n1" style="padding:32px 16px">Belum ada pindaian.</li><?php endif ?>
        <?php foreach ($rows as $r): $ok = $r['status'] === 'success'; ?>
            <li class="tk-history-row">
                <span class="fs-13 fw-semibold tabular flex-none" style="width:44px"><?= tgl($r['checkin_time'], 'time') ?></span>
                <div class="flex-grow-1 min-w-0 d-flex flex-column" style="gap:1px">
                    <span class="fs-14 fw-semibold text-truncate"><?= esc($r['attendee_name'] ?? 'Tidak dikenal') ?></span>
                    <span class="fs-12 text-n1 text-truncate"><?= esc($ok ? $r['ticket_name'] : ($reasons[$r['reason']] ?? 'Ditolak')) ?> · <span class="mono"><?= esc($r['ticket_code'] ?? mb_strimwidth($r['scanned_code'], 0, 18, '…')) ?></span><?= $mine ? '' : ' · ' . esc($r['officer_name']) ?></span>
                </div>
                <?= status_badge('checkin', $r['status'], null, 'sm') ?>
            </li>
        <?php endforeach ?>
    </ul>
    <p class="m-0 text-center fs-12 text-n1" style="padding:14px 16px"><?= $mine ? 'Menampilkan pindaian kamu' : 'Menampilkan semua pindaian' ?> untuk acara ini<?= count($rows) >= 100 ? ' (100 terbaru)' : '' ?>.</p>
</div>
<?= $this->endSection() ?>
