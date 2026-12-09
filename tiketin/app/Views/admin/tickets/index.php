<?= $this->extend('layouts/admin') ?>

<?= $this->section('header') ?>
<header class="tk-page-header">
    <div class="d-flex flex-column" style="gap:2px">
        <h1>Kategori tiket</h1>
        <span class="sub">Harga, kuota, dan periode penjualan per acara.</span>
    </div>
    <form method="get" class="d-flex flex-wrap gap-2 align-items-center">
        <label for="t-ev" class="visually-hidden">Acara</label>
        <select id="t-ev" name="event" class="form-select" style="min-width:280px" data-autosubmit>
            <?php if (! $events): ?><option value="">Belum ada acara</option><?php endif ?>
            <?php foreach ($events as $ev): ?>
                <option value="<?= $ev['id'] ?>" <?= $event && (int) $event['id'] === (int) $ev['id'] ? 'selected' : '' ?>><?= esc($ev['event_name']) ?> · <?= tgl($ev['event_date']) ?><?= $ev['status'] !== 'published' ? ' (' . ucfirst($ev['status']) . ')' : '' ?></option>
            <?php endforeach ?>
        </select>
        <?php if ($event): ?><a href="<?= site_url('admin/tickets?event=' . $event['id'] . '&new') ?>" class="btn btn-primary"><?= icon('plus-lg') ?>Tambah kategori</a><?php endif ?>
    </form>
</header>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php if (! $event): ?>
    <div class="tk-empty"><?= icon('calendar-plus') ?><div class="fs-16 fw-semibold">Belum ada acara</div><p class="fs-14 text-n1 m-0">Buat acara terlebih dahulu, lalu tambahkan kategori tiketnya.</p><a href="<?= site_url('admin/events/new') ?>" class="btn btn-primary">Tambah acara</a></div>
<?php else: ?>
<div class="row g-4 align-items-start">
    <section class="<?= $mode ? 'col-xl-7' : 'col-12' ?> d-flex flex-column" style="gap:12px" aria-label="Daftar kategori tiket">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="fs-14"><span class="fw-bold"><?= esc($event['event_name']) ?></span> <span class="text-n1">· <?= tgl($event['event_date'], 'day') ?> · <?= esc($event['city']) ?></span> <?= status_badge('event', $event['status']) ?></div>
            <div class="tk-legend" aria-label="Legenda"><span><i style="background:#172029"></i>Terjual</span><span><i style="background:#F59E0B"></i>Direservasi</span><span><i style="border:1px solid #CECECE"></i>Tersedia</span></div>
        </div>
        <?php if (! $tickets): ?>
            <div class="tk-empty"><?= icon('ticket-perforated') ?><div class="fs-16 fw-semibold">Belum ada kategori tiket</div><p class="fs-14 text-n1 m-0">Tambahkan minimal satu kategori agar acara bisa dipesan.</p></div>
        <?php endif ?>
        <?php foreach ($tickets as $t):
            $q     = max(1, (int) $t['quota']);
            $avail = \App\Models\TicketCategoryModel::available($t);
            $state = stock_state($avail, (int) $t['quota']);
            $on    = (int) $t['is_active'] === 1;
            $sel   = $editing && (int) $editing['id'] === (int) $t['id'];
        ?>
            <article class="tk-card d-flex flex-column" style="padding:18px 20px;gap:12px;<?= $sel ? 'outline:2px solid var(--tk-ink);outline-offset:-1px' : '' ?><?= $on ? '' : ';opacity:.75' ?>">
                <div class="d-flex flex-wrap justify-content-between gap-2 align-items-start">
                    <div class="d-flex flex-column" style="gap:2px">
                        <div class="d-flex align-items-center gap-2"><h2 class="fs-16 fw-bold m-0"><?= esc($t['ticket_name']) ?></h2><?= status_badge('stock', $state) ?></div>
                        <span class="fs-13 text-n1">Dijual <?= tgl($t['sale_start'], 'dmt') ?> – <?= tgl($t['sale_end'], 'dmt') ?> · maks. <?= (int) $t['max_per_order'] ?>/pesanan</span>
                    </div>
                    <span class="fs-18 fw-800"><?= (float) $t['price'] > 0 ? rupiah($t['price']) : 'Gratis' ?></span>
                </div>
                <div class="tk-stockbar" role="img" aria-label="<?= $t['sold_qty'] ?> terjual, <?= $t['reserved_qty'] ?> direservasi, <?= $avail ?> tersedia dari <?= $t['quota'] ?>">
                    <div class="sold" style="width:<?= round($t['sold_qty'] / $q * 100, 1) ?>%"></div><div class="res" style="width:<?= round($t['reserved_qty'] / $q * 100, 1) ?>%"></div><div class="free"></div>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <dl class="tk-stats m-0" style="grid-template-columns:repeat(4,auto);gap:4px 28px">
                        <div><dt>Kuota</dt><dd><?= nf($t['quota']) ?></dd></div>
                        <div><dt>Terjual</dt><dd><?= nf($t['sold_qty']) ?></dd></div>
                        <div><dt>Direservasi</dt><dd><?= nf($t['reserved_qty']) ?></dd></div>
                        <div><dt>Tersedia</dt><dd><?= nf($avail) ?></dd></div>
                    </dl>
                    <div class="d-flex align-items-center gap-2">
                        <form action="<?= site_url('admin/tickets/' . $t['id'] . '/toggle') ?>" method="post" class="m-0">
                            <?= csrf_field() ?>
                            <button type="submit" class="tk-switch<?= $on ? ' on' : '' ?>" role="switch" aria-checked="<?= $on ? 'true' : 'false' ?>" aria-label="Penjualan <?= esc($t['ticket_name'], 'attr') ?>"><span class="track"></span><span class="lbl"><?= $on ? 'Aktif' : 'Nonaktif' ?></span></button>
                        </form>
                        <a href="<?= site_url('admin/tickets?event=' . $event['id'] . '&edit=' . $t['id']) ?>" class="btn btn-outline btn-sm"><?= icon('pencil') ?>Edit</a>
                    </div>
                </div>
            </article>
        <?php endforeach ?>
    </section>

    <?php if ($mode):
        $t   = $editing ?? [];
        $v   = static fn ($k, $d = '') => old($k, $t[$k] ?? $d);
        $dt  = static fn ($k, $d) => ($x = old($k, $t[$k] ?? $d)) ? date('Y-m-d\TH:i', strtotime($x)) : '';
        $min = $editing ? (int) $editing['sold_qty'] + (int) $editing['reserved_qty'] : 1;
    ?>
        <aside class="col-xl-5">
            <form class="tk-card" action="<?= site_url($editing ? 'admin/tickets/' . $editing['id'] : 'admin/tickets') ?>" method="post" novalidate style="position:sticky;top:16px">
                <?= csrf_field() ?>
                <?php if ($editing): ?><input type="hidden" name="_method" value="PUT"><?php else: ?><input type="hidden" name="event_id" value="<?= $event['id'] ?>"><?php endif ?>
                <div class="tk-card-header"><h2><?= $editing ? 'Edit ' . esc($editing['ticket_name']) : 'Kategori tiket baru' ?></h2><a href="<?= site_url('admin/tickets?event=' . $event['id']) ?>" class="btn btn-ghost btn-icon" aria-label="Tutup"><?= icon('x-lg') ?></a></div>
                <div class="tk-card-body d-flex flex-column gap-3">
                    <div>
                        <label for="t-name" class="form-label">Nama kategori <span class="req">*</span></label>
                        <input id="t-name" name="ticket_name" class="form-control<?= invalid('ticket_name') ?>" value="<?= esc($v('ticket_name')) ?>" placeholder="mis. Regular, VIP, Early Bird" required>
                        <?= field_error('ticket_name') ?>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="t-price" class="form-label">Harga (Rp) <span class="req">*</span></label>
                            <input id="t-price" type="number" min="0" step="1000" name="price" class="form-control<?= invalid('price') ?>" value="<?= esc($v('price') === '' ? '' : (int) $v('price')) ?>" required>
                            <?= field_error('price') ?>
                            <div class="form-text">Isi 0 untuk tiket gratis.</div>
                        </div>
                        <div class="col-sm-6">
                            <label for="t-quota" class="form-label">Kuota <span class="req">*</span></label>
                            <input id="t-quota" type="number" min="<?= max(1, $min) ?>" name="quota" class="form-control<?= invalid('quota') ?>" value="<?= esc($v('quota')) ?>" required aria-describedby="t-quota-hint">
                            <?= field_error('quota') ?>
                            <?php if ($editing): ?><div id="t-quota-hint" class="form-text">Minimal <?= nf($min) ?> (terjual <?= nf($editing['sold_qty']) ?> + direservasi <?= nf($editing['reserved_qty']) ?>).</div><?php endif ?>
                        </div>
                        <div class="col-sm-6">
                            <label for="t-start" class="form-label">Mulai dijual <span class="req">*</span></label>
                            <input id="t-start" type="datetime-local" name="sale_start" class="form-control<?= invalid('sale_start') ?>" value="<?= $dt('sale_start', date('Y-m-d H:i')) ?>" required>
                            <?= field_error('sale_start') ?>
                        </div>
                        <div class="col-sm-6">
                            <label for="t-end" class="form-label">Akhir penjualan <span class="req">*</span></label>
                            <input id="t-end" type="datetime-local" name="sale_end" class="form-control<?= invalid('sale_end') ?>" value="<?= $dt('sale_end', date('Y-m-d H:i', strtotime($event['event_date'] . ' ' . $event['start_time']))) ?>" required>
                            <?= field_error('sale_end') ?>
                        </div>
                        <div class="col-sm-6">
                            <label for="t-max" class="form-label">Maks. per pesanan <span class="req">*</span></label>
                            <input id="t-max" type="number" min="1" max="20" name="max_per_order" class="form-control<?= invalid('max_per_order') ?>" value="<?= esc($v('max_per_order', 4)) ?>" required>
                            <?= field_error('max_per_order') ?>
                        </div>
                    </div>
                    <?php if ($editing): ?>
                        <div class="tk-alert tone-info"><?= icon('info-circle') ?><div class="fs-13">Perubahan harga hanya berlaku untuk pesanan baru. Pesanan lama menyimpan harga saat transaksi dibuat (snapshot).</div></div>
                    <?php endif ?>
                    <div class="d-flex gap-2 justify-content-end">
                        <a href="<?= site_url('admin/tickets?event=' . $event['id']) ?>" class="btn btn-outline">Batal</a>
                        <button type="submit" class="btn btn-primary"><?= icon('check-lg') ?><?= $editing ? 'Simpan perubahan' : 'Tambah kategori' ?></button>
                    </div>
                </div>
            </form>
        </aside>
    <?php endif ?>
</div>
<?php endif ?>
<?= $this->endSection() ?>
