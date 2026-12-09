<?= $this->extend('layouts/officer') ?>

<?= $this->section('content') ?>
<header class="o-head">
    <div class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2"><?= icon('ticket-perforated', 'fs-18') ?><span class="fw-800" style="font-size:16px;letter-spacing:.5px">TIKETIN</span><span style="padding:2px 6px;background:var(--tk-accent);font-size:11px;font-weight:700"><?= user_role() === 'officer' ? 'OFFICER' : esc(strtoupper(role_label(user_role()))) ?></span></div>
        <div class="dropdown">
            <button type="button" class="tk-avatar border-0" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun"><?= esc(initials($user['name'])) ?></button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text fs-13"><?= esc($user['name']) ?><br><span class="text-n1"><?= esc($user['email']) ?></span></span></li>
                <?php if (user_role() !== 'officer'): ?><li><a class="dropdown-item" href="<?= site_url('admin/dashboard') ?>"><?= icon('grid-1x2') ?> Dashboard</a></li><?php endif ?>
                <li><form action="<?= site_url('logout') ?>" method="post" class="m-0"><?= csrf_field() ?><button type="submit" class="dropdown-item text-danger-tk"><?= icon('box-arrow-right') ?> Keluar</button></form></li>
            </ul>
        </div>
    </div>
    <div class="d-flex flex-column" style="gap:2px"><h1>Halo, <?= esc(explode(' ', $user['name'])[0]) ?></h1><span class="fs-13" style="color:#CECECE">Pilih acara yang akan kamu jaga.</span></div>
</header>

<main>
    <?= $this->include('partials/flash') ?>
    <h2 class="o-section">HARI INI</h2>
    <?php if (! $today): ?>
        <div class="o-card text-center fs-13 text-n1" style="padding:24px 16px"><?= icon('calendar-x', 'fs-22') ?>Tidak ada acara yang berlangsung hari ini.</div>
    <?php endif ?>
    <?php foreach ($today as $e): $a = $e['att']; ?>
        <a href="<?= site_url('officer/scan/' . $e['id']) ?>" class="o-card primary">
            <div class="d-flex justify-content-between gap-2 align-items-start">
                <div class="d-flex flex-column" style="gap:2px"><span class="fw-bold" style="font-size:15px"><?= esc($e['event_name']) ?></span><span class="fs-12 text-n1"><?= jam($e['start_time']) ?> WIB · <?= esc($e['city']) ?><?= ! empty($e['gate']) ? ' · ' . esc($e['gate']) : '' ?></span></div>
                <span class="tk-badge tone-success sm text-nowrap"><?= icon('check-lg') ?>Check-in dibuka</span>
            </div>
            <div class="d-flex flex-column" style="gap:6px">
                <div class="d-flex justify-content-between fs-13"><span>Sudah check-in</span><strong class="tabular"><?= nf($a['checked_in']) ?> / <?= nf($a['total']) ?></strong></div>
                <div class="tk-progress ok h8"><div style="width:<?= $a['pct'] ?>%"></div></div>
            </div>
            <span class="btn btn-primary" style="min-height:48px"><?= icon('qr-code-scan') ?>Mulai pindai</span>
        </a>
    <?php endforeach ?>

    <?php if ($upcoming): ?>
        <h2 class="o-section" style="margin-top:8px">MENDATANG</h2>
        <?php foreach ($upcoming as $e): ?>
            <div class="o-card flex-row justify-content-between align-items-center" style="gap:8px">
                <div class="d-flex flex-column" style="gap:2px"><span class="fs-14 fw-bold"><?= esc($e['event_name']) ?></span><span class="fs-12 text-n1"><?= tgl($e['event_date'], 'day') ?> · <?= jam($e['start_time']) ?><?= ! empty($e['gate']) ? ' · ' . esc($e['gate']) : '' ?></span></div>
                <span class="tk-badge tone-neutral sm text-nowrap">Belum dibuka</span>
            </div>
        <?php endforeach ?>
    <?php endif ?>

    <?php if ($past): ?>
        <h2 class="o-section" style="margin-top:8px">SELESAI</h2>
        <?php foreach ($past as $e): ?>
            <a href="<?= site_url('officer/history/' . $e['id']) ?>" class="o-card flex-row justify-content-between align-items-center" style="gap:8px">
                <div class="d-flex flex-column" style="gap:2px"><span class="fs-14 fw-bold"><?= esc($e['event_name']) ?></span><span class="fs-12 text-n1"><?= tgl($e['event_date'], 'day') ?> · <?= nf($e['att']['checked_in']) ?>/<?= nf($e['att']['total']) ?> hadir</span></div>
                <?= icon('chevron-right') ?>
            </a>
        <?php endforeach ?>
    <?php endif ?>
    <p class="fs-12 text-n1 m-0 mt-1"><?= user_role() === 'officer' ? 'Hanya acara yang ditugaskan admin yang tampil di sini.' : 'Menampilkan acara published yang dapat Anda validasi.' ?></p>
</main>
<?= $this->endSection() ?>
