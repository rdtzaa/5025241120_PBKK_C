<?= $this->extend('layouts/admin') ?>

<?php
$params = static fn (array $o = []) => http_build_query(array_filter(array_merge([
    'type' => $type, 'from' => $report['from'], 'to' => $report['to'], 'event' => $filters['event_id'],
], $o), static fn ($v) => $v !== null && $v !== ''));
$noPeriod = in_array($type, ['events', 'attendance'], true);
?>

<?= $this->section('header') ?>
<header class="tk-page-header">
    <div class="d-flex flex-column" style="gap:2px">
        <h1>Laporan</h1>
        <span class="sub">Pilih jenis laporan, atur filter, lalu unduh sebagai PDF atau Excel.</span>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= site_url('admin/reports/export?' . $params(['format' => 'pdf'])) ?>" class="btn btn-outline"><?= icon('file-earmark-pdf') ?>Unduh PDF</a>
        <a href="<?= site_url('admin/reports/export?' . $params(['format' => 'xlsx'])) ?>" class="btn btn-primary"><?= icon('file-earmark-spreadsheet') ?>Unduh Excel</a>
    </div>
</header>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<section aria-label="Jenis laporan">
    <div class="row g-3">
        <?php foreach ($types as $k => $t): ?>
            <div class="col-sm-6 col-lg-4 col-xxl-3">
                <a href="<?= site_url('admin/reports?' . $params(['type' => $k])) ?>" class="tk-option tile h-100<?= $type === $k ? ' active' : '' ?>" <?= $type === $k ? 'aria-current="true"' : '' ?>>
                    <span class="tk-icon-chip sm"><?= icon($t['icon']) ?></span>
                    <span class="d-flex flex-column"><span class="fs-14 fw-semibold"><?= esc($t['label']) ?></span><span class="fs-12 <?= $type === $k ? '' : 'text-n1' ?>"><?= $t['id'] ?></span></span>
                </a>
            </div>
        <?php endforeach ?>
    </div>
</section>

<form method="get" class="tk-card d-flex flex-wrap align-items-end" style="padding:16px 20px;gap:12px">
    <input type="hidden" name="type" value="<?= esc($type) ?>">
    <div>
        <label for="r-from" class="form-label">Dari tanggal</label>
        <input id="r-from" type="date" name="from" class="form-control" value="<?= esc($report['from']) ?>" <?= $noPeriod ? 'disabled' : '' ?>>
    </div>
    <div>
        <label for="r-to" class="form-label">Sampai tanggal</label>
        <input id="r-to" type="date" name="to" class="form-control" value="<?= esc($report['to']) ?>" <?= $noPeriod ? 'disabled' : '' ?>>
    </div>
    <div style="min-width:240px">
        <label for="r-ev" class="form-label">Acara</label>
        <select id="r-ev" name="event" class="form-select">
            <option value="">Semua acara</option>
            <?php foreach ($events as $ev): ?><option value="<?= $ev['id'] ?>" <?= (int) $filters['event_id'] === (int) $ev['id'] ? 'selected' : '' ?>><?= esc($ev['event_name']) ?></option><?php endforeach ?>
        </select>
    </div>
    <button type="submit" class="btn btn-primary"><?= icon('funnel') ?>Terapkan</button>
    <?php if ($noPeriod): ?><span class="fs-12 text-n1 align-self-center"><?= icon('info-circle') ?> Laporan ini tidak dibatasi periode.</span><?php endif ?>
</form>

<section class="tk-card" aria-labelledby="pv-h">
    <div class="tk-card-header">
        <div class="d-flex flex-column" style="gap:2px">
            <h2 id="pv-h">Pratinjau · <?= esc($report['title']) ?></h2>
            <span class="fs-12 text-n1"><?= $noPeriod ? 'Semua periode' : tgl($report['from']) . ' – ' . tgl($report['to']) ?> · <?= nf(count($report['rows'])) ?> baris</span>
        </div>
    </div>
    <div style="overflow-x:auto;max-height:560px">
        <table class="tk-table plain" style="min-width:720px">
            <thead><tr><?php foreach ($report['cols'] as $i => $c): ?><th class="<?= $report['align'][$i] === 'r' ? 'num' : '' ?>" <?= $i === 0 ? 'style="padding-left:24px"' : '' ?>><?= esc($c) ?></th><?php endforeach ?></tr></thead>
            <tbody>
            <?php if (! $report['rows']): ?><tr><td colspan="<?= count($report['cols']) ?>" class="text-center text-n1" style="padding:32px">Tidak ada data untuk filter ini.</td></tr><?php endif ?>
            <?php foreach (array_slice($report['rows'], 0, 200) as $row): ?>
                <tr><?php foreach ($row as $i => $v): ?><td class="<?= $report['align'][$i] === 'r' ? 'num' : '' ?>" <?= $i === 0 ? 'style="padding-left:24px"' : '' ?>><?= esc($v) ?></td><?php endforeach ?></tr>
            <?php endforeach ?>
            </tbody>
            <?php if (array_filter($report['foot'], static fn ($v) => $v !== '')): ?>
                <tfoot><tr><?php foreach ($report['foot'] as $i => $v): ?><td class="<?= $report['align'][$i] === 'r' ? 'num' : '' ?>" <?= $i === 0 ? 'style="padding-left:24px"' : '' ?>><?= esc($v) ?></td><?php endforeach ?></tr></tfoot>
            <?php endif ?>
        </table>
    </div>
    <?php if (count($report['rows']) > 200): ?><div class="fs-12 text-n1" style="padding:12px 24px;border-top:1px solid var(--tk-hairline)">Pratinjau menampilkan 200 baris pertama. Unduh PDF/Excel untuk data lengkap.</div><?php endif ?>
</section>
<?= $this->endSection() ?>
