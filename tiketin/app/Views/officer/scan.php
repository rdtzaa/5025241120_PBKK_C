<?= $this->extend('layouts/officer') ?>

<?= $this->section('content') ?>
<header class="d-flex align-items-center" style="padding:16px 12px 12px;gap:8px">
    <a href="<?= site_url('officer') ?>" class="d-flex align-items-center justify-content-center flex-none text-white" style="width:44px;height:44px" aria-label="Kembali ke daftar acara"><?= icon('arrow-left', 'fs-22') ?></a>
    <div class="flex-grow-1 min-w-0 d-flex flex-column">
        <span class="fw-bold text-truncate" style="font-size:15px"><?= esc($event['event_name']) ?></span>
        <span class="fs-12" style="color:#9E9E9F"><?= $gate ? esc($gate) . ' · ' : '' ?><?= esc($user['name']) ?></span>
    </div>
    <span class="tk-dark-pill" aria-label="Sudah check-in <?= $att['checked_in'] ?> dari <?= $att['total'] ?>"><?= nf($att['checked_in']) ?>/<?= nf($att['total']) ?></span>
</header>

<?php if (session('error')): ?>
    <div class="tk-dark-panel" role="alert" style="margin-top:0;margin-bottom:12px;border-color:#A30000;color:#F2B8B8"><span class="fs-13"><?= icon('exclamation-circle') ?> <?= esc(session('error')) ?></span></div>
<?php endif ?>

<section class="tk-scanner" aria-label="Kamera pemindai">
    <div class="stripes" aria-hidden="true"></div>
    <div id="reader"></div>
    <div class="frame" aria-hidden="true"><i class="tl"></i><i class="tr"></i><i class="bl"></i><i class="br"></i><div class="line"></div></div>
    <div class="hint" id="scanHint" role="status">Arahkan kamera ke QR Code tiket</div>
    <div class="tools">
        <button type="button" id="torchBtn" aria-pressed="false" aria-label="Senter" hidden><?= icon('lightning-charge') ?></button>
        <button type="button" id="switchBtn" aria-label="Ganti kamera" hidden><?= icon('arrow-repeat') ?></button>
    </div>
</section>

<form id="scanForm" action="<?= site_url('officer/validate') ?>" method="post" class="tk-dark-panel" autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="event_id" value="<?= $event['id'] ?>">
    <label for="manual" class="fs-12">QR rusak? Masukkan kode tiket</label>
    <div class="d-flex gap-2">
        <input id="manual" name="code" type="text" class="tk-dark-input" inputmode="text" autocapitalize="characters" spellcheck="false" placeholder="ET-XXXXX-01" maxlength="100">
        <button type="submit" class="btn btn-white" style="min-height:48px">Validasi</button>
    </div>
</form>
<div style="height:12px"></div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
(function () {
    const form = document.getElementById('scanForm');
    const input = document.getElementById('manual');
    const hint = document.getElementById('scanHint');
    let sent = false;
    form.addEventListener('submit', (e) => {
        if (!input.value.trim()) { e.preventDefault(); input.focus(); hint.textContent = 'Masukkan kode tiket terlebih dahulu.'; return; }
        if (sent) { e.preventDefault(); return; }
        sent = true;
    });
    if (!window.Html5Qrcode || !navigator.mediaDevices) {
        hint.textContent = 'Kamera tidak tersedia. Gunakan input kode tiket di bawah.';
        return;
    }
    const scanner = new Html5Qrcode('reader', { verbose: false, formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE] });
    let cams = [], idx = 0, torch = false;
    const onScan = (text) => {
        if (sent) return;
        sent = true;
        hint.textContent = 'Memvalidasi…';
        if (navigator.vibrate) navigator.vibrate(60);
        input.value = text;
        scanner.stop().catch(() => {}).finally(() => form.submit());
    };
    const start = (id) => scanner.start(id ? { deviceId: { exact: id } } : { facingMode: 'environment' }, { fps: 10, qrbox: 240 }, onScan, () => {})
        .then(() => {
            hint.textContent = 'Arahkan kamera ke QR Code tiket';
            try {
                const caps = scanner.getRunningTrackCameraCapabilities();
                document.getElementById('torchBtn').hidden = !caps.torchFeature().isSupported();
            } catch (e) {}
        })
        .catch(() => { hint.textContent = 'Izin kamera ditolak atau kamera tidak ditemukan. Gunakan input kode tiket.'; });
    Html5Qrcode.getCameras().then((list) => {
        cams = list || [];
        const back = cams.findIndex((c) => /back|rear|belakang|environment/i.test(c.label));
        idx = back >= 0 ? back : cams.length - 1;
        document.getElementById('switchBtn').hidden = cams.length < 2;
        start(cams[idx] ? cams[idx].id : null);
    }).catch(() => start(null));
    document.getElementById('switchBtn').addEventListener('click', () => {
        if (cams.length < 2) return;
        idx = (idx + 1) % cams.length;
        scanner.stop().then(() => start(cams[idx].id));
    });
    document.getElementById('torchBtn').addEventListener('click', (e) => {
        torch = !torch;
        try { scanner.getRunningTrackCameraCapabilities().torchFeature().apply(torch); } catch (err) {}
        e.currentTarget.setAttribute('aria-pressed', torch ? 'true' : 'false');
    });
})();
</script>
<?= $this->endSection() ?>
