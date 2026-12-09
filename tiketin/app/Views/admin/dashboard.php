<?= $this->extend('layouts/admin') ?>

<?= $this->section('header') ?>
<header class="tk-page-header">
    <div class="d-flex flex-column" style="gap:2px">
        <h1>Dashboard</h1>
        <span class="sub">Ringkasan seluruh acara · <?= tgl($from, 'dm') ?> – <?= tgl(date('Y-m-d')) ?></span>
    </div>
    <form method="get" class="d-flex flex-wrap gap-2 align-items-center">
        <label for="period" class="visually-hidden">Periode</label>
        <select id="period" name="period" class="form-select" style="min-height:42px;width:auto" data-autosubmit>
            <option value="14" <?= $period === '14' ? 'selected' : '' ?>>14 hari terakhir</option>
            <option value="30" <?= $period === '30' ? 'selected' : '' ?>>30 hari terakhir</option>
            <option value="month" <?= $period === 'month' ? 'selected' : '' ?>>Bulan ini</option>
        </select>
        <a href="<?= site_url('admin/events/new') ?>" class="btn btn-primary"><?= icon('plus-lg') ?>Tambah acara</a>
    </form>
</header>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$txRate = $kpi['tx'] > 0 ? round($kpi['tx_paid'] / $kpi['tx'] * 100) : 0;
$catMax = $cats ? max(array_column($cats, 'v')) : 1;
$catSum = array_sum(array_column($cats, 'v')) ?: 1;
$todayPct = (int) ($today['total'] ?? 0) > 0 ? round($today['inn'] / $today['total'] * 100) : 0;
?>
<section aria-label="Ringkasan" class="tk-kpi-grid">
    <?php foreach ([
        ['Total acara', nf($kpi['total_events']), $kpi['live_events'] . ' sedang tayang', 'calendar-event'],
        ['Tiket terjual', nf($kpi['sold']), $label, 'ticket-perforated'],
        ['Transaksi', nf($kpi['tx']), $txRate . '% berhasil dibayar', 'credit-card'],
        ['Pendapatan', rupiah_short($kpi['revenue']), 'Setelah diskon, termasuk biaya admin', 'cash-stack'],
        ['Check-in', nf($kpi['checkins_today']), 'Hari ini, ' . $kpi['checkin_events'] . ' acara', 'check2-circle'],
    ] as [$l, $v, $n, $ic]): ?>
        <div class="tk-kpi"><div class="label"><?= $l ?><?= icon($ic) ?></div><span class="value"><?= $v ?></span><span class="note"><?= esc($n) ?></span></div>
    <?php endforeach ?>
</section>

<div class="row g-4">
    <section class="col-xl-8" aria-labelledby="sales-h">
        <div class="tk-card h-100 d-flex flex-column" style="padding:20px 24px;gap:12px">
            <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2">
                <div class="d-flex flex-column" style="gap:2px"><h2 id="sales-h" class="fs-16 fw-bold m-0">Tiket terjual per hari</h2><span class="fs-12 text-n1">Total <?= nf(array_sum(array_column($series, 'v'))) ?> tiket dalam <?= count($series) ?> hari</span></div>
                <button type="button" class="btn btn-outline btn-sm" id="toggleTable" aria-pressed="false" style="min-height:40px">Lihat tabel</button>
            </div>
            <div id="chartWrap" style="position:relative;height:240px"><canvas id="salesChart" role="img" aria-label="Grafik garis tiket terjual per hari"></canvas></div>
            <div id="tableWrap" hidden style="max-height:240px;overflow:auto;border:1px solid var(--tk-hairline);border-radius:4px">
                <table class="tk-table"><thead><tr><th>Tanggal</th><th class="num">Tiket terjual</th></tr></thead>
                    <tbody><?php foreach ($series as $s): ?><tr><td><?= tgl($s['date']) ?></td><td class="num"><?= nf($s['v']) ?></td></tr><?php endforeach ?></tbody></table>
            </div>
        </div>
    </section>

    <section class="col-xl-4" aria-labelledby="cat-h">
        <div class="tk-card h-100 d-flex flex-column" style="padding:20px 24px;gap:16px">
            <div class="d-flex flex-column" style="gap:2px"><h2 id="cat-h" class="fs-16 fw-bold m-0">Penjualan per kategori tiket</h2><span class="fs-12 text-n1">Tiket terjual, <?= esc(strtolower($label)) ?></span></div>
            <?php if (! $cats): ?><div class="fs-13 text-n1">Belum ada penjualan pada periode ini.</div><?php endif ?>
            <?php foreach ($cats as $c): ?>
                <div class="d-flex flex-column gap-2">
                    <div class="d-flex justify-content-between fs-13"><span class="fw-semibold"><?= esc($c['name']) ?></span><span class="tabular"><?= nf($c['v']) ?> · <?= round($c['v'] / $catSum * 100) ?>%</span></div>
                    <div class="tk-progress accent"><div style="width:<?= round($c['v'] / $catMax * 100, 1) ?>%"></div></div>
                </div>
            <?php endforeach ?>
            <div class="mt-auto d-flex flex-column gap-1" style="padding-top:12px;border-top:1px solid var(--tk-hairline)">
                <span class="fs-13 fw-semibold">Check-in hari ini</span>
                <span class="fs-22 fw-800"><?= nf($today['inn'] ?? 0) ?> <span class="fs-13 fw-medium text-n1">dari <?= nf($today['total'] ?? 0) ?> tiket · <?= $todayPct ?>%</span></span>
                <div class="tk-progress ok h8"><div style="width:<?= $todayPct ?>%"></div></div>
                <a href="<?= site_url('admin/checkins') ?>" class="fs-13 fw-semibold mt-1">Lihat rekap kehadiran</a>
            </div>
        </div>
    </section>
</div>

<div class="row g-4">
    <section class="col-xl-8" aria-labelledby="tx-h">
        <div class="tk-card h-100">
            <div class="tk-card-header"><h2 id="tx-h">Transaksi terbaru</h2><a href="<?= site_url('admin/bookings') ?>" class="fs-14 fw-semibold">Lihat semua</a></div>
            <div style="overflow-x:auto">
                <table class="tk-table plain" style="min-width:620px">
                    <thead><tr><th style="padding-left:24px">Kode</th><th>Pelanggan</th><th>Acara</th><th class="num">Total</th><th style="padding-right:24px">Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $b): ?>
                        <tr>
                            <td class="mono" style="padding-left:24px"><a href="<?= site_url('admin/bookings?open=' . $b['booking_code']) ?>"><?= esc($b['booking_code']) ?></a></td>
                            <td><?= esc($b['customer_name']) ?></td>
                            <td><?= esc($b['event_name']) ?></td>
                            <td class="num fw-semibold"><?= rupiah($b['total_amount']) ?></td>
                            <td style="padding-right:24px"><?= status_badge('booking', $b['status']) ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
    <section class="col-xl-4" aria-labelledby="pop-h">
        <div class="tk-card h-100">
            <div class="tk-card-header"><h2 id="pop-h">Acara populer</h2></div>
            <ol class="list-unstyled m-0 d-flex flex-column" style="padding:8px 24px 16px">
                <?php foreach ($popular as $p): $w = $p['quota'] > 0 ? round($p['sold'] / $p['quota'] * 100, 1) : 0; ?>
                    <li class="d-flex flex-column gap-2" style="padding:10px 0;border-bottom:1px solid var(--tk-raised)">
                        <div class="d-flex justify-content-between gap-2 fs-13"><span class="fw-semibold"><?= esc($p['event_name']) ?></span><span class="text-nowrap tabular"><?= nf($p['sold']) ?>/<?= nf($p['quota']) ?></span></div>
                        <div class="tk-progress"><div style="width:<?= $w ?>%"></div></div>
                    </li>
                <?php endforeach ?>
            </ol>
        </div>
    </section>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function () {
    const data = <?= json_encode(array_map(static fn ($s) => ['x' => $s['label'], 'y' => $s['v']], $series)) ?>;
    const ctx = document.getElementById('salesChart');
    if (window.Chart && ctx) {
        new Chart(ctx, {
            type: 'line',
            data: { labels: data.map(d => d.x), datasets: [{ data: data.map(d => d.y), borderColor: '#1932B9', backgroundColor: 'rgba(25,50,185,0.08)', fill: true, tension: 0, borderWidth: 2, pointRadius: 0, pointHoverRadius: 5, pointHoverBackgroundColor: '#1932B9', pointHoverBorderColor: '#fff', pointHoverBorderWidth: 2 }] },
            options: {
                maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false }, tooltip: { backgroundColor: '#172029', titleColor: '#CECECE', bodyFont: { family: 'Poppins', weight: '700', size: 14 }, titleFont: { family: 'Poppins', weight: '500' }, padding: 10, cornerRadius: 4, displayColors: false, callbacks: { label: (c) => c.parsed.y + ' tiket' } } },
                scales: {
                    x: { grid: { display: false }, border: { color: '#CECECE' }, ticks: { color: '#373737', font: { family: 'Poppins', size: 11 }, maxTicksLimit: 7, maxRotation: 0 } },
                    y: { beginAtZero: true, grid: { color: '#EEEEEF' }, border: { display: false }, ticks: { color: '#373737', font: { family: 'Poppins', size: 11 }, maxTicksLimit: 4, precision: 0 } }
                }
            }
        });
    }
    const btn = document.getElementById('toggleTable');
    btn.addEventListener('click', () => {
        const showTable = document.getElementById('tableWrap').hidden;
        document.getElementById('tableWrap').hidden = !showTable;
        document.getElementById('chartWrap').hidden = showTable;
        btn.textContent = showTable ? 'Lihat grafik' : 'Lihat tabel';
        btn.setAttribute('aria-pressed', showTable ? 'true' : 'false');
    });
})();
</script>
<?= $this->endSection() ?>
