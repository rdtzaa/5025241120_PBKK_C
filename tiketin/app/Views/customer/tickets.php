<?= $this->extend('layouts/customer') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column" style="padding:8px 0 40px;gap:24px">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div class="d-flex flex-column gap-1">
            <h1 class="fs-26 fw-800 m-0" style="line-height:1.4">Tiket saya</h1>
            <p class="fs-14 text-n1 m-0">E-ticket aktif dan riwayat pemesananmu.</p>
        </div>
        <div class="tk-segment lg" role="tablist" aria-label="Tampilan">
            <a href="<?= site_url('customer/tickets') ?>" role="tab" aria-selected="<?= $tab === 'active' ? 'true' : 'false' ?>" class="<?= $tab === 'active' ? 'active' : '' ?>">Tiket aktif</a>
            <a href="<?= site_url('customer/tickets?tab=history') ?>" role="tab" aria-selected="<?= $tab === 'history' ? 'true' : 'false' ?>" class="<?= $tab === 'history' ? 'active' : '' ?>">Riwayat pemesanan</a>
        </div>
    </div>

    <?= $this->include('partials/flash') ?>

    <?php if ($tab === 'active'): ?>
        <?php if (! $tickets): ?>
            <div class="tk-empty">
                <?= icon('ticket-perforated') ?>
                <div class="fs-16 fw-semibold">Belum ada e-ticket aktif</div>
                <div class="fs-13 text-n1">E-ticket muncul di sini setelah pembayaran terverifikasi.</div>
                <a href="<?= site_url('events') ?>" class="btn btn-primary">Jelajahi acara</a>
            </div>
        <?php endif ?>
        <div class="d-flex flex-column" style="gap:16px">
            <?php foreach ($tickets as $t): $faded = $t['status'] !== 'valid'; ?>
                <article class="tk-ticket-row">
                    <div class="strip" style="background:<?= esc($t['color'], 'attr') ?>"></div>
                    <div class="qr">
                        <div class="tk-qr<?= $faded ? ' faded' : '' ?>" style="width:104px;height:104px"><?= service('qrcode')->svg($t['qr_token'], $faded) ?></div>
                    </div>
                    <div class="info">
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <?= status_badge('ticket', $t['status']) ?>
                            <span class="tk-tag"><?= esc($t['ticket_name']) ?></span>
                        </div>
                        <h2 class="fs-18 fw-bold m-0" style="line-height:1.4"><?= esc($t['event_name']) ?></h2>
                        <div class="fs-13 text-n1"><?= tgl($t['event_date'], 'day') ?> · <?= jam($t['start_time']) ?> WIB · <?= esc($t['city']) ?></div>
                        <div class="fs-13 text-n1">Peserta <strong class="text-ink"><?= esc($t['attendee_name']) ?></strong> · Kode <span class="mono text-ink"><?= esc($t['ticket_code']) ?></span></div>
                    </div>
                    <div class="actions">
                        <a href="<?= site_url('customer/tickets/' . $t['ticket_code']) ?>" class="btn btn-primary" style="min-height:44px">Lihat e-ticket</a>
                        <a href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>" class="btn btn-outline" style="min-height:44px"><?= icon('download') ?>Unduh PDF</a>
                    </div>
                </article>
            <?php endforeach ?>
        </div>

    <?php else: ?>
        <div class="d-flex flex-column" style="gap:12px">
            <div class="tk-chips" role="group" aria-label="Filter status">
                <?php foreach (['all' => 'Semua', 'paid' => 'Paid', 'pending' => 'Pending', 'expired' => 'Expired', 'cancelled' => 'Cancelled', 'refunded' => 'Refunded'] as $k => $l): ?>
                    <a href="<?= site_url('customer/tickets?tab=history' . ($k === 'all' ? '' : '&status=' . $k)) ?>" class="tk-chip<?= $filter === $k ? ' active' : '' ?>" aria-pressed="<?= $filter === $k ? 'true' : 'false' ?>"><?= $l ?></a>
                <?php endforeach ?>
            </div>
            <?php if (! $bookings): ?>
                <div class="tk-empty"><?= icon('receipt') ?><div class="fs-16 fw-semibold">Belum ada pemesanan<?= $filter !== 'all' ? ' dengan status ini' : '' ?></div></div>
            <?php else: ?>
                <div class="tk-table-wrap">
                    <table class="tk-table fs-14" style="min-width:860px">
                        <thead><tr><th scope="col">Kode booking</th><th scope="col">Acara</th><th scope="col">Tanggal pesan</th><th scope="col">Tiket</th><th scope="col" class="num">Total</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Aksi</span></th></tr></thead>
                        <tbody>
                        <?php foreach ($bookings as $b):
                            $pay = $payBy[$b['id']] ?? null;
                            if ($b['status'] === 'pending') {
                                $href = $pay && $pay['payment_status'] === 'pending' ? site_url('customer/payments/' . $pay['payment_reference']) : site_url('customer/bookings/' . $b['booking_code']);
                                $act  = 'Bayar sekarang';
                            } else {
                                $href = $pay ? site_url('customer/payments/' . $pay['payment_reference']) : site_url('customer/bookings/' . $b['booking_code']);
                                $act  = 'Detail';
                            }
                        ?>
                            <tr>
                                <td class="mono fs-13"><?= esc($b['booking_code']) ?></td>
                                <td class="fw-semibold"><?= esc($b['event_name']) ?></td>
                                <td class="text-n1"><?= tgl($b['booking_date']) ?></td>
                                <td class="text-n1"><?= esc(implode(', ', $itemsBy[$b['id']] ?? [])) ?></td>
                                <td class="num fw-semibold"><?= rupiah($b['total_amount']) ?></td>
                                <td><?= status_badge('booking', $b['status']) ?></td>
                                <td class="text-end"><a href="<?= $href ?>" class="fw-semibold text-nowrap"><?= $act ?></a></td>
                            </tr>
                        <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
        </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
