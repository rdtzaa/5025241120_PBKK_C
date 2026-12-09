<?php $user = current_user(); $active ??= ''; ?>
<nav class="tk-nav" aria-label="Navigasi utama">
    <div class="tk-nav-inner">
        <a href="<?= site_url('/') ?>" class="tk-brand"><?= icon('ticket-perforated') ?><span>TIKETIN</span></a>
        <div class="tk-nav-links">
            <a href="<?= site_url('/') ?>" <?= $active === 'home' ? 'aria-current="page"' : '' ?>>Beranda</a>
            <a href="<?= site_url('events') ?>" <?= $active === 'events' ? 'aria-current="page"' : '' ?>>Jelajahi Acara</a>
            <?php if (! $user || $user['role_name'] === 'customer'): ?>
                <a href="<?= site_url('customer/tickets') ?>" <?= $active === 'tickets' ? 'aria-current="page"' : '' ?>>Tiket Saya</a>
            <?php endif ?>
        </div>
        <?php if ($user): ?>
            <div class="dropdown">
                <button type="button" class="tk-nav-user<?= $active === 'profile' ? ' active' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="tk-avatar sm"><?= esc(initials($user['name'])) ?></span>
                    <span><?= esc(explode(' ', $user['name'])[0]) ?><?= count(explode(' ', $user['name'])) > 1 ? ' ' . esc(mb_substr(explode(' ', $user['name'])[1], 0, 1)) . '.' : '' ?></span>
                    <?= icon('chevron-down', 'fs-12') ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <?php if ($user['role_name'] === 'customer'): ?>
                        <li><a class="dropdown-item" href="<?= site_url('customer/profile') ?>"><?= icon('person') ?>Profil</a></li>
                        <li><a class="dropdown-item" href="<?= site_url('customer/tickets') ?>"><?= icon('ticket-perforated') ?>Tiket saya</a></li>
                        <li><a class="dropdown-item" href="<?= site_url('customer/bookings') ?>"><?= icon('receipt') ?>Riwayat pemesanan</a></li>
                    <?php else: ?>
                        <li><a class="dropdown-item" href="<?= role_home() ?>"><?= icon('grid-1x2') ?>Dashboard <?= esc(role_label($user['role_name'])) ?></a></li>
                    <?php endif ?>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="<?= site_url('logout') ?>" method="post"><?= csrf_field() ?>
                            <button type="submit" class="dropdown-item danger"><?= icon('box-arrow-right') ?>Keluar</button>
                        </form>
                    </li>
                </ul>
            </div>
        <?php else: ?>
            <div class="d-flex gap-2">
                <a href="<?= site_url('login') ?>" class="btn btn-outline-light-tk">Masuk</a>
                <a href="<?= site_url('register') ?>" class="btn btn-white">Daftar</a>
            </div>
        <?php endif ?>
    </div>
</nav>
