<?= $this->extend('layouts/officer') ?>

<?php
$R = [
    'used'       => ['Tiket sudah digunakan', 'Tiket ini sudah check-in sebelumnya. Satu tiket hanya berlaku untuk satu kali masuk.', 'Jika peserta merasa belum masuk, arahkan ke meja bantuan untuk pengecekan identitas.'],
    'notfound'   => ['Tiket tidak ditemukan', 'Kode QR tidak cocok dengan tiket mana pun di TIKETIN. Kemungkinan tiket palsu atau QR rusak.', 'Coba masukkan kode tiket secara manual. Jika tetap gagal, minta peserta menunjukkan email konfirmasi.'],
    'unpaid'     => ['Pembayaran belum lunas', 'Tiket ditemukan, tetapi pembayaran pemesanannya belum berstatus Paid sehingga e-ticket belum aktif.', 'Minta peserta menyelesaikan pembayaran lewat aplikasi, lalu pindai ulang.'],
    'wrongevent' => ['Tiket untuk acara lain', 'Tiket ini sah, tetapi terdaftar untuk acara berbeda dari acara yang sedang kamu jaga.', 'Beri tahu peserta tanggal dan lokasi acara yang benar.'],
    'cancelled'  => ['Tiket dibatalkan', 'E-ticket ini sudah dibatalkan (pemesanan direfund atau dibatalkan) sehingga tidak berlaku untuk masuk.', 'Arahkan peserta ke meja bantuan atau penyelenggara acara.'],
];
[$title, $detail, $advice] = $R[$reason] ?? $R['notfound'];
?>

<?= $this->section('content') ?>
<header class="tk-result-head bad" role="alert">
    <span class="ico"><?= icon('x-lg') ?></span>
    <h1>Tiket ditolak</h1>
    <span style="font-size:15px;font-weight:600"><?= $title ?></span>
</header>
<main>
    <section class="o-card" style="border-left:4px solid var(--danger-fg);padding:16px 18px;gap:6px">
        <span class="fs-12 fw-bold text-n1">ALASAN</span>
        <p class="m-0 fs-14" style="line-height:1.55"><?= $detail ?></p>
    </section>
    <section class="o-card" style="padding:16px 18px">
        <dl class="m-0 d-flex flex-column" style="gap:12px">
            <?php foreach ($facts as [$k, $v, $mono]): ?>
                <div class="d-flex justify-content-between align-items-baseline" style="gap:12px"><dt class="fs-13 text-n1 fw-normal flex-none"><?= esc($k) ?></dt><dd class="m-0 fs-14 fw-semibold text-end<?= $mono ? ' mono' : '' ?>" style="overflow-wrap:anywhere"><?= esc($v) ?></dd></div>
            <?php endforeach ?>
        </dl>
    </section>
    <div class="tk-alert tone-warning"><?= icon('exclamation-triangle') ?><div class="fs-13"><?= $advice ?></div></div>
</main>
<footer class="o-foot">
    <a href="<?= site_url('officer/scan/' . $event['id']) ?>" class="btn btn-primary" style="min-height:52px;font-size:15px" autofocus><?= icon('qr-code-scan') ?>Pindai ulang</a>
    <a href="<?= site_url('officer/history/' . $event['id']) ?>" class="btn btn-outline">Lihat riwayat check-in</a>
</footer>
<?= $this->endSection() ?>
