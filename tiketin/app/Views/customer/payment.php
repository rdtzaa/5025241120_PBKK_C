<?= $this->extend('layouts/customer') ?>

<?= $this->section('content') ?>
<?php
$itemsText = implode(', ', array_map(static fn ($i) => $i['ticket_name'] . ' × ' . $i['quantity'], $items));
$qty       = array_sum(array_column($items, 'quantity'));
$method    = $payment ? \App\Services\PaymentService::methodLabel($payment) : '-';
$V = [
    'pending'    => ['#FFFFFF', '#F59E0B', 'clock', 'Pending', 'var(--warn-fg)', 'Menunggu pembayaran', match ($payment['payment_method'] ?? '') {
        'va'      => 'Transfer tepat sesuai total tagihan ke nomor virtual account di bawah.',
        'qris'    => 'Scan QR di bawah dari aplikasi bank atau e-wallet apa pun.',
        'ewallet' => 'Selesaikan pembayaran di aplikasi ' . $method . ' kamu.',
        default   => 'Transfer ke rekening TIKETIN lalu unggah bukti transfer untuk diverifikasi admin.',
    }],
    'paid'       => ['var(--ok-bg)', 'var(--ok-fg)', 'check-lg', 'Paid', 'var(--ok-fg)', 'Pembayaran berhasil', $qty . ' e-ticket sudah diterbitkan dan bisa dilihat di Tiket Saya.'],
    'expired'    => ['var(--tk-raised)', '#373737', 'dash-lg', $booking['status'] === 'cancelled' ? 'Cancelled' : 'Expired', '#373737', $booking['status'] === 'cancelled' ? 'Booking dibatalkan' : 'Batas waktu pembayaran terlewati', 'Booking dibatalkan dan tiket yang direservasi sudah dilepas kembali.'],
    'failed'     => ['var(--danger-bg)', 'var(--danger-fg)', 'x-lg', 'Failed', 'var(--danger-fg)', 'Pembayaran gagal', 'Transaksi ditolak oleh penyedia pembayaran. Tiketmu masih direservasi sampai batas waktu.'],
    'superseded' => ['var(--tk-raised)', '#373737', 'arrow-repeat', 'Diganti', '#373737', 'Metode pembayaran sudah diganti', 'Percobaan pembayaran ini ditutup karena kamu memilih metode lain.'],
    'refunded'   => ['var(--info-bg)', 'var(--tk-accent)', 'arrow-counterclockwise', 'Refunded', 'var(--tk-accent)', 'Dana telah dikembalikan', 'Booking ini sudah direfund dan e-ticket dibatalkan.'],
][$state];
[$heroBg, $iconBg, $ic, $badge, $badgeFg, $heading, $body] = $V;
?>
<div class="mx-auto d-flex flex-column" style="max-width:760px;padding:16px 0 40px;gap:24px">
    <?= $this->include('partials/flash') ?>

    <div class="tk-card overflow-hidden">
        <div class="d-flex flex-column align-items-center text-center" style="padding:28px 32px;background:<?= $heroBg ?>;gap:12px">
            <span class="d-flex align-items-center justify-content-center" style="width:56px;height:56px;border-radius:4px;background:<?= $iconBg ?>;color:#fff;font-size:28px"><?= icon($ic) ?></span>
            <span class="tk-badge" style="background:#fff;color:<?= $badgeFg ?>">Status: <?= esc($badge) ?></span>
            <h1 class="fs-26 fw-800 m-0" style="line-height:1.3"><?= esc($heading) ?></h1>
            <p class="fs-14 text-n1 m-0 lh-16" style="max-width:520px"><?= esc($body) ?></p>
        </div>

        <?php if ($state === 'pending'): ?>
            <div class="d-flex flex-column" style="padding:24px 32px;gap:20px">
                <div class="tk-alert tone-warning flex-wrap justify-content-between align-items-center">
                    <span class="fs-13 fw-semibold" style="color:var(--warn-fg)">Bayar sebelum <?= tgl($booking['expired_at'], 'day') ?> · <?= tgl($booking['expired_at'], 'time') ?> WIB</span>
                    <span class="fs-13" style="color:var(--warn-fg)">Sisa <strong class="fs-20 tabular" data-countdown="<?= date('c', strtotime($booking['expired_at'])) ?>" data-reload>--:--</strong></span>
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <div class="h-100 d-flex flex-column" style="border:1px solid var(--tk-hairline);border-radius:4px;padding:16px;gap:6px">
                            <?php if ($payment['payment_method'] === 'va'): ?>
                                <span class="label-caps"><?= esc(mb_strtoupper($method)) ?></span>
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span class="fs-20 fw-bold mono" style="letter-spacing:1px"><?= esc(trim(chunk_split($payment['va_number'], 4, ' '))) ?></span>
                                    <button type="button" class="btn btn-ghost btn-sm" style="min-height:44px" data-copy="<?= esc($payment['va_number'], 'attr') ?>">Salin</button>
                                </div>
                            <?php elseif ($payment['payment_method'] === 'manual'): ?>
                                <span class="label-caps">REKENING TUJUAN</span>
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span><span class="fs-18 fw-bold mono d-block">123 456 7890</span><span class="fs-12 text-n1">BCA a.n. PT Tiketin Indonesia</span></span>
                                    <button type="button" class="btn btn-ghost btn-sm" style="min-height:44px" data-copy="1234567890">Salin</button>
                                </div>
                            <?php else: ?>
                                <span class="label-caps">METODE</span>
                                <span class="fs-20 fw-bold"><?= esc($method) ?></span>
                                <span class="fs-12 text-n1">Referensi <span class="mono"><?= esc($payment['payment_reference']) ?></span></span>
                            <?php endif ?>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="h-100 d-flex flex-column" style="border:1px solid var(--tk-hairline);border-radius:4px;padding:16px;gap:6px">
                            <span class="label-caps">TOTAL TAGIHAN</span>
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="fs-20 fw-800"><?= rupiah($payment['amount']) ?></span>
                                <button type="button" class="btn btn-ghost btn-sm" style="min-height:44px" data-copy="<?= (int) $payment['amount'] ?>">Salin</button>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($qris): ?>
                    <div class="d-flex flex-column align-items-center gap-2" style="border:1px solid var(--tk-hairline);border-radius:4px;padding:20px">
                        <div class="tk-qr" style="width:220px;height:220px"><?= $qris ?></div>
                        <span class="fs-12 text-n1">QRIS · NMID sandbox · <?= esc($payment['payment_reference']) ?></span>
                    </div>
                <?php endif ?>

                <?php if ($payment['payment_method'] === 'manual'): ?>
                    <form action="<?= site_url('customer/payments/' . $payment['payment_reference'] . '/proof') ?>" method="post" enctype="multipart/form-data" class="d-flex flex-column gap-2">
                        <?= csrf_field() ?>
                        <?php if ($payment['proof_file']): ?>
                            <div class="tk-alert tone-info"><?= icon('info-circle') ?><div><span class="tk-alert-title">Bukti transfer sudah diunggah</span>Admin sedang memverifikasi. Kamu boleh mengunggah ulang bila ada kesalahan.</div></div>
                        <?php endif ?>
                        <label for="proof" class="form-label m-0">Unggah bukti transfer (JPG, PNG, WebP · maks. 2 MB)</label>
                        <div class="d-flex gap-2 flex-wrap">
                            <input id="proof" name="proof" type="file" accept="image/jpeg,image/png,image/webp" class="form-control flex-grow-1<?= invalid('proof') ?>" style="max-width:420px" required>
                            <button type="submit" class="btn btn-primary"><?= icon('upload') ?>Kirim bukti</button>
                        </div>
                        <?= field_error('proof') ?>
                    </form>
                <?php endif ?>

                <?php
                $guides = match ($payment['payment_method']) {
                    'va' => [
                        ['ATM ' . strtoupper((string) $payment['payment_channel']), ['Masukkan kartu dan PIN.', 'Pilih Transaksi Lainnya → Transfer → Virtual Account.', 'Masukkan nomor ' . $payment['va_number'] . '.', 'Periksa nama dan total ' . rupiah($payment['amount']) . ', lalu konfirmasi.']],
                        ['Mobile banking', ['Buka aplikasi mobile banking → Transfer → Virtual Account.', 'Masukkan nomor virtual account.', 'Periksa detail tagihan, lalu masukkan PIN.']],
                        ['Internet banking', ['Masuk ke internet banking.', 'Pilih Transfer Dana → Virtual Account.', 'Masukkan nomor virtual account dan konfirmasi dengan token.']],
                    ],
                    'qris' => [['Cara bayar dengan QRIS', ['Buka aplikasi bank atau e-wallet yang mendukung QRIS.', 'Pilih menu Scan / Bayar, arahkan ke QR di atas.', 'Pastikan nominal ' . rupiah($payment['amount']) . ', lalu konfirmasi.']]],
                    'ewallet' => [['Cara bayar dengan ' . $method, ['Buka aplikasi ' . $method . ' di ponselmu.', 'Buka notifikasi permintaan pembayaran dari TIKETIN.', 'Konfirmasi pembayaran ' . rupiah($payment['amount']) . ' dengan PIN.']]],
                    default => [['Cara transfer manual', ['Transfer tepat ' . rupiah($payment['amount']) . ' ke rekening di atas.', 'Simpan bukti transfer (foto/screenshot).', 'Unggah bukti di halaman ini, lalu tunggu verifikasi admin.']]],
                };
                ?>
                <div class="tk-accordion" style="border:1px solid var(--tk-hairline);border-radius:4px">
                    <?php foreach ($guides as $gi => [$gt, $gs]): ?>
                        <details <?= $gi === 0 ? 'open' : '' ?>>
                            <summary><?= esc($gt) ?><?= icon('chevron-down') ?></summary>
                            <ol><?php foreach ($gs as $s): ?><li><?= esc($s) ?></li><?php endforeach ?></ol>
                        </details>
                    <?php endforeach ?>
                </div>

                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= current_url() ?>" class="btn btn-primary btn-lg flex-grow-1" style="flex-basis:220px">Cek status pembayaran</a>
                    <a href="<?= site_url('customer/bookings/' . $booking['booking_code'] . '?change=1') ?>" class="btn btn-outline btn-lg flex-grow-1" style="flex-basis:220px">Ganti metode pembayaran</a>
                </div>

                <?php if ($sandbox && $payment['payment_method'] !== 'manual'): ?>
                    <div class="tk-alert tone-info flex-column" style="gap:10px">
                        <div class="d-flex gap-2"><?= icon('info-circle', 'fs-18 text-accent') ?><div><span class="tk-alert-title">Mode sandbox</span>Pembayaran diproses lewat payment gateway sandbox untuk pengujian. Tombol di bawah mengirim callback ber-signature ke sistem, persis seperti gateway sungguhan.</div></div>
                        <div class="d-flex flex-wrap gap-2">
                            <form action="<?= site_url('customer/payments/' . $payment['payment_reference'] . '/simulate') ?>" method="post"><?= csrf_field() ?><input type="hidden" name="outcome" value="paid"><button class="btn btn-primary btn-sm" type="submit"><?= icon('check-lg') ?>Simulasikan pembayaran berhasil</button></form>
                            <form action="<?= site_url('customer/payments/' . $payment['payment_reference'] . '/simulate') ?>" method="post"><?= csrf_field() ?><input type="hidden" name="outcome" value="failed"><button class="btn btn-outline-danger-tk btn-sm" type="submit"><?= icon('x-lg') ?>Simulasikan gagal</button></form>
                        </div>
                    </div>
                <?php endif ?>
                <div class="fs-12 text-n1 lh-16">Status diperbarui otomatis setelah notifikasi dari payment gateway terverifikasi.</div>
            </div>

        <?php elseif ($state === 'paid'): ?>
            <div class="d-flex flex-column" style="padding:24px 32px;gap:20px">
                <dl class="row g-3 m-0 fs-14">
                    <?php foreach ([
                        ['Kode booking', $booking['booking_code']],
                        ['Referensi pembayaran', $payment['payment_reference'] ?? '-'],
                        ['Metode', $method],
                        ['Waktu bayar', tgl($payment['paid_at'] ?? $booking['paid_at'], 'dt') . ' WIB'],
                        ['Tiket', $itemsText],
                        ['Total dibayar', rupiah($booking['total_amount'])],
                    ] as [$k, $v]): ?>
                        <div class="col-6 d-flex flex-column" style="gap:2px"><dt class="label-caps"><?= $k ?></dt><dd class="m-0 fw-semibold"><?= esc($v) ?></dd></div>
                    <?php endforeach ?>
                </dl>
                <div class="d-flex flex-wrap gap-3">
                    <a href="<?= site_url('customer/tickets') ?>" class="btn btn-primary btn-lg flex-grow-1" style="flex-basis:200px">Lihat e-ticket</a>
                    <a href="<?= site_url('customer/tickets?tab=history') ?>" class="btn btn-outline btn-lg flex-grow-1" style="flex-basis:200px">Ke Tiket Saya</a>
                    <?php if ($payment): ?>
                        <a href="<?= site_url('customer/payments/' . $payment['payment_reference'] . '/receipt') ?>" class="btn btn-outline btn-lg flex-grow-1" style="flex-basis:200px"><?= icon('download') ?>Unduh bukti transaksi</a>
                    <?php endif ?>
                </div>
            </div>

        <?php elseif ($state === 'failed' || $state === 'superseded'): ?>
            <div class="d-flex flex-wrap gap-3" style="padding:24px 32px">
                <?php if ($booking['status'] === 'pending'): ?>
                    <a href="<?= site_url('customer/bookings/' . $booking['booking_code'] . '?change=1') ?>" class="btn btn-primary btn-lg flex-grow-1" style="flex-basis:220px">Coba bayar lagi</a>
                <?php endif ?>
                <a href="<?= site_url('customer/tickets?tab=history') ?>" class="btn btn-outline btn-lg flex-grow-1" style="flex-basis:220px">Riwayat pemesanan</a>
            </div>

        <?php else: ?>
            <div class="d-flex flex-wrap gap-3" style="padding:24px 32px">
                <a href="<?= site_url('events/' . $booking['event_slug']) ?>" class="btn btn-primary btn-lg flex-grow-1" style="flex-basis:220px">Pesan ulang</a>
                <a href="<?= site_url('/') ?>" class="btn btn-outline btn-lg flex-grow-1" style="flex-basis:220px">Kembali ke beranda</a>
            </div>
        <?php endif ?>
    </div>

    <div class="tk-card d-flex flex-wrap justify-content-between fs-13" style="padding:16px 20px;gap:8px">
        <span><strong><?= esc($booking['event_name']) ?></strong> · <?= esc($itemsText) ?></span>
        <span class="text-n1">Kode booking <strong class="mono text-ink"><?= esc($booking['booking_code']) ?></strong></span>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($state === 'pending' && $payment): ?>
<script>
    // Status diperbarui otomatis: cek setiap 5 detik, muat ulang bila berubah.
    (function poll() {
        setTimeout(async () => {
            try {
                const r = await fetch('<?= site_url('customer/payments/' . $payment['payment_reference'] . '/status') ?>', { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const d = await r.json();
                if (d.state !== 'pending') { window.location.reload(); return; }
            } catch (e) { /* abaikan */ }
            poll();
        }, 5000);
    })();
</script>
<?php endif ?>
<?= $this->endSection() ?>
