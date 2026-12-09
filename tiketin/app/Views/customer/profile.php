<?= $this->extend('layouts/customer') ?>

<?= $this->section('content') ?>
<?php
$activityIcon = static function (string $a): string {
    return match (true) {
        str_contains($a, 'Login'), str_contains($a, 'Logout') => 'box-arrow-in-right',
        str_contains($a, 'Password'), str_contains($a, 'password') => 'lock',
        str_contains($a, 'unduh'), str_contains($a, 'Mengunduh') => 'download',
        str_contains($a, 'berhasil') => 'check-lg',
        str_contains($a, 'booking') => 'ticket-perforated',
        str_contains($a, 'pembayaran') => 'credit-card',
        default => 'clock-history',
    };
};
?>
<div class="row g-4 align-items-start" style="padding:8px 0 40px">
    <nav class="col-lg-3" aria-label="Menu profil">
        <div class="tk-card">
            <div class="d-flex gap-3 align-items-center" style="padding:20px;border-bottom:1px solid var(--tk-hairline)">
                <span class="tk-avatar ink lg"><?= esc(initials($user['name'])) ?></span>
                <div class="d-flex flex-column min-w-0"><span class="fs-15 fw-bold text-truncate"><?= esc($user['name']) ?></span><span class="fs-12 text-n1">Customer sejak <?= tgl($user['created_at'], 'dm') . ' ' . date('Y', strtotime($user['created_at'])) ?></span></div>
            </div>
            <div class="d-flex flex-column" style="padding:8px;gap:4px">
                <?php foreach (['account' => ['Data akun', 'person'], 'password' => ['Ubah password', 'lock'], 'activity' => ['Riwayat aktivitas', 'clock-history']] as $k => [$l, $ic]): ?>
                    <a href="<?= site_url('customer/profile' . ($k === 'account' ? '' : '?tab=' . $k)) ?>" class="tk-menu-btn<?= $tab === $k ? ' active' : '' ?>" <?= $tab === $k ? 'aria-current="page"' : '' ?>><?= icon($ic) ?><?= $l ?></a>
                <?php endforeach ?>
                <form action="<?= site_url('logout') ?>" method="post" class="m-0"><?= csrf_field() ?>
                    <button type="submit" class="tk-menu-btn danger"><?= icon('box-arrow-right') ?>Keluar</button>
                </form>
            </div>
        </div>
    </nav>

    <section class="col-lg-9">
        <div class="tk-card d-flex flex-column" style="padding:28px;gap:20px">
            <?= view('partials/flash', ['hideErrorSummary' => true]) ?>

            <?php if ($tab === 'account'): ?>
                <form action="<?= site_url('customer/profile') ?>" method="post" class="d-flex flex-column" style="gap:18px" novalidate>
                    <?= csrf_field() ?>
                    <div class="d-flex flex-column gap-1"><h1 class="fs-22 fw-800 m-0">Data akun</h1><p class="fs-13 text-n1 m-0">Data ini dipakai untuk mengisi otomatis form pemesanan.</p></div>
                    <div class="row g-3">
                        <div class="col-md-6"><label for="p-name" class="form-label">Nama lengkap</label><input id="p-name" name="name" type="text" class="form-control<?= invalid('name') ?>" value="<?= esc(old('name') ?? $user['name']) ?>" autocomplete="name"><?= field_error('name') ?></div>
                        <div class="col-md-6"><label for="p-phone" class="form-label">No. HP</label><input id="p-phone" name="phone" type="tel" class="form-control<?= invalid('phone') ?>" value="<?= esc(old('phone') ?? $user['phone']) ?>" autocomplete="tel"><?= field_error('phone') ?></div>
                        <div class="col-md-6"><label for="p-email" class="form-label">Email</label><input id="p-email" type="email" class="form-control" value="<?= esc($user['email']) ?>" disabled><span class="form-text d-block">Email dipakai untuk login dan tidak bisa diubah.</span></div>
                        <div class="col-md-6"><span class="form-label d-block">Peran</span><span class="d-flex align-items-center" style="height:44px"><span class="tk-tag">CUSTOMER</span></span></div>
                    </div>
                    <div><button type="submit" class="btn btn-primary" style="min-height:44px;min-width:150px">Simpan perubahan</button></div>
                </form>

            <?php elseif ($tab === 'password'): ?>
                <form action="<?= site_url('customer/profile/password') ?>" method="post" class="d-flex flex-column" style="gap:18px;max-width:440px" novalidate>
                    <?= csrf_field() ?>
                    <div class="d-flex flex-column gap-1"><h1 class="fs-22 fw-800 m-0">Ubah password</h1><p class="fs-13 text-n1 m-0">Gunakan password yang kuat dan tidak dipakai di layanan lain.</p></div>
                    <div><label for="pw-old" class="form-label">Password saat ini</label><input id="pw-old" name="current_password" type="password" autocomplete="current-password" class="form-control<?= invalid('current_password') ?>"><?= field_error('current_password') ?></div>
                    <div><label for="pw-new" class="form-label">Password baru</label><input id="pw-new" name="password" type="password" autocomplete="new-password" class="form-control<?= invalid('password') ?>"><?= field_error('password') ?: '<span class="form-text d-block">Minimal 8 karakter, kombinasi huruf dan angka.</span>' ?></div>
                    <div><label for="pw-new2" class="form-label">Ulangi password baru</label><input id="pw-new2" name="password_confirm" type="password" autocomplete="new-password" class="form-control<?= invalid('password_confirm') ?>"><?= field_error('password_confirm') ?></div>
                    <div><button type="submit" class="btn btn-primary" style="min-height:44px;min-width:150px">Perbarui password</button></div>
                </form>

            <?php else: ?>
                <div class="d-flex flex-column" style="gap:18px">
                    <div class="d-flex flex-column gap-1"><h1 class="fs-22 fw-800 m-0">Riwayat aktivitas</h1><p class="fs-13 text-n1 m-0">Aktivitas penting di akunmu. Kenali yang bukan dari kamu? Segera ubah password.</p></div>
                    <?php if (! $logs): ?>
                        <div class="tk-empty"><?= icon('clock-history') ?><div class="fs-14">Belum ada aktivitas.</div></div>
                    <?php else: ?>
                        <ol class="tk-log">
                            <?php foreach ($logs as $l): ?>
                                <li>
                                    <span class="tk-icon-chip sm"><?= icon($activityIcon($l['activity'])) ?></span>
                                    <div class="flex-grow-1 d-flex flex-column min-w-0" style="gap:2px"><span class="fs-14 fw-semibold"><?= esc($l['activity']) ?></span><span class="fs-12 text-n1"><?= esc(trim(($l['description'] ?? '') . (($l['description'] ?? '') && $l['user_agent'] ? ' · ' : '') . ($l['user_agent'] ?? '') . ($l['ip_address'] ? ' · IP ' . $l['ip_address'] : ''), ' ·')) ?></span></div>
                                    <span class="fs-12 text-n1 text-nowrap"><?= tgl($l['created_at'], 'dt') ?></span>
                                </li>
                            <?php endforeach ?>
                        </ol>
                    <?php endif ?>
                </div>
            <?php endif ?>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
