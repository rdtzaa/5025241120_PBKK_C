<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<div class="tk-auth">
    <aside>
        <a href="<?= site_url('/') ?>" class="tk-brand" style="font-size:22px"><?= icon('ticket-perforated') ?><span>TIKETIN</span></a>
        <div class="d-flex flex-column" style="gap:24px;max-width:460px">
            <h1>Satu akun untuk semua tiketmu</h1>
            <div class="d-flex flex-column" style="gap:16px">
                <?php foreach ([
                    ['search', 'Cari acara lebih cepat', 'Filter berdasarkan kategori, kota, dan tanggal.'],
                    ['qr-code-scan', 'E-ticket dengan QR Code', 'Diterbitkan otomatis setelah pembayaran terverifikasi.'],
                    ['shield-check', 'Transaksi aman', 'Pembayaran lewat gateway resmi, riwayat tersimpan di akunmu.'],
                ] as [$ic, $t, $b]): ?>
                    <div class="d-flex gap-3 align-items-start">
                        <span class="perk-icon"><?= icon($ic) ?></span>
                        <div class="d-flex flex-column" style="gap:2px"><span class="fs-14 fw-bold"><?= $t ?></span><span class="fs-13" style="line-height:1.5;color:#CECECE"><?= $b ?></span></div>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
        <div class="fs-12" style="color:#CECECE">Admin, penyelenggara, dan petugas masuk lewat halaman yang sama — sistem mengarahkan sesuai peran.</div>
    </aside>

    <main>
        <div class="form-wrap">
            <?php if (in_array($mode, ['login', 'register'], true)): ?>
                <div class="tabs" role="tablist" aria-label="Masuk atau daftar">
                    <a href="<?= site_url('login') ?>" role="tab" aria-selected="<?= $mode === 'login' ? 'true' : 'false' ?>" class="<?= $mode === 'login' ? 'active' : '' ?>">Masuk</a>
                    <a href="<?= site_url('register') ?>" role="tab" aria-selected="<?= $mode === 'register' ? 'true' : 'false' ?>" class="<?= $mode === 'register' ? 'active' : '' ?>">Daftar</a>
                </div>
            <?php endif ?>

            <?= view('partials/flash', ['hideErrorSummary' => true]) ?>

            <?php if ($mode === 'login'): ?>
                <form action="<?= site_url('auth/login') ?>" method="post" class="d-flex flex-column" style="gap:16px" novalidate>
                    <?= csrf_field() ?>
                    <div class="d-flex flex-column gap-1">
                        <h2 class="fs-26 fw-800 m-0">Selamat datang kembali</h2>
                        <p class="fs-14 text-n1 m-0">Masuk dengan email dan password akunmu.</p>
                    </div>
                    <div>
                        <label for="l-email" class="form-label">Email</label>
                        <input id="l-email" name="email" type="email" autocomplete="email" class="form-control<?= invalid('email') ?>" placeholder="nama@email.com" value="<?= esc(old('email')) ?>" required autofocus>
                        <?= field_error('email') ?>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between align-items-baseline">
                            <label for="l-pass" class="form-label">Password</label>
                            <a href="<?= site_url('forgot-password') ?>" class="fs-12 fw-semibold">Lupa password?</a>
                        </div>
                        <div class="tk-pass">
                            <input id="l-pass" name="password" type="password" autocomplete="current-password" class="form-control<?= invalid('password') ?>" required>
                            <button type="button" data-toggle-pass="l-pass" aria-label="Tampilkan password"><?= icon('eye') ?></button>
                        </div>
                        <?= field_error('password') ?>
                    </div>
                    <button type="submit" class="btn btn-primary" style="min-height:44px">Masuk</button>
                    <p class="text-center fs-13 text-n1 m-0">Belum punya akun? <a href="<?= site_url('register') ?>" class="fw-semibold">Daftar gratis</a></p>
                </form>

            <?php elseif ($mode === 'register'): ?>
                <form action="<?= site_url('auth/register') ?>" method="post" class="d-flex flex-column" style="gap:14px" novalidate>
                    <?= csrf_field() ?>
                    <div class="d-flex flex-column gap-1">
                        <h2 class="fs-26 fw-800 m-0">Buat akun pelanggan</h2>
                        <p class="fs-14 text-n1 m-0">Gratis, dan hanya butuh satu menit.</p>
                    </div>
                    <div>
                        <label for="r-name" class="form-label">Nama lengkap</label>
                        <input id="r-name" name="name" type="text" autocomplete="name" class="form-control<?= invalid('name') ?>" value="<?= esc(old('name')) ?>" required>
                        <?= field_error('name') ?>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="r-email" class="form-label">Email</label>
                            <input id="r-email" name="email" type="email" autocomplete="email" class="form-control<?= invalid('email') ?>" value="<?= esc(old('email')) ?>" required>
                            <?= field_error('email') ?>
                        </div>
                        <div class="col-sm-6">
                            <label for="r-phone" class="form-label">No. HP</label>
                            <input id="r-phone" name="phone" type="tel" autocomplete="tel" placeholder="08xx" class="form-control<?= invalid('phone') ?>" value="<?= esc(old('phone')) ?>" required>
                            <?= field_error('phone') ?>
                        </div>
                    </div>
                    <div>
                        <label for="r-pass" class="form-label">Password</label>
                        <div class="tk-pass">
                            <input id="r-pass" name="password" type="password" autocomplete="new-password" aria-describedby="r-pass-hint" class="form-control<?= invalid('password') ?>" required>
                            <button type="button" data-toggle-pass="r-pass" aria-label="Tampilkan password"><?= icon('eye') ?></button>
                        </div>
                        <?= field_error('password') ?: '<div id="r-pass-hint" class="form-text">Minimal 8 karakter, kombinasi huruf dan angka.</div>' ?>
                    </div>
                    <div>
                        <label for="r-pass2" class="form-label">Konfirmasi password</label>
                        <input id="r-pass2" name="password_confirm" type="password" autocomplete="new-password" class="form-control<?= invalid('password_confirm') ?>" required>
                        <?= field_error('password_confirm') ?>
                    </div>
                    <div>
                        <label class="d-flex align-items-start gap-2 fs-13 text-n1" style="line-height:1.5">
                            <input type="checkbox" name="terms" value="1" class="form-check-input flex-none mt-0" style="margin-top:2px!important" <?= old('terms') ? 'checked' : '' ?>>
                            <span>Saya setuju dengan <a href="#" class="fw-semibold">Syarat &amp; Ketentuan</a> TIKETIN.</span>
                        </label>
                        <?= field_error('terms') ?>
                    </div>
                    <button type="submit" class="btn btn-primary" style="min-height:44px">Buat akun</button>
                </form>

            <?php elseif ($mode === 'forgot'): ?>
                <form action="<?= site_url('auth/forgot') ?>" method="post" class="d-flex flex-column" style="gap:16px" novalidate>
                    <?= csrf_field() ?>
                    <a href="<?= site_url('login') ?>" class="align-self-start d-inline-flex align-items-center gap-2 fs-14 fw-semibold" style="padding:8px 0"><?= icon('arrow-left') ?>Kembali ke Masuk</a>
                    <div class="d-flex flex-column gap-1">
                        <h2 class="fs-26 fw-800 m-0">Reset password</h2>
                        <p class="fs-14 text-n1 m-0" style="line-height:1.5">Masukkan email akunmu. Kami kirim tautan untuk membuat password baru.</p>
                    </div>
                    <div>
                        <label for="f-email" class="form-label">Email</label>
                        <input id="f-email" name="email" type="email" autocomplete="email" class="form-control<?= invalid('email') ?>" value="<?= esc(old('email')) ?>" required>
                        <?= field_error('email') ?>
                    </div>
                    <button type="submit" class="btn btn-primary" style="min-height:44px">Kirim tautan reset</button>
                    <?php if ($dev = session('dev_link')): ?>
                        <div class="tk-alert tone-info"><?= icon('info-circle') ?><div><span class="tk-alert-title">Mode pengembangan</span>SMTP belum dikonfigurasi, jadi tautan ditampilkan di sini: <a href="<?= esc($dev, 'attr') ?>" class="fw-semibold" style="overflow-wrap:anywhere">buka tautan reset</a></div></div>
                    <?php endif ?>
                </form>

            <?php else: ?>
                <form action="<?= site_url('auth/reset') ?>" method="post" class="d-flex flex-column" style="gap:16px" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="token" value="<?= esc($token) ?>">
                    <div class="d-flex flex-column gap-1">
                        <h2 class="fs-26 fw-800 m-0">Buat password baru</h2>
                        <p class="fs-14 text-n1 m-0">Gunakan password yang belum pernah kamu pakai.</p>
                    </div>
                    <div>
                        <label for="n-pass" class="form-label">Password baru</label>
                        <input id="n-pass" name="password" type="password" autocomplete="new-password" class="form-control<?= invalid('password') ?>" required>
                        <?= field_error('password') ?: '<div class="form-text">Minimal 8 karakter, kombinasi huruf dan angka.</div>' ?>
                    </div>
                    <div>
                        <label for="n-pass2" class="form-label">Konfirmasi password</label>
                        <input id="n-pass2" name="password_confirm" type="password" autocomplete="new-password" class="form-control<?= invalid('password_confirm') ?>" required>
                        <?= field_error('password_confirm') ?>
                    </div>
                    <button type="submit" class="btn btn-primary" style="min-height:44px">Simpan password</button>
                </form>
            <?php endif ?>
        </div>
    </main>
</div>
<?= $this->endSection() ?>
