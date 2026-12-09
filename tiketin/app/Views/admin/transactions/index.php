<?= $this->extend('layouts/admin') ?>

<?php
$group  = $tab === 'bookings' ? 'booking' : 'payment';
$qs     = static fn (array $o = []) => http_build_query(array_filter(array_merge(['q' => $q, 'event' => $event ?: null, 'status' => $status ?: null], $o), static fn ($v) => $v !== null && $v !== ''));
$base   = site_url('admin/' . $tab);
$isAdm  = user_role() === 'admin';
?>

<?= $this->section('header') ?>
<header class="tk-page-header">
    <div class="d-flex flex-column" style="gap:2px">
        <h1>Transaksi</h1>
        <span class="sub">Pantau pemesanan dan pembayaran, verifikasi transfer manual, dan proses refund.</span>
    </div>
    <a href="<?= site_url('admin/transactions/export?' . $qs(['tab' => $tab])) ?>" class="btn btn-outline"><?= icon('file-earmark-spreadsheet') ?>Ekspor Excel</a>
</header>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<nav class="tk-underline-tabs" aria-label="Jenis transaksi" style="border-bottom:1px solid var(--tk-hairline);margin-top:-8px">
    <a href="<?= site_url('admin/bookings') ?>" class="<?= $tab === 'bookings' ? 'active' : '' ?>" <?= $tab === 'bookings' ? 'aria-current="page"' : '' ?>>Pemesanan</a>
    <a href="<?= site_url('admin/payments') ?>" class="<?= $tab === 'payments' ? 'active' : '' ?>" <?= $tab === 'payments' ? 'aria-current="page"' : '' ?>>Pembayaran</a>
</nav>

<div class="d-flex flex-wrap gap-3 justify-content-between align-items-center">
    <div class="tk-chips" role="list" aria-label="Filter status">
        <a role="listitem" href="<?= $base . '?' . $qs(['status' => null]) ?>" class="tk-chip<?= $status === '' ? ' active' : '' ?>">Semua · <?= nf($counts['']) ?></a>
        <?php foreach ($statuses as $s): ?>
            <a role="listitem" href="<?= $base . '?' . $qs(['status' => $s]) ?>" class="tk-chip<?= $status === $s ? ' active' : '' ?>"><?= status_meta($group, $s)['label'] ?> · <?= nf($counts[$s]) ?></a>
        <?php endforeach ?>
    </div>
    <form method="get" class="d-flex flex-wrap gap-2">
        <?php if ($status): ?><input type="hidden" name="status" value="<?= esc($status) ?>"><?php endif ?>
        <label for="tx-ev" class="visually-hidden">Acara</label>
        <select id="tx-ev" name="event" class="form-select" style="width:220px" data-autosubmit>
            <option value="">Semua acara</option>
            <?php foreach ($events as $ev): ?><option value="<?= $ev['id'] ?>" <?= $event === (int) $ev['id'] ? 'selected' : '' ?>><?= esc($ev['event_name']) ?></option><?php endforeach ?>
        </select>
        <div class="input-icon"><?= icon('search') ?><label for="tx-q" class="visually-hidden">Cari</label>
            <input id="tx-q" name="q" type="search" class="form-control" style="width:260px" placeholder="<?= $tab === 'bookings' ? 'Kode booking, nama, email' : 'Referensi, kode booking, nama' ?>" value="<?= esc($q) ?>"></div>
    </form>
</div>

<div class="row g-4 align-items-start">
    <section class="<?= $detail ? 'col-xxl-8 col-xl-7' : 'col-12' ?> d-flex flex-column" style="gap:16px" aria-label="Daftar <?= $tab === 'bookings' ? 'pemesanan' : 'pembayaran' ?>">
        <div class="tk-table-wrap">
            <table class="tk-table" style="min-width:<?= $detail ? 720 : 900 ?>px">
                <?php if ($tab === 'bookings'): ?>
                    <thead><tr><th>Kode booking</th><th>Pelanggan</th><th>Acara</th><th class="num">Tiket</th><th class="num">Total</th><th>Status</th><?php if (! $detail): ?><th>Tanggal</th><?php endif ?></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): $sel = $detail && $detail['booking']['id'] === $r['id']; ?>
                        <tr class="<?= $sel ? 'sel' : '' ?>">
                            <td class="mono"><a href="<?= $base . '?' . $qs(['open' => $r['booking_code'], 'page' => service('request')->getGet('page')]) ?>" <?= $sel ? 'aria-current="true"' : '' ?>><?= esc($r['booking_code']) ?></a></td>
                            <td><div class="d-flex flex-column"><span class="fw-semibold"><?= esc($r['buyer_name']) ?></span><span class="text-n1 fs-12"><?= esc($r['buyer_email']) ?></span></div></td>
                            <td><?= esc($r['event_name']) ?></td>
                            <td class="num"><?= (int) $r['qty'] ?></td>
                            <td class="num fw-semibold"><?= (float) $r['total_amount'] > 0 ? rupiah($r['total_amount']) : 'Gratis' ?></td>
                            <td><?= status_badge('booking', $r['status']) ?></td>
                            <?php if (! $detail): ?><td class="text-nowrap text-n1"><?= tgl($r['booking_date'], 'dt') ?></td><?php endif ?>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                <?php else: ?>
                    <thead><tr><th>Referensi</th><th>Kode booking</th><th>Metode</th><th class="num">Nominal</th><th>Status</th><?php if (! $detail): ?><th>Dibuat</th><?php endif ?></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): $sel = $detail && $detail['booking']['booking_code'] === $r['booking_code']; ?>
                        <tr class="<?= $sel ? 'sel' : '' ?>">
                            <td class="mono"><a href="<?= $base . '?' . $qs(['open' => $r['booking_code'], 'page' => service('request')->getGet('page')]) ?>"><?= esc($r['payment_reference']) ?></a></td>
                            <td class="mono"><?= esc($r['booking_code']) ?><br><span class="text-n1 fs-12" style="font-family:inherit"><?= esc($r['buyer_name']) ?></span></td>
                            <td><?= esc(\App\Services\PaymentService::methodLabel($r)) ?><?= $r['proof_file'] ? ' <span class="tk-badge sm tone-info">' . icon('paperclip') . 'Bukti</span>' : '' ?></td>
                            <td class="num fw-semibold"><?= rupiah($r['amount']) ?></td>
                            <td><?= status_badge('payment', $r['payment_status']) ?></td>
                            <?php if (! $detail): ?><td class="text-nowrap text-n1"><?= tgl($r['created_at'], 'dt') ?></td><?php endif ?>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                <?php endif ?>
                <?php if (! $rows): ?><tbody><tr><td colspan="7" class="text-center text-n1" style="padding:32px">Tidak ada transaksi yang cocok dengan filter.</td></tr></tbody><?php endif ?>
            </table>
        </div>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 fs-13 text-n1">
            <span>Menampilkan <?= count($rows) ?> dari <?= nf($pager->getTotal()) ?> transaksi</span>
            <?= $pager->links('default', 'tk') ?>
        </div>
    </section>

    <?php if ($detail): $b = $detail['booking']; $p = $detail['payment']; ?>
        <aside class="col-xxl-4 col-xl-5" aria-labelledby="dt-h">
            <div class="tk-card" style="position:sticky;top:16px">
                <div class="tk-card-header">
                    <div class="d-flex flex-column" style="gap:2px"><span class="fs-12 text-n1">Detail transaksi</span><h2 id="dt-h" class="mono" style="font-size:16px"><?= esc($b['booking_code']) ?></h2></div>
                    <a href="<?= $base . '?' . $qs() ?>" class="btn btn-ghost btn-icon" aria-label="Tutup detail"><?= icon('x-lg') ?></a>
                </div>
                <div class="tk-card-body d-flex flex-column" style="gap:20px">
                    <div class="d-flex flex-wrap gap-2"><?= status_badge('booking', $b['status'], 'Booking: ' . status_meta('booking', $b['status'])['label']) ?><?php if ($p): ?><?= status_badge('payment', $p['payment_status'], 'Bayar: ' . status_meta('payment', $p['payment_status'])['label']) ?><?php endif ?></div>
                    <dl class="tk-dl">
                        <div><dt>Pelanggan</dt><dd><?= esc($b['buyer_name']) ?></dd></div>
                        <div><dt>Email</dt><dd><?= esc($b['buyer_email']) ?></dd></div>
                        <div><dt>Telepon</dt><dd><?= esc($b['buyer_phone'] ?: '—') ?></dd></div>
                        <div><dt>Acara</dt><dd><?= esc($b['event_name']) ?></dd></div>
                        <div><dt>Tanggal acara</dt><dd><?= tgl($b['event_date']) ?></dd></div>
                        <div><dt>Dipesan</dt><dd><?= tgl($b['booking_date'], 'dt') ?></dd></div>
                        <?php if ($b['status'] === 'pending'): ?><div><dt>Batas bayar</dt><dd><?= tgl($b['expired_at'], 'dt') ?></dd></div><?php endif ?>
                        <?php if ($b['paid_at']): ?><div><dt>Dibayar</dt><dd><?= tgl($b['paid_at'], 'dt') ?></dd></div><?php endif ?>
                        <?php if ($p): ?>
                            <div><dt>Referensi</dt><dd class="mono"><?= esc($p['payment_reference']) ?></dd></div>
                            <div><dt>Metode</dt><dd><?= esc(\App\Services\PaymentService::methodLabel($p)) ?></dd></div>
                            <?php if ($p['va_number']): ?><div><dt>No. VA</dt><dd class="mono"><?= esc($p['va_number']) ?></dd></div><?php endif ?>
                        <?php endif ?>
                    </dl>

                    <div class="d-flex flex-column gap-2" style="padding-top:16px;border-top:1px solid var(--tk-hairline)">
                        <?php foreach ($detail['items'] as $it): ?>
                            <div class="tk-summary-row fs-13"><span><?= esc($it['ticket_name']) ?> × <?= (int) $it['quantity'] ?> <span class="text-n1">@ <?= rupiah($it['unit_price']) ?></span></span><span class="tabular"><?= rupiah($it['subtotal']) ?></span></div>
                        <?php endforeach ?>
                        <div class="tk-summary-row fs-13"><span class="text-n1">Biaya admin</span><span class="tabular"><?= rupiah($b['admin_fee']) ?></span></div>
                        <?php if ((float) $b['discount'] > 0): ?><div class="tk-summary-row fs-13"><span class="text-n1">Diskon</span><span class="tabular">−<?= rupiah($b['discount']) ?></span></div><?php endif ?>
                        <div class="tk-summary-row fs-15 fw-bold"><span>Total</span><span class="tabular"><?= rupiah($b['total_amount']) ?></span></div>
                    </div>

                    <?php if ($detail['tickets']): ?>
                        <div class="d-flex flex-column gap-2" style="padding-top:16px;border-top:1px solid var(--tk-hairline)">
                            <span class="fs-13 fw-bold">E-ticket (<?= count($detail['tickets']) ?>)</span>
                            <?php foreach ($detail['tickets'] as $t): ?>
                                <div class="d-flex justify-content-between align-items-center gap-2 fs-13"><span><span class="mono"><?= esc($t['ticket_code']) ?></span> <span class="text-n1">· <?= esc($t['attendee_name']) ?></span></span><?= status_badge('ticket', $t['status'], null, 'sm') ?></div>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>

                    <?php if ($p && $p['proof_file']): ?>
                        <a href="<?= site_url('admin/payments/' . $p['id'] . '/proof') ?>" target="_blank" rel="noopener" class="btn btn-outline"><?= icon('paperclip') ?>Lihat bukti transfer</a>
                    <?php endif ?>

                    <div class="d-flex flex-column gap-2" style="padding-top:16px;border-top:1px solid var(--tk-hairline)">
                        <span class="fs-13 fw-bold">Log payment gateway</span>
                        <?php if (! $detail['logs']): ?><span class="fs-12 text-n1">Belum ada notifikasi dari gateway.</span><?php endif ?>
                        <ol class="tk-timeline">
                            <?php foreach ($detail['logs'] as $l): ?>
                                <li><span class="dot" style="<?= $l['signature_valid'] ? 'background:var(--ok-fg)' : 'background:var(--danger-fg)' ?>"></span>
                                    <div class="d-flex flex-column"><span class="fw-semibold"><?= esc($l['notes'] ?: $l['event_type']) ?></span><span class="text-n1"><?= tgl($l['processed_at'] ?? $l['created_at'], 'dt') ?> · <?= esc($l['event_type']) ?><?= $l['signature_valid'] ? '' : ' · signature tidak valid' ?></span></div></li>
                            <?php endforeach ?>
                        </ol>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        <?php if ($isAdm && $p && $p['payment_status'] === 'pending' && $b['status'] === 'pending'): ?>
                            <form action="<?= site_url('admin/payments/' . $p['id'] . '/verify') ?>" method="post" class="m-0" data-confirm="Verifikasi pembayaran ini?" data-confirm-body="Booking <?= esc($b['booking_code'], 'attr') ?> akan ditandai Paid dan e-ticket diterbitkan. Pastikan dana <?= rupiah($p['amount']) ?> sudah diterima." data-confirm-ok="Verifikasi" data-confirm-tone="primary">
                                <?= csrf_field() ?><button type="submit" class="btn btn-primary w-100"><?= icon('patch-check') ?>Verifikasi manual</button>
                            </form>
                        <?php endif ?>
                        <?php if ($b['status'] === 'paid'): ?>
                            <form action="<?= site_url('admin/bookings/' . $b['id'] . '/resend') ?>" method="post" class="m-0">
                                <?= csrf_field() ?><button type="submit" class="btn btn-outline w-100"><?= icon('envelope') ?>Kirim ulang e-ticket</button>
                            </form>
                            <?php if ($isAdm): ?>
                                <form action="<?= site_url('admin/bookings/' . $b['id'] . '/refund') ?>" method="post" class="m-0" data-confirm="Proses refund?" data-confirm-body="Booking <?= esc($b['booking_code'], 'attr') ?> akan berstatus Refunded, e-ticket yang belum digunakan dibatalkan, dan stok dikembalikan. Pengembalian dana dilakukan di luar sistem." data-confirm-ok="Proses refund">
                                    <?= csrf_field() ?><button type="submit" class="btn btn-outline-danger-tk w-100"><?= icon('arrow-counterclockwise') ?>Ajukan refund</button>
                                </form>
                            <?php endif ?>
                        <?php endif ?>
                    </div>
                </div>
            </div>
        </aside>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
