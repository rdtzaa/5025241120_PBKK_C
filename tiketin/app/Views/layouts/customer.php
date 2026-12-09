<!doctype html>
<html lang="id">
<head>
    <?= $this->include('partials/head') ?>
    <?= $this->renderSection('head') ?>
</head>
<body>
<a href="#main" class="skip-link">Lewati ke konten</a>
<div class="tk-shell<?= ! empty($surface) ? ' surface' : '' ?>">
    <?= view('partials/customer_nav', ['active' => $active ?? '']) ?>
    <?= $this->renderSection('hero') ?>
    <main id="main" class="<?= esc($mainClass ?? 'tk-container py-4') ?>">
        <?= $this->renderSection('content') ?>
    </main>
    <?php if (empty($noFooter)): ?><?= $this->include('partials/footer') ?><?php endif ?>
</div>
<?= $this->include('partials/scripts') ?>
<?= $this->renderSection('scripts') ?>
</body>
</html>
