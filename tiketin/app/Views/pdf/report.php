<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title><?= esc($report['title']) ?></title><?= view('pdf/_style') ?></head>
<body>
<table><tr><td class="brand">TIKETIN</td><td class="r"><div style="font-size:14px;font-weight:bold">LAPORAN <?= esc(mb_strtoupper($report['title'])) ?></div>
    <div class="muted"><?= esc($meta) ?></div></td></tr></table>
<div style="height:1px;background:#172029;margin:12px 0 16px"></div>
<table class="grid">
    <thead><tr><?php foreach ($report['cols'] as $i => $c): ?><th class="<?= $report['align'][$i] === 'r' ? 'r' : '' ?>"><?= esc($c) ?></th><?php endforeach ?></tr></thead>
    <tbody>
    <?php if (! $report['rows']): ?><tr><td colspan="<?= count($report['cols']) ?>" class="muted">Tidak ada data pada periode ini.</td></tr><?php endif ?>
    <?php foreach ($report['rows'] as $row): ?>
        <tr><?php foreach ($row as $i => $v): ?><td class="<?= $report['align'][$i] === 'r' ? 'r' : '' ?>"><?= esc($v) ?></td><?php endforeach ?></tr>
    <?php endforeach ?>
    </tbody>
    <tfoot><tr><?php foreach ($report['foot'] as $i => $v): ?><td class="<?= $report['align'][$i] === 'r' ? 'r' : '' ?>"><?= esc($v) ?></td><?php endforeach ?></tr></tfoot>
</table>
<p class="muted" style="margin-top:18px;font-size:9px">Dicetak oleh <?= esc($printedBy) ?> pada <?= tgl(date('Y-m-d H:i:s'), 'dt') ?> WIB.</p>
</body></html>
