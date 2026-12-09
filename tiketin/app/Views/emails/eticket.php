<div style="font-family:Arial,sans-serif;color:#172029;max-width:520px">
    <h2 style="margin:0 0 12px">E-ticket kamu sudah siap</h2>
    <p>Halo <?= esc($ticket['attendee_name']) ?>,</p>
    <p>Berikut e-ticket untuk <strong><?= esc($ticket['event_name']) ?></strong> pada <?= tgl($ticket['event_date'], 'long') ?> pukul <?= jam($ticket['start_time']) ?> WIB di <?= esc($ticket['venue']) ?>, <?= esc($ticket['city']) ?>.</p>
    <p>Nomor tiket: <strong><?= esc($ticket['ticket_code']) ?></strong> (<?= esc($ticket['ticket_name']) ?>). E-ticket PDF terlampir — tunjukkan QR Code kepada petugas saat check-in.</p>
    <p style="color:#373737;font-size:13px">Satu tiket berlaku untuk satu peserta dan satu kali check-in.</p>
</div>
