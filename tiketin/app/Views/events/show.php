<?= $this->extend('layouts/customer') ?>

<?= $this->section('content') ?>
<?php
$user       = current_user();
$isCustomer = ! $user || $user['role_name'] === 'customer';
$canBuyAny  = ! $past && ! $preview && array_filter($tickets, static fn ($t) => $t['on_sale'] && $t['available'] > 0);
$maxOrder   = $tickets ? max(array_map(static fn ($t) => (int) $t['max_per_order'], $tickets)) : 0;
?>
<div class="d-flex flex-column" style="padding:0 0 40px;gap:24px">
    <nav aria-label="Breadcrumb" class="tk-breadcrumb">
        <a href="<?= site_url('/') ?>">Beranda</a><span aria-hidden="true">/</span>
        <a href="<?= site_url('events?category=' . $event['category_slug']) ?>"><?= esc($event['category_name']) ?></a><span aria-hidden="true">/</span>
        <span aria-current="page"><?= esc($event['event_name']) ?></span>
    </nav>

    <?php if ($preview): ?>
        <div class="tk-alert tone-info" role="status"><?= icon('eye') ?><div><span class="tk-alert-title">Mode pratinjau</span>Acara berstatus <?= esc(ucfirst($event['status'])) ?> dan belum terlihat oleh pelanggan.</div></div>
    <?php endif ?>
    <?= $this->include('partials/flash') ?>

    <div class="row g-4 align-items-start">
        <div class="col-lg-7 col-xl-8 d-flex flex-column" style="gap:28px">
            <?= event_cover($event, 'poster', 64) ?>

            <div class="d-flex flex-column gap-2">
                <div class="d-flex flex-wrap gap-2">
                    <span class="tk-tag"><?= esc(mb_strtoupper($event['category_name'])) ?></span>
                    <?php if ($past): ?>
                        <?= status_badge('event', 'archived', 'Acara sudah berlalu') ?>
                    <?php elseif ($stockState !== 'ok'): ?>
                        <?= status_badge('stock', $stockState, $stockState === 'low' ? 'Tiket hampir habis' : 'Tiket habis') ?>
                    <?php endif ?>
                </div>
                <h1 class="m-0 fw-800" style="font-size:clamp(26px,3vw,34px);line-height:1.25"><?= esc($event['event_name']) ?></h1>
                <div class="fs-14 text-n1">Diselenggarakan oleh <strong class="text-ink"><?= esc($event['organization'] ?: $event['organizer_name']) ?></strong></div>
            </div>

            <div class="row g-3">
                <?php foreach ([
                    ['calendar-event', 'TANGGAL', tgl($event['event_date'], 'long'), 'Tambahkan ke kalender setelah memesan'],
                    ['clock', 'WAKTU', jam($event['start_time']) . ' – ' . jam($event['end_time']) . ' WIB', 'Pintu dibuka ' . date('H.i', strtotime($event['start_time']) - 3600)],
                    ['geo-alt', 'LOKASI', $event['venue'], $event['city']],
                ] as [$ic, $label, $value, $sub]): ?>
                    <div class="col-md-4">
                        <div class="tk-fact">
                            <span class="tk-icon-chip"><?= icon($ic) ?></span>
                            <div class="d-flex flex-column min-w-0" style="gap:2px"><span class="label-caps"><?= $label ?></span><span class="fs-14 fw-semibold" style="line-height:1.4"><?= esc($value) ?></span><span class="fs-12 text-n1"><?= esc($sub) ?></span></div>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>

            <section class="d-flex flex-column gap-3">
                <h2 class="fs-20 fw-bold m-0">Tentang acara</h2>
                <div class="fs-14 text-n1" style="line-height:1.7"><?= nl2br(esc($event['description'] ?: 'Belum ada deskripsi.')) ?></div>
                <ul class="fs-14 text-n1 m-0" style="padding-left:20px;line-height:1.8">
                    <li>Satu tiket berlaku untuk satu peserta dan satu kali check-in.</li>
                    <li>Tunjukkan QR Code e-ticket kepada petugas di pintu masuk.</li>
                    <li>Pintu dibuka 60 menit sebelum acara dimulai.</li>
                </ul>
            </section>

            <section class="d-flex flex-column gap-3">
                <h2 class="fs-20 fw-bold m-0">Lokasi</h2>
                <div class="tk-map">
                    <iframe title="Peta lokasi <?= esc($event['venue'], 'attr') ?>" loading="lazy" referrerpolicy="no-referrer"
                            src="https://maps.google.com/maps?q=<?= rawurlencode($event['venue'] . ', ' . $event['address'] . ', ' . $event['city']) ?>&amp;output=embed"></iframe>
                </div>
                <div class="fs-14 text-n1"><?= esc($event['venue']) ?> · <?= esc($event['address']) ?>, <?= esc($event['city']) ?></div>
            </section>
        </div>

        <div class="col-lg-5 col-xl-4">
            <form class="tk-card tk-sticky d-flex flex-column" action="<?= site_url('customer/bookings') ?>" method="post" data-buy-form data-fee="<?= (int) $adminFee ?>" data-max-total="<?= (int) $maxTotal ?>" aria-labelledby="buy-h">
                <?= csrf_field() ?>
                <input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
                <div class="d-flex justify-content-between align-items-baseline" style="padding:20px 24px;border-bottom:1px solid var(--tk-hairline)">
                    <h2 id="buy-h" class="fs-18 fw-bold m-0">Pilih tiket</h2>
                    <?php if ($maxOrder): ?><span class="fs-12 text-n1">Maks. <?= $maxOrder ?> tiket / kategori</span><?php endif ?>
                </div>

                <?php if (! $tickets): ?>
                    <div class="tk-card-body fs-14 text-n1">Kategori tiket belum tersedia.</div>
                <?php endif ?>

                <?php foreach ($tickets as $t):
                    $disabled = $past || $preview || ! $t['on_sale'] || $t['available'] <= 0;
                    $state    = stock_state($t['available'], (int) $t['quota']);
                    $old      = (int) (old('qty')[$t['id']] ?? 0);
                    if ($t['not_yet']) {
                        $period = 'Mulai dijual ' . tgl($t['sale_start'], 'dt');
                    } elseif ($t['ended']) {
                        $period = 'Penjualan berakhir ' . tgl($t['sale_end']);
                    } else {
                        $period = 'Dijual s.d. ' . tgl($t['sale_end'], 'dt');
                    }
                    if ($t['available'] <= 0) {
                        $stockLabel = 'Habis';
                    } elseif ($state === 'low') {
                        $stockLabel = 'Sisa ' . $t['available'];
                    } else {
                        $stockLabel = 'Tersedia · ' . nf($t['available']);
                    }
                ?>
                    <div class="tk-buy-row<?= $disabled ? ' disabled' : '' ?>" data-ticket-row data-price="<?= (float) $t['price'] ?>" data-available="<?= (int) $t['available'] ?>" data-max="<?= (int) $t['max_per_order'] ?>" data-disabled="<?= $disabled ? '1' : '0' ?>">
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div class="d-flex flex-column gap-1"><span class="fs-15 fw-bold"><?= esc($t['ticket_name']) ?></span><span class="fs-12 text-n1"><?= esc($period) ?></span></div>
                            <span class="fs-16 fw-semibold text-nowrap"><?= (float) $t['price'] == 0 ? 'Gratis' : rupiah($t['price']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center gap-3">
                            <?php if (! $t['on_sale'] && $t['available'] > 0): ?>
                                <?= status_badge('event', 'draft', $t['not_yet'] ? 'Belum dibuka' : 'Penjualan ditutup') ?>
                            <?php else: ?>
                                <?= status_badge('stock', $t['available'] <= 0 ? 'out' : $state, $stockLabel) ?>
                            <?php endif ?>
                            <div class="tk-qty">
                                <button type="button" data-dec aria-label="Kurangi tiket <?= esc($t['ticket_name'], 'attr') ?>">−</button>
                                <input type="number" name="qty[<?= (int) $t['id'] ?>]" value="<?= $disabled ? 0 : $old ?>" min="0" max="<?= (int) min($t['available'], $t['max_per_order']) ?>" readonly aria-label="Jumlah tiket <?= esc($t['ticket_name'], 'attr') ?>" aria-live="polite">
                                <button type="button" data-inc aria-label="Tambah tiket <?= esc($t['ticket_name'], 'attr') ?>" <?= $disabled ? 'disabled' : '' ?>>+</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach ?>

                <div class="d-flex flex-column fs-14" style="padding:20px 24px;gap:10px">
                    <div class="tk-summary-row"><span class="text-n1">Subtotal (<span data-count>0</span> tiket)</span><span class="fw-semibold" data-subtotal>Rp0</span></div>
                    <div class="tk-summary-row"><span class="text-n1">Biaya admin</span><span class="fw-semibold" data-fee>Rp0</span></div>
                    <div class="tk-summary-row align-items-baseline" style="padding-top:10px;border-top:1px solid var(--tk-hairline)"><span class="fw-bold">Total</span><span class="fs-20 fw-800" data-total>Rp0</span></div>

                    <?php if (! $isCustomer): ?>
                        <div class="tk-alert tone-info mt-1"><?= icon('info-circle') ?><div>Kamu masuk sebagai <?= esc(role_label($user['role_name'])) ?>. Pemesanan tiket dilakukan dengan akun customer.</div></div>
                    <?php elseif (! $canBuyAny): ?>
                        <button type="button" class="btn btn-primary btn-lg mt-1" disabled><?= $past ? 'Acara sudah berlalu' : 'Tiket tidak tersedia' ?></button>
                    <?php else: ?>
                        <button type="submit" class="btn btn-primary btn-lg mt-1" data-submit hidden><?= $user ? 'Pesan sekarang' : 'Masuk & pesan sekarang' ?></button>
                        <button type="button" class="btn btn-primary btn-lg mt-1" data-empty disabled>Pilih minimal 1 tiket</button>
                    <?php endif ?>
                    <div class="d-flex gap-2 align-items-start fs-12 text-n1" style="line-height:1.5"><?= icon('clock', 'fs-14') ?>Stok direservasi <?= service('settings')->int('payment_timeout_minutes') ?> menit setelah pesanan dibuat. Bayar sebelum batas waktu agar tiket tidak dilepas.</div>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
