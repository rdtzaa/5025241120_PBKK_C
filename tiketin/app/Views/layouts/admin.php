<!doctype html>
<html lang="id">
<head>
    <?= $this->include('partials/head') ?>
    <?= $this->renderSection('head') ?>
</head>
<body>
<a href="#main" class="skip-link">Lewati ke konten</a>
<div class="tk-admin">
    <div class="tk-mobile-bar">
        <button type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Buka menu"><?= icon('list') ?></button>
        <span class="fw-800 fs-16">TIKETIN</span>
    </div>
    <nav id="sidebar" class="tk-sidebar offcanvas-lg offcanvas-start" tabindex="-1" aria-label="Menu admin">
        <?= view('partials/admin_sidebar', ['nav' => $nav ?? 'dashboard']) ?>
    </nav>
    <div class="tk-main">
        <?= $this->renderSection('header') ?>
        <main id="main" class="tk-page-body">
            <?= $this->include('partials/flash') ?>
            <?= $this->renderSection('content') ?>
        </main>
    </div>
</div>
<?= $this->renderSection('modals') ?>
<?= $this->include('partials/scripts') ?>
<?= $this->renderSection('scripts') ?>
</body>
</html>
