<?= $this->extend('layouts/admin') ?>

<?= $this->section('header') ?>
<header class="tk-page-header">
    <div class="d-flex flex-column" style="gap:2px">
        <h1>Halo, <?= esc(explode(' ', $user['name'])[0]) ?></h1>
        <span class="sub"><?= esc($user['organization'] ?: 'Event Organizer') ?> · <?= $tot['events'] ?> acara aktif</span>
    </div>
    <a href="<?= site_url('admin/events/new') ?>" class="btn btn-primary"><?= icon('plus-lg') ?>Buat acara</a>
</header>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $available = max(0, $tot['quota'] - $tot['sold'] - $tot['reserved']); ?>
<section aria-label="Ringkasan" class="tk-kpi-grid">
    <?php foreach ([
        ['Acara dikelola', nf($tot['events']), $tot['live'] . ' berlangsung, ' . $tot['draft'] . ' draft'],
        ['Tiket terjual', nf($tot['sold']), 'dari kuota ' . nf($tot['quota'])],
        ['Tiket tersedia', nf($available), nf($tot['reserved']) . ' direservasi'],
        ['Pendapatan', rupiah_short($tot['revenue']), 'Dari pembayaran Paid'],
        ['Peserta', nf($tot['sold']), nf($tot['checked']) . ' sudah check-in'],
    ] as [$l, $v, $n]): ?>
        <div class="tk-kpi" style="padding:16px 18px;gap:4px"><span class="label"><?= $l ?></span><span class="value" style="font-size:24px"><?= $v ?></span><span class="note"><?= esc($n) ?></span></div>
    <?php endforeach ?>
</section>

<div class="row g-4 align-items-start">
    <section class="col-xl-8 d-flex flex-column" style="gap:12px" aria-labelledby="my-h">
        <div class="d-flex justify-content-between align-items-baseline"><h2 id="my-h" class="fs-16 fw-bold m-0">Acara yang saya kelola</h2><a href="<?= site_url('admin/events') ?>" class="fs-14 fw-semibold">Semua acara</a></div>
        <div class="tk-legend" aria-label="Legenda"><span><i style="background:#172029"></i>Terjual</span><span><i style="background:#F59E0B"></i>Direservasi</span><span><i style="border:1px solid #CECECE"></i>Tersedia</span></div>
        <?php if (! $events): ?>
            <div class="tk-empty"><?= icon('calendar-plus') ?><div class="fs-16 fw-semibold">Belum ada acara</div><a href="<?= site_url('admin/events/new') ?>" class="btn btn-primary">Buat acara pertama</a></div>
        <?php endif ?>
        <?php foreach ($events as $e):
            $isToday = $e['event_date'] === date('Y-m-d');
            [$st, $tone, $ic] = $e['status'] === 'draft' ? ['Draft', 'neutral', 'pencil'] : ($isToday ? ['Berlangsung', 'success', 'check-lg'] : ['Dijual', 'info', 'eye']);
            $q = max(1, (int) $e['quota']);
            $avail = max(0, $e['quota'] - $e['sold'] - $e['reserved']);
        ?>
            <article class="tk-card d-flex flex-column" style="padding:18px 20px;gap:12px">
                <div class="d-flex flex-wrap justify-content-between gap-2 align-items-start">
                    <div class="d-flex gap-3 align-items-center">
                        <?= event_cover($e, 'thumb44', 20) ?>
                        <div class="d-flex flex-column" style="gap:2px"><h3 class="fs-15 fw-bold m-0"><a href="<?= site_url('admin/events/' . $e['id'] . '/edit') ?>" class="text-ink"><?= esc($e['event_name']) ?></a></h3><span class="fs-12 text-n1"><?= $isToday ? 'Hari ini, ' . jam($e['start_time']) : tgl($e['event_date'], 'day') ?> · <?= esc($e['city']) ?></span></div>
                    </div>
                    <span class="tk-badge tone-<?= $tone ?>"><?= icon($ic) ?><?= $st ?></span>
                </div>
                <div class="tk-stockbar sm" role="img" aria-label="<?= $e['sold'] ?> terjual, <?= $e['reserved'] ?> direservasi, <?= $avail ?> tersedia dari <?= $e['quota'] ?>">
                    <div class="sold" style="width:<?= round($e['sold'] / $q * 100, 1) ?>%"></div><div class="res" style="width:<?= round($e['reserved'] / $q * 100, 1) ?>%"></div><div class="free"></div>
                </div>
                <dl class="tk-stats five">
                    <div><dt>Kuota</dt><dd><?= $e['quota'] ? nf($e['quota']) : '—' ?></dd></div>
                    <div><dt>Terjual</dt><dd><?= nf($e['sold']) ?></dd></div>
                    <div><dt>Tersedia</dt><dd><?= $e['quota'] ? nf($avail) : '—' ?></dd></div>
                    <div><dt>Pendapatan</dt><dd><?= rupiah_short($e['revenue']) ?></dd></div>
                    <div><dt>Check-in</dt><dd><?= $e['checked'] ? nf($e['checked']) : '—' ?></dd></div>
                </dl>
            </article>
        <?php endforeach ?>
    </section>

    <section class="col-xl-4" aria-labelledby="att-h">
        <div class="tk-card d-flex flex-column" style="padding:20px;gap:16px">
            <div class="d-flex flex-column" style="gap:2px"><h2 id="att-h" class="fs-16 fw-bold m-0">Statistik kehadiran</h2>
                <span class="fs-12 text-n1"><?= $focus ? esc($focus['event_name']) . ' · ' . ($focus['event_date'] === date('Y-m-d') ? 'berlangsung hari ini' : tgl($focus['event_date'], 'day')) : 'Belum ada acara dengan peserta' ?></span></div>
            <?php if ($focus): ?>
                <div class="d-flex align-items-baseline gap-2"><span class="fw-800" style="font-size:36px"><?= nf($att['checked_in']) ?></span><span class="fs-13 text-n1">dari <?= nf($att['total']) ?> peserta sudah check-in</span></div>
                <div class="tk-progress ok h10"><div style="width:<?= $att['pct'] ?>%"></div></div>
                <div class="d-flex flex-column" style="gap:12px;padding-top:4px;border-top:1px solid var(--tk-hairline)">
                    <?php foreach ($byCat as $c): $pct = $c['total'] > 0 ? round($c['inn'] / $c['total'] * 100) : 0; ?>
                        <div class="d-flex flex-column gap-2"><div class="d-flex justify-content-between fs-13"><span class="fw-semibold"><?= esc($c['name']) ?></span><span class="tabular"><?= nf($c['inn']) ?>/<?= nf($c['total']) ?> · <?= $pct ?>%</span></div><div class="tk-progress ok"><div style="width:<?= $pct ?>%"></div></div></div>
                    <?php endforeach ?>
                </div>
                <div class="d-flex flex-column gap-2" style="padding-top:12px;border-top:1px solid var(--tk-hairline)">
                    <span class="fs-13 fw-bold">Check-in terakhir</span>
                    <?php if (! $recent): ?><span class="fs-13 text-n1">Belum ada check-in.</span><?php endif ?>
                    <?php foreach ($recent as $r): ?>
                        <div class="d-flex justify-content-between gap-2 fs-13"><span><?= esc($r['attendee_name']) ?> <span class="text-n1">· <?= esc($r['ticket_name']) ?></span></span><span class="text-n1 tabular"><?= tgl($r['checkin_time'], 'time') ?></span></div>
                    <?php endforeach ?>
                </div>
                <a href="<?= site_url('admin/checkins?event=' . $focus['id']) ?>" class="btn btn-outline">Lihat rekap kehadiran</a>
            <?php endif ?>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
