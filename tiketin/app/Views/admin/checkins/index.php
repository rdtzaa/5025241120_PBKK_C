<?= $this->extend('layouts/admin') ?>

<?= $this->section('header') ?>
<header class="tk-page-header">
    <div class="d-flex flex-column" style="gap:2px">
        <h1>Check-in</h1>
        <span class="sub">Rekap kehadiran dan riwayat validasi QR Code per acara.</span>
    </div>
    <form method="get" class="d-flex flex-wrap gap-2 align-items-center">
        <label for="ci-ev" class="visually-hidden">Acara</label>
        <select id="ci-ev" name="event" class="form-select" style="min-width:280px" data-autosubmit>
            <?php if (! $events): ?><option value="">Belum ada acara published</option><?php endif ?>
            <?php foreach ($events as $ev): ?>
                <option value="<?= $ev['id'] ?>" <?= $event && (int) $event['id'] === (int) $ev['id'] ? 'selected' : '' ?>><?= esc($ev['event_name']) ?> · <?= $ev['event_date'] === date('Y-m-d') ? 'Hari ini' : tgl($ev['event_date']) ?></option>
            <?php endforeach ?>
        </select>
        <?php if ($event): ?><a href="<?= site_url('officer/scan/' . $event['id']) ?>" class="btn btn-primary"><?= icon('qr-code-scan') ?>Buka pemindai</a><?php endif ?>
    </form>
</header>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (! $event): ?>
    <div class="tk-empty"><?= icon('qr-code-scan') ?><div class="fs-16 fw-semibold">Belum ada acara untuk direkap</div></div>
<?php else: $notYet = max(0, (int) $att['total'] - (int) $att['checked_in']); ?>
<section class="tk-kpi-grid" aria-label="Ringkasan kehadiran">
    <div class="tk-kpi"><div class="label">Peserta terdaftar<?= icon('people') ?></div><span class="value"><?= nf($att['total']) ?></span><span class="note">E-ticket valid + sudah dipakai</span></div>
    <div class="tk-kpi"><div class="label">Sudah check-in<?= icon('check2-circle') ?></div><span class="value"><?= nf($att['checked_in']) ?></span><span class="note"><?= $att['pct'] ?>% dari peserta</span></div>
    <div class="tk-kpi"><div class="label">Belum hadir<?= icon('hourglass-split') ?></div><span class="value"><?= nf($notYet) ?></span><span class="note"><?= tgl($event['event_date'], 'day') ?></span></div>
    <div class="tk-kpi"><div class="label">Pindaian ditolak<?= icon('x-octagon') ?></div><span class="value"><?= nf($stats['rejected']) ?></span><span class="note">dari <?= nf($stats['success'] + $stats['rejected']) ?> pindaian</span></div>
</section>

<div class="row g-4 align-items-start">
    <section class="col-xl-4" aria-labelledby="cat-h">
        <div class="tk-card d-flex flex-column" style="padding:20px;gap:16px">
            <h2 id="cat-h" class="fs-16 fw-bold m-0">Kehadiran per kategori</h2>
            <div class="d-flex align-items-baseline gap-2"><span class="fw-800" style="font-size:36px"><?= $att['pct'] ?>%</span><span class="fs-13 text-n1">hadir</span></div>
            <div class="tk-progress ok h10"><div style="width:<?= $att['pct'] ?>%"></div></div>
            <?php foreach ($byCat as $c): $pct = $c['total'] > 0 ? round($c['inn'] / $c['total'] * 100) : 0; ?>
                <div class="d-flex flex-column gap-2"><div class="d-flex justify-content-between fs-13"><span class="fw-semibold"><?= esc($c['name']) ?></span><span class="tabular"><?= nf($c['inn']) ?>/<?= nf($c['total']) ?> · <?= $pct ?>%</span></div><div class="tk-progress ok"><div style="width:<?= $pct ?>%"></div></div></div>
            <?php endforeach ?>
            <a href="<?= site_url('admin/reports?type=attendance&event=' . $event['id']) ?>" class="btn btn-outline"><?= icon('file-earmark-text') ?>Laporan kehadiran</a>
        </div>
    </section>

    <section class="col-xl-8 d-flex flex-column" style="gap:12px" aria-labelledby="log-h">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h2 id="log-h" class="fs-16 fw-bold m-0">Riwayat pindaian</h2>
            <div class="tk-chips">
                <?php foreach (['' => 'Semua', 'success' => 'Berhasil', 'rejected' => 'Ditolak'] as $k => $l): ?>
                    <a href="<?= site_url('admin/checkins?event=' . $event['id'] . ($k ? '&result=' . $k : '')) ?>" class="tk-chip<?= $result === $k ? ' active' : '' ?>"><?= $l ?></a>
                <?php endforeach ?>
            </div>
        </div>
        <div class="tk-table-wrap">
            <table class="tk-table" style="min-width:680px">
                <thead><tr><th>Waktu</th><th>Kode dipindai</th><th>Peserta</th><th>Hasil</th><th>Petugas</th></tr></thead>
                <tbody>
                <?php if (! $logs): ?><tr><td colspan="5" class="text-center text-n1" style="padding:32px">Belum ada pindaian.</td></tr><?php endif ?>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td class="text-nowrap tabular"><?= tgl($l['checkin_time'], 'dt') ?></td>
                        <td class="mono"><?= esc($l['ticket_code'] ?: $l['scanned_code']) ?></td>
                        <td><?= $l['attendee_name'] ? esc($l['attendee_name']) . ' <span class="text-n1">· ' . esc($l['ticket_name']) . '</span>' : '<span class="text-n1">—</span>' ?></td>
                        <td><?= status_badge('checkin', $l['status'], $l['status'] === 'success' ? 'Berhasil' : ($reasons[$l['reason']] ?? 'Ditolak')) ?></td>
                        <td><?= esc($l['officer_name']) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <?php if ($pager): ?><div class="d-flex justify-content-end"><?= $pager->links('default', 'tk') ?></div><?php endif ?>
    </section>
</div>
<?php endif ?>
<?= $this->endSection() ?>
