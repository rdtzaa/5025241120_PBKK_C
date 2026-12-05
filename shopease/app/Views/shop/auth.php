<?php $register = $title === 'Daftar'; ?>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6 col-xl-5">
            <article class="card shadow border-0 my-0">
                <div class="card-header bg-primary text-white text-center p-4">
                    <h1 class="h3 mb-0"><?= $register ? 'Buat Akun Baru' : 'Selamat Datang Kembali' ?></h1>
                </div>
                <div class="card-body p-4">
                    <div class="auth-tabs mb-4">
                        <a href="<?= site_url('login') ?>" <?= $register ? '' : 'class="current" aria-current="page"' ?>>Masuk</a>
                        <a href="<?= site_url('register') ?>" <?= $register ? 'class="current" aria-current="page"' : '' ?>>Daftar</a>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger" role="alert">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?><li><?= esc($error) ?></li><?php endforeach ?>
                            </ul>
                        </div>
                    <?php endif ?>

                    <form action="<?= site_url($register ? 'register' : 'login') ?>" method="post">
                        <?= csrf_field() ?>
                        <?php if ($register): ?>
                            <div class="mb-3">
                                <label for="auth-name" class="form-label">Nama lengkap</label>
                                <input id="auth-name" class="form-control" name="name" required minlength="3" maxlength="100" autocomplete="name" value="<?= esc($values['name'] ?? '') ?>">
                            </div>
                        <?php endif ?>

                        <div class="mb-3">
                            <label for="auth-email" class="form-label">Email</label>
                            <input id="auth-email" class="form-control" type="email" name="email" required maxlength="100" autocomplete="email" value="<?= esc($values['email'] ?? '') ?>">
                        </div>

                        <?php if ($register): ?>
                            <div class="mb-3">
                                <label for="auth-phone" class="form-label">Nomor telepon (opsional)</label>
                                <input id="auth-phone" class="form-control" type="tel" name="phone" maxlength="20" autocomplete="tel" value="<?= esc($values['phone'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label for="auth-address" class="form-label">Alamat (opsional)</label>
                                <textarea id="auth-address" class="form-control" name="address" maxlength="1000" autocomplete="street-address" rows="2"><?= esc($values['address'] ?? '') ?></textarea>
                            </div>
                        <?php endif ?>

                        <div class="mb-3">
                            <label for="auth-password" class="form-label">Kata sandi</label>
                            <input id="auth-password" class="form-control" type="password" name="password" required autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" <?= $register ? 'minlength="8" placeholder="Minimal 8 karakter"' : '' ?>>
                        </div>

                        <?php if ($register): ?>
                            <div class="mb-3">
                                <label for="auth-confirm" class="form-label">Konfirmasi kata sandi</label>
                                <input id="auth-confirm" class="form-control" type="password" name="password_confirm" required autocomplete="new-password">
                            </div>
                        <?php endif ?>
                        <button type="submit" class="btn btn-primary w-100"><?= esc($title) ?></button>
                    </form>
                </div>
            </article>
        </div>
    </div>
</div>
