<?php
$user  = current_user();
$isOrg = $user['role_name'] === 'organizer';
$nav ??= 'dashboard';
$it    = static fn (string $id, string $label, string $icon, string $href) => compact('id', 'label', 'icon', 'href');
$groups = $isOrg ? [
    'UTAMA'       => [$it('dashboard', 'Dashboard', 'grid-1x2', 'admin/dashboard')],
    'ACARA SAYA'  => [$it('events', 'Acara', 'calendar-event', 'admin/events'), $it('tickets', 'Kategori tiket', 'ticket-perforated', 'admin/tickets')],
    'TRANSAKSI'   => [$it('bookings', 'Pemesanan', 'clipboard-check', 'admin/bookings'), $it('attendees', 'Peserta', 'person-check', 'admin/attendees')],
    'OPERASIONAL' => [$it('checkin', 'Check-in', 'qr-code-scan', 'admin/checkins'), $it('reports', 'Laporan', 'bar-chart', 'admin/reports')],
] : [
    'UTAMA'       => [$it('dashboard', 'Dashboard', 'grid-1x2', 'admin/dashboard')],
    'MASTER DATA' => [$it('users', 'Pengguna', 'people', 'admin/users'), $it('eventcats', 'Kategori acara', 'tags', 'admin/event-categories'), $it('events', 'Acara', 'calendar-event', 'admin/events'), $it('tickets', 'Kategori tiket', 'ticket-perforated', 'admin/tickets')],
    'TRANSAKSI'   => [$it('bookings', 'Pemesanan', 'clipboard-check', 'admin/bookings'), $it('payments', 'Pembayaran', 'credit-card', 'admin/payments'), $it('etickets', 'E-ticket', 'qr-code', 'admin/etickets')],
    'OPERASIONAL' => [$it('checkin', 'Check-in', 'qr-code-scan', 'admin/checkins'), $it('reports', 'Laporan', 'bar-chart', 'admin/reports'), $it('settings', 'Pengaturan', 'gear', 'admin/settings')],
];
?>
<div class="tk-sidebar-inner">
    <div class="d-flex align-items-center">
        <a href="<?= site_url('admin/dashboard') ?>" class="brand flex-grow-1">
            <?= icon('ticket-perforated', 'fs-22') ?><span>TIKETIN</span>
            <span class="role-tag"><?= $isOrg ? 'EO' : 'ADMIN' ?></span>
        </a>
        <button type="button" class="btn-close btn-close-white d-lg-none ms-2" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup menu"></button>
    </div>
    <div class="d-flex flex-column" style="gap:16px">
        <?php foreach ($groups as $label => $items): ?>
            <div class="d-flex flex-column" style="gap:2px">
                <div class="group-label"><?= esc($label) ?></div>
                <?php foreach ($items as $i): ?>
                    <a href="<?= site_url($i['href']) ?>" class="nav-item-tk<?= $i['id'] === $nav ? ' active' : '' ?>" <?= $i['id'] === $nav ? 'aria-current="page"' : '' ?>><?= icon($i['icon']) ?><?= esc($i['label']) ?></a>
                <?php endforeach ?>
            </div>
        <?php endforeach ?>
        <div class="d-flex flex-column" style="gap:2px">
            <a href="<?= site_url('/') ?>" class="nav-item-tk" target="_blank" rel="noopener"><?= icon('box-arrow-up-right') ?>Lihat situs</a>
        </div>
    </div>
    <div class="user">
        <span class="tk-avatar"><?= esc(initials($user['name'])) ?></span>
        <div class="d-flex flex-column min-w-0 flex-grow-1">
            <span class="fs-13 fw-semibold text-truncate"><?= esc($user['name']) ?></span>
            <span class="fs-12 text-n2"><?= esc(role_label($user['role_name'])) ?></span>
        </div>
        <form action="<?= site_url('logout') ?>" method="post" class="m-0"><?= csrf_field() ?>
            <button type="submit" class="logout" aria-label="Keluar" title="Keluar"><?= icon('box-arrow-right') ?></button>
        </form>
    </div>
</div>
