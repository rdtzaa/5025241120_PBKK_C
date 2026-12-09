<?= $this->extend('layouts/admin') ?>

<?php
$qs   = static fn (array $o = []) => http_build_query(array_filter(array_merge(['q' => $q, 'event' => $event ?: null, 'status' => $status ?: null], $o), static fn ($v) => $v !== null && $v !== ''));
$base = site_url($nav === 'attendees' ? 'admin/attendees' : 'admin/etickets');
?>

<?= $this->section('header') ?>
<header class="tk-page-header">
    <div class="d-flex flex-column" style="gap:2px">
        <h1><?= $nav === 'attendees' ? 'Peserta' : 'E-ticket' ?></h1>
        <span class="sub">E-ticket terbit otomatis setelah pembayaran berstatus Paid. Satu tiket untuk satu peserta.</span>
    </div>
    <a href="<?= site_url('admin/reports/export?type=attendees&format=xlsx' . ($event ? '&event=' . $event : '')) ?>" class="btn btn-outline"><?= icon('file-earmark-spreadsheet') ?>Ekspor peserta</a>
</header>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-3 justify-content-between align-items-center">
    <div class="tk-chips" role="list" aria-label="Filter status tiket">
        <a role="listitem" href="<?= $base . '?' . $qs(['status' => null]) ?>" class="tk-chip<?= $status === '' ? ' active' : '' ?>">Semua · <?= nf($counts['']) ?></a>
        <?php foreach (['valid', 'used', 'cancelled'] as $s): ?>
            <a role="listitem" href="<?= $base . '?' . $qs(['status' => $s]) ?>" class="tk-chip<?= $status === $s ? ' active' : '' ?>"><?= status_meta('ticket', $s)['label'] ?> · <?= nf($counts[$s]) ?></a>
        <?php endforeach ?>
    </div>
    <form method="get" class="d-flex flex-wrap gap-2">
        <?php if ($status): ?><input type="hidden" name="status" value="<?= esc($status) ?>"><?php endif ?>
        <label for="et-ev" class="visually-hidden">Acara</label>
        <select id="et-ev" name="event" class="form-select" style="width:220px" data-autosubmit>
            <option value="">Semua acara</option>
            <?php foreach ($events as $ev): ?><option value="<?= $ev['id'] ?>" <?= $event === (int) $ev['id'] ? 'selected' : '' ?>><?= esc($ev['event_name']) ?></option><?php endforeach ?>
        </select>
        <div class="input-icon"><?= icon('search') ?><label for="et-q" class="visually-hidden">Cari</label>
            <input id="et-q" name="q" type="search" class="form-control" style="width:260px" placeholder="Kode tiket, nama, email, booking" value="<?= esc($q) ?>"></div>
    </form>
</div>

<div class="tk-table-wrap">
    <table class="tk-table" style="min-width:960px">
        <thead><tr><th>Kode tiket</th><th>Peserta</th><th>Acara</th><th>Kategori</th><th>Booking</th><th>Status</th><th>Check-in</th></tr></thead>
        <tbody>
        <?php if (! $rows): ?><tr><td colspan="7" class="text-center text-n1" style="padding:32px">Tidak ada e-ticket yang cocok.</td></tr><?php endif ?>
        <?php foreach ($rows as $t): ?>
            <tr>
                <td class="mono"><?= esc($t['ticket_code']) ?></td>
                <td><div class="d-flex flex-column"><span class="fw-semibold"><?= esc($t['attendee_name']) ?></span><span class="text-n1 fs-12"><?= esc($t['attendee_email'] ?: '—') ?></span></div></td>
                <td><?= esc($t['event_name']) ?><br><span class="text-n1 fs-12"><?= tgl($t['event_date']) ?></span></td>
                <td><?= esc($t['ticket_name']) ?></td>
                <td class="mono"><a href="<?= site_url('admin/bookings?open=' . $t['booking_code']) ?>"><?= esc($t['booking_code']) ?></a></td>
                <td><?= status_badge('ticket', $t['status']) ?></td>
                <td class="text-nowrap"><?= $t['checkin_time'] ? tgl($t['checkin_time'], 'dt') : '<span class="text-n1">—</span>' ?></td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 fs-13 text-n1">
    <span>Menampilkan <?= count($rows) ?> dari <?= nf($pager->getTotal()) ?> e-ticket</span>
    <?= $pager->links('default', 'tk') ?>
</div>
<?= $this->endSection() ?>
