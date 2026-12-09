<?= $this->extend('layouts/admin') ?>

<?= $this->section('header') ?>
<header class="tk-page-header">
    <div class="d-flex flex-column" style="gap:2px">
        <h1>Acara</h1>
        <span class="sub">Kelola data, jadwal, lokasi, dan status publikasi acara.</span>
    </div>
    <a href="<?= site_url('admin/events/new') ?>" class="btn btn-primary"><?= icon('plus-lg') ?>Tambah acara</a>
</header>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column" style="gap:16px">
    <div class="d-flex flex-wrap gap-3 align-items-end justify-content-between">
        <div class="tk-segment" role="tablist" aria-label="Status publikasi">
            <?php foreach (['all' => 'Semua', 'published' => 'Published', 'draft' => 'Draft', 'archived' => 'Archived'] as $k => $l): ?>
                <a href="<?= site_url('admin/events' . ($k === 'all' ? '' : '?status=' . $k)) ?>" role="tab" aria-selected="<?= $status === $k ? 'true' : 'false' ?>" class="<?= $status === $k ? 'active' : '' ?>"><?= $l ?> <span class="count"><?= $counts[$k] ?></span></a>
            <?php endforeach ?>
        </div>
        <form method="get" class="d-flex flex-wrap gap-2">
            <?php if ($status !== 'all'): ?><input type="hidden" name="status" value="<?= esc($status) ?>"><?php endif ?>
            <div class="input-icon"><?= icon('search') ?><label for="ev-q" class="visually-hidden">Cari acara</label>
                <input id="ev-q" name="q" type="search" class="form-control" style="width:240px" placeholder="Cari nama acara" value="<?= esc($q) ?>"></div>
            <label for="ev-cat" class="visually-hidden">Kategori</label>
            <select id="ev-cat" name="category" class="form-select" style="width:auto" data-autosubmit>
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= $cat === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach ?>
            </select>
        </form>
    </div>

    <form action="<?= site_url('admin/events/bulk') ?>" method="post" data-bulk class="d-flex flex-column" style="gap:16px">
        <?= csrf_field() ?>
        <div class="tk-bulkbar" data-bulk-bar hidden role="status">
            <strong><span data-bulk-count>0</span> acara dipilih</strong>
            <button type="submit" name="action" value="publish" class="btn btn-outline-light-tk btn-sm">Publikasikan</button>
            <button type="submit" name="action" value="archive" class="btn btn-outline-light-tk btn-sm">Arsipkan</button>
            <button type="button" class="btn btn-sm ms-auto text-white" data-bulk-clear>Batal</button>
        </div>

        <div class="tk-table-wrap">
            <table class="tk-table" style="min-width:980px">
                <thead><tr>
                    <th style="width:20px"><span class="visually-hidden">Pilih</span></th>
                    <th style="padding-left:8px">Acara</th><th>Kategori</th><th>Jadwal</th><th>Terjual / kuota</th><th>Status</th><th class="text-end">Aksi</th>
                </tr></thead>
                <tbody>
                <?php if (! $events): ?><tr><td colspan="7" class="text-center text-n1" style="padding:32px">Belum ada acara.</td></tr><?php endif ?>
                <?php foreach ($events as $e): $w = $e['total_quota'] > 0 ? round($e['total_sold'] / $e['total_quota'] * 100, 1) : 0; ?>
                    <tr>
                        <td><input type="checkbox" name="ids[]" value="<?= $e['id'] ?>" class="form-check-input m-0" data-bulk-item aria-label="Pilih <?= esc($e['event_name'], 'attr') ?>"></td>
                        <td style="padding-left:8px">
                            <div class="d-flex gap-3 align-items-center">
                                <?= event_cover($e, 'thumb', 20) ?>
                                <div class="d-flex flex-column min-w-0" style="gap:2px">
                                    <a href="<?= site_url('events/' . $e['slug']) ?>" target="_blank" rel="noopener" class="fs-14 fw-bold text-ink"><?= esc($e['event_name']) ?></a>
                                    <span class="text-n1"><?= esc($e['organization'] ?: $e['organizer_name']) ?> · <?= esc($e['city']) ?></span>
                                </div>
                            </div>
                        </td>
                        <td><?= esc($e['category_name']) ?></td>
                        <td class="text-nowrap"><?= tgl($e['event_date']) ?><br><span class="text-n1"><?= jam($e['start_time']) ?>–<?= jam($e['end_time']) ?></span></td>
                        <td style="min-width:140px"><div class="d-flex flex-column gap-2"><span class="tabular"><?= nf($e['total_sold']) ?> / <?= nf($e['total_quota']) ?></span><div class="tk-progress"><div style="width:<?= $w ?>%"></div></div></div></td>
                        <td><?= status_badge('event', $e['status']) ?></td>
                        <td>
                            <div class="d-flex gap-1 justify-content-end">
                                <a href="<?= site_url('admin/events/' . $e['id'] . '/edit') ?>" class="btn btn-outline btn-icon" aria-label="Edit <?= esc($e['event_name'], 'attr') ?>" title="Edit"><?= icon('pencil') ?></a>
                                <a href="<?= site_url('admin/tickets?event=' . $e['id']) ?>" class="btn btn-outline btn-icon" aria-label="Kelola tiket <?= esc($e['event_name'], 'attr') ?>" title="Kategori tiket"><?= icon('ticket-perforated') ?></a>
                                <?php if ($e['status'] !== 'archived'): ?>
                                    <button type="submit" form="arch-<?= $e['id'] ?>" class="btn btn-outline btn-icon danger" aria-label="Arsipkan <?= esc($e['event_name'], 'attr') ?>" title="Arsipkan"><?= icon('archive') ?></button>
                                <?php endif ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </form>
    <?php foreach ($events as $e): if ($e['status'] === 'archived') { continue; } ?>
        <form id="arch-<?= $e['id'] ?>" action="<?= site_url('admin/events/' . $e['id']) ?>" method="post" hidden
              data-confirm="Arsipkan acara ini?" data-confirm-body="<?= esc($e['event_name'], 'attr') ?> akan disembunyikan dari pelanggan. Data booking, pembayaran, dan e-ticket tetap tersimpan (soft delete)." data-confirm-ok="Arsipkan">
            <?= csrf_field() ?><input type="hidden" name="_method" value="DELETE">
        </form>
    <?php endforeach ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 fs-13 text-n1">
        <span>Menampilkan <?= count($events) ?> dari <?= nf($pager->getTotal()) ?> acara</span>
        <?= $pager->links('default', 'tk') ?>
    </div>
</div>
<?= $this->endSection() ?>
