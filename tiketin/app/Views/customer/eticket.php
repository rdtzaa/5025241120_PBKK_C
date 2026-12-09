<?= $this->extend('layouts/customer') ?>

<?= $this->section('content') ?>
<?php
$idx     = array_search($ticket['ticket_code'], array_column($siblings, 'ticket_code'), true);
$tone    = status_meta('ticket', $ticket['status']);
$statusText = match ($ticket['status']) {
    'valid'     => 'Valid · belum digunakan',
    'used'      => 'Sudah digunakan · ' . tgl($ticket['used_at'], 'dt'),
    default     => 'Dibatalkan',
};
?>
<div class="d-flex flex-column" style="padding:0 0 40px;gap:20px">
    <a href="<?= site_url('customer/tickets') ?>" class="align-self-start d-inline-flex align-items-center gap-2 fs-14 fw-semibold" style="padding:8px 0"><?= icon('arrow-left') ?>Kembali ke Tiket Saya</a>
    <?= $this->include('partials/flash') ?>

    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <article class="tk-eticket" aria-label="E-ticket" style="max-width:820px">
                <header>
                    <div class="d-flex align-items-center gap-2"><?= icon('ticket-perforated', 'fs-22') ?><span class="fs-18 fw-800" style="letter-spacing:.5px">TIKETIN</span></div>
                    <span class="fs-12 fw-bold" style="letter-spacing:1.2px">E-TICKET · <?= $idx + 1 ?> DARI <?= count($siblings) ?></span>
                </header>
                <div style="height:6px;background:<?= esc($ticket['color'], 'attr') ?>"></div>
                <div class="d-flex flex-wrap">
                    <div class="d-flex flex-column min-w-0" style="flex:999 1 340px;padding:28px;gap:20px">
                        <div class="d-flex flex-column gap-1">
                            <span class="label-caps"><?= esc(mb_strtoupper($ticket['category_name'])) ?></span>
                            <h1 class="fs-26 fw-800 m-0" style="line-height:1.3"><?= esc($ticket['event_name']) ?></h1>
                        </div>
                        <dl class="fields">
                            <div><dt>NAMA PESERTA</dt><dd><?= esc($ticket['attendee_name']) ?></dd></div>
                            <div><dt>KATEGORI TIKET</dt><dd><?= esc($ticket['ticket_name']) ?></dd></div>
                            <div><dt>TANGGAL</dt><dd><?= tgl($ticket['event_date'], 'long') ?></dd></div>
                            <div><dt>WAKTU</dt><dd><?= jam($ticket['start_time']) ?> – <?= jam($ticket['end_time']) ?> WIB</dd></div>
                            <div><dt>LOKASI</dt><dd><?= esc($ticket['venue']) ?>, <?= esc($ticket['city']) ?></dd></div>
                            <div><dt>EMAIL PESERTA</dt><dd><?= esc($ticket['attendee_email'] ?: '-') ?></dd></div>
                            <div><dt>NOMOR TIKET</dt><dd class="mono"><?= esc($ticket['ticket_code']) ?></dd></div>
                            <div><dt>NOMOR BOOKING</dt><dd class="mono"><?= esc($ticket['booking_code']) ?></dd></div>
                        </dl>
                    </div>
                    <div class="d-flex flex-column align-items-center" style="flex:1 1 260px;padding:28px;border-left:1px dashed var(--tk-n2);gap:14px">
                        <div class="tk-qr<?= $ticket['status'] !== 'valid' ? ' faded' : '' ?>" style="width:220px;height:220px"><?= $qr ?></div>
                        <span class="fs-14 fw-bold mono" style="letter-spacing:1px"><?= esc($ticket['ticket_code']) ?></span>
                        <span class="tk-badge tone-<?= $tone['tone'] ?>" style="padding:6px 10px"><?= icon($tone['icon']) ?><?= esc($statusText) ?></span>
                    </div>
                </div>
                <footer>Tiket berlaku untuk satu peserta dan satu kali check-in. Jangan bagikan QR Code ini — kode yang sudah dipindai tidak dapat dipakai lagi. Diterbitkan <?= tgl($ticket['issued_at'], 'dt') ?> WIB.</footer>
            </article>
        </div>

        <aside class="col-lg-4 d-flex flex-column" style="gap:16px">
            <div class="tk-card d-flex flex-column" style="padding:20px;gap:12px">
                <h2 class="fs-16 fw-bold m-0">Tiket dalam booking ini</h2>
                <?php foreach ($siblings as $s): $on = $s['ticket_code'] === $ticket['ticket_code']; $m = status_meta('ticket', $s['status']); ?>
                    <a href="<?= site_url('customer/tickets/' . $s['ticket_code']) ?>" class="tk-pick<?= $on ? ' active' : '' ?>" <?= $on ? 'aria-current="page"' : '' ?>>
                        <span class="d-flex flex-column"><span class="fs-14 fw-bold"><?= esc($s['attendee_name']) ?></span><span class="fs-12 text-n1 mono"><?= esc($s['ticket_code']) ?></span></span>
                        <span class="fs-12 fw-bold" style="color:var(--<?= ['success' => 'ok', 'neutral' => 'neutral', 'danger' => 'danger'][$m['tone']] ?? 'neutral' ?>-fg)"><?= esc($m['label']) ?></span>
                    </a>
                <?php endforeach ?>
            </div>
            <div class="tk-card d-flex flex-column" style="padding:20px;gap:10px">
                <a href="<?= site_url('customer/tickets/' . $ticket['ticket_code'] . '/pdf') ?>" class="btn btn-primary btn-lg"><?= icon('download') ?>Unduh PDF</a>
                <form action="<?= site_url('customer/tickets/' . $ticket['ticket_code'] . '/resend') ?>" method="post" class="d-flex flex-column"><?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline btn-lg"><?= icon('envelope') ?>Kirim ulang ke email</button>
                </form>
                <a href="<?= site_url('customer/tickets/' . $ticket['ticket_code'] . '/calendar') ?>" class="btn btn-outline btn-lg"><?= icon('calendar-plus') ?>Tambah ke kalender</a>
            </div>
            <div class="tk-alert tone-info"><?= icon('info-circle') ?><div>Saat check-in, naikkan kecerahan layar dan tunjukkan QR Code ke petugas.</div></div>
        </aside>
    </div>
</div>
<?= $this->endSection() ?>
