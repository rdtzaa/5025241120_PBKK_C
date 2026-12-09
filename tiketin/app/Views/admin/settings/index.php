<?= $this->extend('layouts/admin') ?>

<?php $v = static fn ($k) => old($k, $s[$k] ?? ''); ?>

<?= $this->section('header') ?>
<header class="tk-page-header">
    <div class="d-flex flex-column" style="gap:2px">
        <h1>Pengaturan</h1>
        <span class="sub">Konfigurasi transaksi dan log aktivitas sistem.</span>
    </div>
    <button type="submit" form="settingsForm" class="btn btn-primary"><?= icon('check-lg') ?>Simpan pengaturan</button>
</header>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-4 align-items-start">
    <div class="col-xl-5 d-flex flex-column" style="gap:24px">
        <form id="settingsForm" class="tk-card" action="<?= site_url('admin/settings') ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <div class="tk-card-header"><h2>Transaksi</h2></div>
            <div class="tk-card-body d-flex flex-column gap-3">
                <div>
                    <label for="s-name" class="form-label">Nama aplikasi</label>
                    <input id="s-name" name="app_name" class="form-control<?= invalid('app_name') ?>" value="<?= esc($v('app_name')) ?>">
                    <?= field_error('app_name') ?>
                </div>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label for="s-fee" class="form-label">Biaya admin (Rp)</label>
                        <input id="s-fee" type="number" min="0" step="500" name="admin_fee" class="form-control<?= invalid('admin_fee') ?>" value="<?= esc($v('admin_fee')) ?>">
                        <?= field_error('admin_fee') ?>
                        <div class="form-text">Per pesanan; tidak dikenakan untuk tiket gratis.</div>
                    </div>
                    <div class="col-sm-6">
                        <label for="s-to" class="form-label">Batas waktu bayar (menit)</label>
                        <input id="s-to" type="number" min="5" max="1440" name="payment_timeout_minutes" class="form-control<?= invalid('payment_timeout_minutes') ?>" value="<?= esc($v('payment_timeout_minutes')) ?>">
                        <?= field_error('payment_timeout_minutes') ?>
                        <div class="form-text">Stok direservasi selama waktu ini.</div>
                    </div>
                    <div class="col-sm-6">
                        <label for="s-max" class="form-label">Maks. tiket per pesanan</label>
                        <input id="s-max" type="number" min="1" max="50" name="max_tickets_per_order" class="form-control<?= invalid('max_tickets_per_order') ?>" value="<?= esc($v('max_tickets_per_order')) ?>">
                        <?= field_error('max_tickets_per_order') ?>
                    </div>
                    <div class="col-sm-6">
                        <label for="s-mail" class="form-label">Email bantuan</label>
                        <input id="s-mail" type="email" name="support_email" class="form-control<?= invalid('support_email') ?>" value="<?= esc($v('support_email')) ?>">
                        <?= field_error('support_email') ?>
                    </div>
                </div>
            </div>
        </form>

        <section class="tk-card" aria-labelledby="int-h">
            <div class="tk-card-header"><h2 id="int-h">Integrasi</h2></div>
            <div class="tk-card-body d-flex flex-column gap-3 fs-13">
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div class="d-flex flex-column"><span class="fw-semibold">Payment gateway</span><span class="text-n1">Webhook: <span class="mono"><?= esc(site_url('webhooks/payment')) ?></span></span></div>
                    <?= $sandbox ? '<span class="tk-badge tone-warning">' . icon('cone-striped') . 'Sandbox</span>' : '<span class="tk-badge tone-success">' . icon('check-lg') . 'Produksi</span>' ?>
                </div>
                <div class="d-flex justify-content-between align-items-center gap-2">
                    <div class="d-flex flex-column"><span class="fw-semibold">Email (SMTP)</span><span class="text-n1">Pengiriman e-ticket & reset password</span></div>
                    <?= $mailOk ? '<span class="tk-badge tone-success">' . icon('check-lg') . 'Terhubung</span>' : '<span class="tk-badge tone-neutral">' . icon('dash-lg') . 'Belum dikonfigurasi</span>' ?>
                </div>
                <div class="text-n1">Kredensial gateway dan SMTP disimpan di file <span class="mono">.env</span>, bukan di database.</div>
            </div>
        </section>
    </div>

    <section class="col-xl-7" aria-labelledby="log-h">
        <div class="tk-card">
            <div class="tk-card-header"><h2 id="log-h">Log aktivitas</h2></div>
            <div style="overflow-x:auto">
                <table class="tk-table plain" style="min-width:620px">
                    <thead><tr><th style="padding-left:24px">Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>IP</th></tr></thead>
                    <tbody>
                    <?php foreach ($logs as $l): ?>
                        <tr>
                            <td class="text-nowrap tabular text-n1" style="padding-left:24px"><?= tgl($l['created_at'], 'dt') ?></td>
                            <td><?= esc($l['user_name'] ?? 'Sistem') ?></td>
                            <td><span class="fw-semibold"><?= esc($l['activity']) ?></span><?= $l['description'] ? '<br><span class="text-n1 fs-12">' . esc($l['description']) . '</span>' : '' ?></td>
                            <td class="mono text-n1"><?= esc($l['ip_address'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end" style="padding:12px 24px;border-top:1px solid var(--tk-hairline)"><?= $pager->links('default', 'tk') ?></div>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
