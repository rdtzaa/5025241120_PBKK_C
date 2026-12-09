<!doctype html>
<html lang="id">
<head>
    <?= $this->include('partials/head') ?>
    <meta name="theme-color" content="<?= ! empty($dark) ? '#0E0E10' : '#172029' ?>">
    <?= $this->renderSection('head') ?>
</head>
<body class="tk-officer-body">
<div class="tk-officer<?= ! empty($dark) ? ' dark' : '' ?>">
    <?= $this->renderSection('content') ?>
    <?php if (empty($noNav)): ?>
        <?php $tab ??= 'events'; $ev = $navEventId ?? session('officer_event'); ?>
        <nav class="tk-officer-nav" aria-label="Navigasi petugas">
            <a href="<?= site_url('officer') ?>" class="<?= $tab === 'events' ? 'active' : '' ?>" <?= $tab === 'events' ? 'aria-current="page"' : '' ?>><?= icon('calendar-event') ?>Acara</a>
            <a href="<?= $ev ? site_url('officer/scan/' . $ev) : '#' ?>" class="<?= $tab === 'scan' ? 'active' : '' ?><?= $ev ? '' : ' disabled' ?>" <?= $tab === 'scan' ? 'aria-current="page"' : '' ?>><?= icon('qr-code-scan') ?>Pindai</a>
            <a href="<?= $ev ? site_url('officer/history/' . $ev) : '#' ?>" class="<?= $tab === 'history' ? 'active' : '' ?><?= $ev ? '' : ' disabled' ?>" <?= $tab === 'history' ? 'aria-current="page"' : '' ?>><?= icon('clock-history') ?>Riwayat</a>
        </nav>
    <?php endif ?>
</div>
<?= $this->include('partials/scripts') ?>
<?= $this->renderSection('scripts') ?>
</body>
</html>
