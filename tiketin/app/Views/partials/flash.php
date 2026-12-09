<?php
$flashes = [
    'success' => ['success', 'check-circle'],
    'error'   => ['danger', 'exclamation-triangle'],
    'warning' => ['warning', 'clock'],
    'info'    => ['info', 'info-circle'],
];
$errors = session('errors');
?>
<?php if (array_filter(array_map(static fn ($k) => session($k), array_keys($flashes))) || (! empty($errors) && empty($hideErrorSummary))): ?>
<div class="tk-flash-stack <?= esc($flashClass ?? '') ?>">
    <?php foreach ($flashes as $key => [$tone, $ic]): ?>
        <?php if ($msg = session($key)): ?>
            <div class="tk-alert tone-<?= $tone ?>" role="<?= $tone === 'danger' ? 'alert' : 'status' ?>">
                <?= icon($ic) ?>
                <div><?= is_array($msg) ? esc(implode(' ', $msg)) : esc($msg) ?></div>
            </div>
        <?php endif ?>
    <?php endforeach ?>
    <?php if (! empty($errors) && empty($hideErrorSummary)): ?>
        <div class="tk-alert tone-danger" role="alert">
            <?= icon('exclamation-triangle') ?>
            <div><span class="tk-alert-title">Periksa kembali isian kamu</span>
                <?php foreach ((array) $errors as $e): ?><div><?= esc($e) ?></div><?php endforeach ?>
            </div>
        </div>
    <?php endif ?>
</div>
<?php endif ?>
