<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>E-Ticket <?= esc($ticket['ticket_code']) ?></title><?= view('pdf/_style') ?>
<style>
    .ticket { border: 1px solid #E5E5E5; }
    .head { background: #172029; color: #fff; padding: 14px 20px; }
    .strip { height: 6px; background: <?= esc($ticket['color'], 'attr') ?>; }
    .fields td { padding: 6px 0; vertical-align: top; width: 50%; }
    .val { font-size: 12px; font-weight: bold; }
    .foot { background: #F7F7F7; border-top: 1px solid #E5E5E5; padding: 10px 20px; font-size: 9px; color: #373737; }
</style></head>
<body>
<div class="ticket">
    <table class="head"><tr>
        <td class="brand" style="color:#fff">TIKETIN</td>
        <td class="r" style="color:#fff;font-size:9px;font-weight:bold;letter-spacing:1.2px">E-TICKET · <?= esc($ticket['booking_code']) ?></td>
    </tr></table>
    <div class="strip"></div>
    <table><tr>
        <td style="padding:20px;vertical-align:top;width:62%">
            <div class="caps"><?= esc(mb_strtoupper($ticket['category_name'])) ?></div>
            <div style="font-size:20px;font-weight:bold;margin:4px 0 14px"><?= esc($ticket['event_name']) ?></div>
            <table class="fields">
                <tr><td><div class="caps">NAMA PESERTA</div><div class="val"><?= esc($ticket['attendee_name']) ?></div></td><td><div class="caps">KATEGORI TIKET</div><div class="val"><?= esc($ticket['ticket_name']) ?></div></td></tr>
                <tr><td><div class="caps">TANGGAL</div><div class="val"><?= tgl($ticket['event_date'], 'long') ?></div></td><td><div class="caps">WAKTU</div><div class="val"><?= jam($ticket['start_time']) ?> – <?= jam($ticket['end_time']) ?> WIB</div></td></tr>
                <tr><td colspan="2"><div class="caps">LOKASI</div><div class="val"><?= esc($ticket['venue']) ?>, <?= esc($ticket['address']) ?>, <?= esc($ticket['city']) ?></div></td></tr>
                <tr><td><div class="caps">NOMOR TIKET</div><div class="val mono"><?= esc($ticket['ticket_code']) ?></div></td><td><div class="caps">NOMOR BOOKING</div><div class="val mono"><?= esc($ticket['booking_code']) ?></div></td></tr>
                <tr><td colspan="2"><div class="caps">STATUS VALIDASI</div>
                    <span class="badge <?= $ticket['status'] === 'valid' ? 'ok' : ($ticket['status'] === 'used' ? 'neutral' : 'danger') ?>"><?= $ticket['status'] === 'valid' ? 'VALID · BELUM DIGUNAKAN' : ($ticket['status'] === 'used' ? 'SUDAH DIGUNAKAN' : 'DIBATALKAN') ?></span></td></tr>
            </table>
        </td>
        <td style="padding:20px;border-left:1px dashed #CECECE;text-align:center;vertical-align:middle">
            <img src="<?= $qr ?>" alt="QR Code" style="width:190px;height:190px">
            <div class="mono" style="font-size:12px;font-weight:bold;margin-top:8px;letter-spacing:1px"><?= esc($ticket['ticket_code']) ?></div>
        </td>
    </tr></table>
    <div class="foot">Tiket berlaku untuk satu peserta dan satu kali check-in. Jangan bagikan QR Code ini — kode yang sudah dipindai tidak dapat dipakai lagi. Diterbitkan <?= tgl($ticket['issued_at'], 'dt') ?> WIB.</div>
</div>
</body></html>
