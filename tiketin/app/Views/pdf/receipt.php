<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Bukti Transaksi <?= esc($booking['booking_code']) ?></title><?= view('pdf/_style') ?></head>
<body>
<table><tr><td class="brand">TIKETIN</td><td class="r"><div style="font-size:14px;font-weight:bold">BUKTI TRANSAKSI</div><div class="muted"><?= esc($payment['payment_reference']) ?></div></td></tr></table>
<div style="height:1px;background:#172029;margin:12px 0 16px"></div>
<table style="margin-bottom:16px">
    <tr><td style="width:50%;vertical-align:top">
        <div class="caps">DITAGIHKAN KEPADA</div>
        <div style="font-weight:bold;font-size:12px"><?= esc($booking['buyer_name']) ?></div>
        <div class="muted"><?= esc($booking['buyer_email']) ?> · <?= esc($booking['buyer_phone']) ?></div>
    </td><td style="vertical-align:top">
        <div class="caps">ACARA</div>
        <div style="font-weight:bold;font-size:12px"><?= esc($booking['event_name']) ?></div>
        <div class="muted"><?= tgl($booking['event_date'], 'long') ?> · <?= jam($booking['start_time']) ?> WIB · <?= esc($booking['venue']) ?>, <?= esc($booking['city']) ?></div>
    </td></tr>
</table>
<table class="grid" style="margin-bottom:16px">
    <tr><td style="border:0"><span class="caps">KODE BOOKING</span><br><span class="mono"><?= esc($booking['booking_code']) ?></span></td>
        <td style="border:0"><span class="caps">METODE</span><br><?= esc(\App\Services\PaymentService::methodLabel($payment)) ?></td>
        <td style="border:0"><span class="caps">WAKTU BAYAR</span><br><?= tgl($payment['paid_at'], 'dt') ?> WIB</td>
        <td style="border:0"><span class="caps">STATUS</span><br><span class="badge ok">PAID</span></td></tr>
</table>
<table class="grid">
    <thead><tr><th>Kategori tiket</th><th class="r">Harga</th><th class="r">Jumlah</th><th class="r">Subtotal</th></tr></thead>
    <tbody>
    <?php foreach ($items as $i): ?>
        <tr><td><?= esc($i['ticket_name']) ?></td><td class="r"><?= rupiah($i['unit_price']) ?></td><td class="r"><?= (int) $i['quantity'] ?></td><td class="r"><?= rupiah($i['subtotal']) ?></td></tr>
    <?php endforeach ?>
        <tr><td colspan="3" class="r muted">Subtotal</td><td class="r"><?= rupiah($booking['subtotal']) ?></td></tr>
        <tr><td colspan="3" class="r muted">Biaya admin</td><td class="r"><?= rupiah($booking['admin_fee']) ?></td></tr>
        <tr><td colspan="3" class="r muted">Diskon</td><td class="r"><?= rupiah($booking['discount']) ?></td></tr>
    </tbody>
    <tfoot><tr><td colspan="3" class="r">TOTAL DIBAYAR</td><td class="r" style="font-size:13px"><?= rupiah($booking['total_amount']) ?></td></tr></tfoot>
</table>
<p class="muted" style="margin-top:24px;font-size:9px">Dokumen ini dibuat otomatis oleh sistem TIKETIN pada <?= tgl(date('Y-m-d H:i:s'), 'dt') ?> WIB dan sah tanpa tanda tangan.</p>
</body></html>
