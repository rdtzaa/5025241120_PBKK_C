<?= $this->extend('layouts/officer') ?>

<?= $this->section('content') ?>
<header class="tk-result-head ok" role="status">
    <span class="ico"><?= icon('check-lg') ?></span>
    <h1>Tiket valid</h1>
    <span class="fs-14 fw-medium">Check-in berhasil dicatat · <?= tgl($ci['checkin_time'], 'time') ?> WIB</span>
</header>
<main>
    <section class="o-card" style="padding:18px;gap:14px">
        <div class="d-flex justify-content-between align-items-start gap-2">
            <div class="d-flex flex-column" style="gap:2px"><span class="fs-12 fw-bold text-n1">PESERTA</span><span class="fw-800" style="font-size:22px;line-height:1.25"><?= esc($ticket['attendee_name']) ?></span></div>
            <span style="padding:6px 10px;background:<?= esc($ticket['color'] ?? '#172029', 'attr') ?>;color:#fff;font-size:13px;font-weight:700"><?= esc($ticket['ticket_name']) ?></span>
        </div>
        <dl class="m-0" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px">
            <div><dt class="fs-12 text-n1 fw-normal">Kode tiket</dt><dd class="m-0 fs-14 fw-semibold mono"><?= esc($ticket['ticket_code']) ?></dd></div>
            <div><dt class="fs-12 text-n1 fw-normal">Booking</dt><dd class="m-0 fs-14 fw-semibold mono"><?= esc($ticket['booking_code']) ?></dd></div>
            <div><dt class="fs-12 text-n1 fw-normal">Acara</dt><dd class="m-0 fs-14 fw-semibold"><?= esc($event['event_name']) ?></dd></div>
            <div><dt class="fs-12 text-n1 fw-normal">Petugas</dt><dd class="m-0 fs-14 fw-semibold"><?= esc($user['name']) ?><?= $gate ? ' · ' . esc($gate) : '' ?></dd></div>
        </dl>
    </section>
    <section class="o-card" aria-label="Hasil pemeriksaan" style="padding:14px 18px;gap:10px">
        <?php foreach (['QR Code terdaftar di TIKETIN', 'Tiket untuk acara ini', 'Pembayaran berstatus Paid', 'Belum pernah digunakan — kini berstatus Used'] as $c): ?>
            <div class="d-flex align-items-center fs-14" style="gap:10px"><span class="text-ok"><?= icon('check-circle-fill') ?></span><?= $c ?></div>
        <?php endforeach ?>
    </section>
</main>
<footer class="o-foot">
    <a href="<?= site_url('officer/scan/' . $event['id']) ?>" id="nextBtn" class="btn btn-primary" style="min-height:52px;font-size:15px"><?= icon('qr-code-scan') ?>Pindai tiket berikutnya</a>
    <span class="text-center fs-12 text-n1" id="autoNote" role="timer">Kamera aktif lagi otomatis dalam <span id="sec">3</span> detik</span>
</footer>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    let s = 3; const el = document.getElementById('sec');
    const t = setInterval(() => { s--; el.textContent = s; if (s <= 0) { clearInterval(t); location.href = document.getElementById('nextBtn').href; } }, 1000);
    // Interaksi pengguna membatalkan hitung mundur otomatis.
    document.addEventListener('pointerdown', (e) => { if (!e.target.closest('#nextBtn')) { clearInterval(t); document.getElementById('autoNote').textContent = 'Hitung mundur dihentikan.'; } }, { once: true });
})();
</script>
<?= $this->endSection() ?>
