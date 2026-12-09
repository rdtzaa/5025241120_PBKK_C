<?= $this->extend('layouts/customer') ?>

<?= $this->section('content') ?>
<?php
$totalQty  = array_sum(array_column($items, 'quantity'));
$itemsText = implode(', ', array_map(static fn ($i) => $i['quantity'] . ' tiket ' . $i['ticket_name'], $items));
$oldAtt    = old('attendees') ?? [];
$method    = old('method') ?? ($current['payment_method'] ?? 'va');
$steps     = ['Pilih tiket', 'Data & pembayaran', 'Bayar', 'E-ticket'];
?>
<div class="d-flex flex-column" style="padding:8px 0 40px;gap:24px">
    <ol class="tk-steps" aria-label="Langkah pemesanan">
        <?php foreach ($steps as $i => $label): ?>
            <li class="<?= $i < 1 ? 'done' : ($i === 1 ? 'current' : '') ?>" <?= $i === 1 ? 'aria-current="step"' : '' ?>><span class="n"><?= $i < 1 ? icon('check-lg') : $i + 1 ?></span><span><?= $label ?></span></li>
        <?php endforeach ?>
    </ol>

    <div class="tk-alert tone-warning flex-wrap justify-content-between align-items-center" role="status">
        <div class="d-flex gap-2 align-items-center fw-semibold fs-14" style="color:var(--warn-fg)"><?= icon('clock', 'fs-18') ?><?= esc($itemsText) ?> sedang direservasi untukmu</div>
        <div class="fs-14" style="color:var(--warn-fg)">Sisa waktu <strong class="fs-18 tabular" data-countdown="<?= date('c', strtotime($booking['expired_at'])) ?>" data-reload>--:--</strong></div>
    </div>

    <?= $this->include('partials/flash') ?>

    <form action="<?= site_url('customer/payments') ?>" method="post" class="row g-4 align-items-start" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="booking_code" value="<?= esc($booking['booking_code']) ?>">

        <div class="col-lg-7 col-xl-8 d-flex flex-column" style="gap:24px">
            <section class="tk-card tk-card-body d-flex flex-column" style="padding:24px;gap:16px" aria-labelledby="buyer-h">
                <h2 id="buyer-h" class="fs-18 fw-bold m-0">Data pemesan</h2>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="b-name" class="form-label">Nama lengkap</label>
                        <input id="b-name" name="buyer_name" type="text" class="form-control<?= invalid('buyer_name') ?>" value="<?= esc(old('buyer_name') ?? $booking['buyer_name'] ?? $user['name']) ?>" autocomplete="name">
                        <?= field_error('buyer_name') ?>
                    </div>
                    <div class="col-md-4">
                        <label for="b-email" class="form-label">Email · e-ticket dikirim ke sini</label>
                        <input id="b-email" name="buyer_email" type="email" class="form-control<?= invalid('buyer_email') ?>" value="<?= esc(old('buyer_email') ?? $booking['buyer_email'] ?? $user['email']) ?>" autocomplete="email">
                        <?= field_error('buyer_email') ?>
                    </div>
                    <div class="col-md-4">
                        <label for="b-phone" class="form-label">No. HP</label>
                        <input id="b-phone" name="buyer_phone" type="tel" class="form-control<?= invalid('buyer_phone') ?>" value="<?= esc(old('buyer_phone') ?? $booking['buyer_phone'] ?? $user['phone']) ?>" autocomplete="tel">
                        <?= field_error('buyer_phone') ?>
                    </div>
                </div>
            </section>

            <section class="tk-card d-flex flex-column" style="padding:24px;gap:16px" aria-labelledby="att-h">
                <div class="d-flex flex-column gap-1">
                    <h2 id="att-h" class="fs-18 fw-bold m-0">Data peserta</h2>
                    <p class="fs-13 text-n1 m-0">Satu tiket untuk satu peserta. Nama peserta tercetak di e-ticket.</p>
                </div>
                <?php $n = 0; foreach ($items as $item):
                    $saved = json_decode((string) $item['attendees'], true) ?: [];
                    for ($i = 0; $i < (int) $item['quantity']; $i++): $n++;
                        $nameKey  = "attendees.{$item['id']}.{$i}.name";
                        $mailKey  = "attendees.{$item['id']}.{$i}.email";
                        $oldName  = $oldAtt[$item['id']][$i]['name'] ?? ($saved[$i]['name'] ?? ($n === 1 ? $user['name'] : ''));
                        $oldMail  = $oldAtt[$item['id']][$i]['email'] ?? ($saved[$i]['email'] ?? ($n === 1 ? $user['email'] : ''));
                        $same     = $n === 1 && ! $oldAtt && ! $saved;
                ?>
                    <fieldset class="m-0 d-flex flex-column" style="border:1px solid var(--tk-hairline);border-radius:4px;padding:16px;gap:12px">
                        <legend class="fs-13 fw-bold float-none w-auto m-0" style="padding:0 6px">Peserta <?= $n ?> · <?= esc($item['ticket_name']) ?></legend>
                        <?php if ($n === 1): ?>
                            <label class="d-flex align-items-center gap-2 fs-13 text-n1"><input type="checkbox" class="form-check-input m-0" data-same-as-buyer <?= $same ? 'checked' : '' ?>>Sama dengan data pemesan</label>
                        <?php endif ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="a<?= $n ?>-name" class="form-label">Nama peserta</label>
                                <input id="a<?= $n ?>-name" name="attendees[<?= (int) $item['id'] ?>][<?= $i ?>][name]" type="text" class="form-control<?= invalid($nameKey) ?>" value="<?= esc($oldName) ?>" data-att-name>
                                <?= field_error($nameKey) ?>
                            </div>
                            <div class="col-md-6">
                                <label for="a<?= $n ?>-mail" class="form-label">Email peserta <span class="text-n1">(opsional)</span></label>
                                <input id="a<?= $n ?>-mail" name="attendees[<?= (int) $item['id'] ?>][<?= $i ?>][email]" type="email" class="form-control<?= invalid($mailKey) ?>" value="<?= esc($oldMail) ?>" data-att-email>
                                <?= field_error($mailKey) ?>
                            </div>
                        </div>
                    </fieldset>
                <?php endfor; endforeach ?>
            </section>

            <section class="tk-card d-flex flex-column" style="padding:24px;gap:16px" aria-labelledby="pay-h">
                <h2 id="pay-h" class="fs-18 fw-bold m-0">Metode pembayaran</h2>
                <div class="row g-3" role="radiogroup" aria-labelledby="pay-h">
                    <?php foreach ($methods as $key => $m): ?>
                        <div class="col-md-6">
                            <label class="tk-option">
                                <input type="radio" name="method" value="<?= $key ?>" data-short="<?= esc($key === 'manual' ? 'Transfer Bank' : $m['label'], 'attr') ?>" <?= $method === $key ? 'checked' : '' ?>>
                                <span class="tk-icon-chip"><?= icon($m['icon']) ?></span>
                                <span class="d-flex flex-column flex-grow-1" style="gap:2px"><span class="fs-14 fw-bold"><?= esc($m['label']) ?></span><span class="fs-12 text-n1" style="line-height:1.45"><?= esc($m['desc']) ?></span></span>
                                <span class="dot" aria-hidden="true"></span>
                            </label>
                        </div>
                    <?php endforeach ?>
                </div>
                <div data-method-extra="va" <?= $method === 'va' ? '' : 'hidden' ?> style="max-width:320px">
                    <label for="bank" class="form-label">Pilih bank virtual account</label>
                    <select id="bank" name="bank" class="form-select">
                        <?php foreach ($banks as $k => $b): ?><option value="<?= $k ?>" <?= (old('bank') ?? ($current['payment_channel'] ?? '')) === $k ? 'selected' : '' ?>><?= esc($b['label']) ?></option><?php endforeach ?>
                    </select>
                </div>
                <div data-method-extra="ewallet" <?= $method === 'ewallet' ? '' : 'hidden' ?> style="max-width:320px">
                    <label for="wallet" class="form-label">Pilih e-wallet</label>
                    <select id="wallet" name="wallet" class="form-select">
                        <?php foreach ($wallets as $k => $w): ?><option value="<?= $k ?>" <?= (old('wallet') ?? ($current['payment_channel'] ?? '')) === $k ? 'selected' : '' ?>><?= esc($w) ?></option><?php endforeach ?>
                    </select>
                </div>
                <?= field_error('method') ?>
            </section>
        </div>

        <aside class="col-lg-5 col-xl-4" aria-labelledby="sum-h">
            <div class="tk-card tk-sticky d-flex flex-column">
                <div class="d-flex flex-column gap-1" style="padding:20px 24px;border-bottom:1px solid var(--tk-hairline)">
                    <h2 id="sum-h" class="fs-18 fw-bold m-0">Ringkasan pesanan</h2>
                    <span class="fs-12 text-n1">Kode booking <strong class="mono text-ink"><?= esc($booking['booking_code']) ?></strong></span>
                </div>
                <div class="d-flex gap-3" style="padding:20px 24px;border-bottom:1px solid var(--tk-hairline)">
                    <?= event_cover($booking + ['poster' => null], 'thumb64', 26) ?>
                    <div class="d-flex flex-column" style="gap:2px"><span class="fs-14 fw-bold" style="line-height:1.4"><?= esc($booking['event_name']) ?></span><span class="fs-12 text-n1"><?= tgl($booking['event_date'], 'day') ?> · <?= jam($booking['start_time']) ?> WIB</span><span class="fs-12 text-n1"><?= esc($booking['venue']) ?>, <?= esc($booking['city']) ?></span></div>
                </div>
                <div class="d-flex flex-column fs-14" style="padding:20px 24px;gap:10px">
                    <?php foreach ($items as $i): ?>
                        <div class="tk-summary-row"><span><?= esc($i['ticket_name']) ?> × <?= (int) $i['quantity'] ?> <span class="text-n1">@ <?= rupiah($i['unit_price']) ?></span></span><span class="fw-semibold"><?= rupiah($i['subtotal']) ?></span></div>
                    <?php endforeach ?>
                    <div class="tk-summary-row"><span class="text-n1">Subtotal</span><span class="fw-semibold"><?= rupiah($booking['subtotal']) ?></span></div>
                    <div class="tk-summary-row"><span class="text-n1">Biaya admin</span><span class="fw-semibold"><?= rupiah($booking['admin_fee']) ?></span></div>
                    <div class="tk-summary-row"><span class="text-n1">Diskon</span><span class="fw-semibold"><?= rupiah($booking['discount']) ?></span></div>
                    <div class="tk-summary-row align-items-baseline" style="padding-top:12px;border-top:1px solid var(--tk-hairline)"><span class="fw-bold">Total pembayaran</span><span class="fs-22 fw-800"><?= rupiah($booking['total_amount']) ?></span></div>
                    <label class="d-flex align-items-start gap-2 fs-12 text-n1 mt-1" style="line-height:1.5">
                        <input type="checkbox" name="agree" value="1" class="form-check-input flex-none m-0" style="margin-top:1px!important" <?= old('agree') || ! session('errors') ? 'checked' : '' ?>>
                        Data sudah benar dan saya menyetujui syarat pembelian tiket.
                    </label>
                    <?= field_error('agree') ?>
                    <button type="submit" class="btn btn-primary btn-lg">Bayar dengan <span data-method-label><?= esc($method === 'manual' ? 'Transfer Bank' : $methods[$method]['label']) ?></span></button>
                    <a href="<?= site_url('events/' . $booking['event_slug']) ?>" class="text-center fs-14 fw-semibold">Ubah pilihan tiket</a>
                </div>
            </div>
        </aside>
    </form>

    <form action="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/cancel') ?>" method="post" class="text-center"
          data-confirm="Batalkan booking ini?" data-confirm-body="Tiket yang direservasi untuk <?= esc($booking['event_name'], 'attr') ?> akan dilepas dan bisa dibeli orang lain." data-confirm-ok="Batalkan booking">
        <?= csrf_field() ?>
        <button type="submit" class="btn-link-tk fs-13" style="color:var(--danger-fg)">Batalkan booking</button>
    </form>
</div>
<?= $this->endSection() ?>
