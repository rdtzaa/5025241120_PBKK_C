<?= $this->extend('layouts/admin') ?>

<?php
$e   = $event ?? [];
$val = static fn (string $k, $d = '') => old($k, $e[$k] ?? $d);
$st  = $val('status', 'draft');
?>

<?= $this->section('header') ?>
<header class="tk-page-header">
    <div class="d-flex flex-column" style="gap:2px">
        <nav aria-label="Breadcrumb" class="fs-12"><a href="<?= site_url('admin/events') ?>">Acara</a> <span class="text-n1">/ <?= $event ? 'Edit' : 'Tambah' ?></span></nav>
        <h1><?= $event ? esc($event['event_name']) : 'Tambah acara' ?></h1>
    </div>
    <div class="d-flex gap-2">
        <?php if ($event): ?><a href="<?= site_url('events/' . $event['slug']) ?>" target="_blank" rel="noopener" class="btn btn-outline"><?= icon('eye') ?>Pratinjau</a><?php endif ?>
        <a href="<?= site_url('admin/events') ?>" class="btn btn-outline">Batal</a>
        <button type="submit" form="eventForm" class="btn btn-primary"><?= icon('check-lg') ?>Simpan acara</button>
    </div>
</header>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<form id="eventForm" action="<?= site_url($event ? 'admin/events/' . $event['id'] : 'admin/events') ?>" method="post" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>
    <?php if ($event): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
    <div class="row g-4 align-items-start">
        <div class="col-xl-8 d-flex flex-column" style="gap:24px">
            <section class="tk-card" aria-labelledby="s-info">
                <div class="tk-card-header"><h2 id="s-info">Informasi acara</h2></div>
                <div class="tk-card-body d-flex flex-column gap-3">
                    <div>
                        <label for="f-name" class="form-label">Nama acara <span class="req">*</span></label>
                        <input id="f-name" name="event_name" class="form-control<?= invalid('event_name') ?>" value="<?= esc($val('event_name')) ?>" maxlength="150" required data-slug-source>
                        <?= field_error('event_name') ?>
                        <div class="form-text">URL: <?= esc(site_url('events/')) ?><span class="mono" data-slug-out><?= esc($e['slug'] ?? 'nama-acara') ?></span></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="f-cat" class="form-label">Kategori acara <span class="req">*</span></label>
                            <select id="f-cat" name="category_id" class="form-select<?= invalid('category_id') ?>" required>
                                <option value="">Pilih kategori</option>
                                <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= (string) $val('category_id') === (string) $c['id'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach ?>
                            </select>
                            <?= field_error('category_id') ?>
                        </div>
                        <div class="col-md-6">
                            <?php if (user_role() === 'admin'): ?>
                                <label for="f-org" class="form-label">Penyelenggara <span class="req">*</span></label>
                                <select id="f-org" name="organizer_id" class="form-select<?= invalid('organizer_id') ?>" required>
                                    <option value="">Pilih penyelenggara</option>
                                    <?php foreach ($organizers as $o): ?><option value="<?= $o['id'] ?>" <?= (string) $val('organizer_id') === (string) $o['id'] ? 'selected' : '' ?>><?= esc($o['organization'] ?: $o['name']) ?> — <?= esc($o['name']) ?></option><?php endforeach ?>
                                </select>
                                <?= field_error('organizer_id') ?>
                            <?php else: ?>
                                <span class="form-label d-block">Penyelenggara</span>
                                <div class="form-control" style="background:var(--tk-surface)"><?= esc(current_user()['organization'] ?: current_user()['name']) ?></div>
                            <?php endif ?>
                        </div>
                    </div>
                    <div>
                        <label for="f-desc" class="form-label">Deskripsi</label>
                        <textarea id="f-desc" name="description" rows="6" class="form-control<?= invalid('description') ?>" maxlength="5000"><?= esc($val('description')) ?></textarea>
                        <?= field_error('description') ?>
                        <div class="form-text">Baris yang diawali "- " ditampilkan sebagai daftar poin.</div>
                    </div>
                </div>
            </section>

            <section class="tk-card" aria-labelledby="s-time">
                <div class="tk-card-header"><h2 id="s-time">Jadwal</h2></div>
                <div class="tk-card-body row g-3">
                    <div class="col-md-4">
                        <label for="f-date" class="form-label">Tanggal <span class="req">*</span></label>
                        <input id="f-date" type="date" name="event_date" class="form-control<?= invalid('event_date') ?>" value="<?= esc($val('event_date')) ?>" <?= $event ? '' : 'min="' . date('Y-m-d') . '"' ?> required>
                        <?= field_error('event_date') ?>
                    </div>
                    <div class="col-md-4">
                        <label for="f-start" class="form-label">Jam mulai <span class="req">*</span></label>
                        <input id="f-start" type="time" name="start_time" class="form-control<?= invalid('start_time') ?>" value="<?= esc(substr((string) $val('start_time'), 0, 5)) ?>" required>
                        <?= field_error('start_time') ?>
                    </div>
                    <div class="col-md-4">
                        <label for="f-end" class="form-label">Jam selesai <span class="req">*</span></label>
                        <input id="f-end" type="time" name="end_time" class="form-control<?= invalid('end_time') ?>" value="<?= esc(substr((string) $val('end_time'), 0, 5)) ?>" required aria-describedby="f-end-live">
                        <?= field_error('end_time') ?>
                        <div id="f-end-live" class="tk-field-error" hidden><?= icon('exclamation-circle') ?>Harus setelah jam mulai.</div>
                    </div>
                </div>
            </section>

            <section class="tk-card" aria-labelledby="s-loc">
                <div class="tk-card-header"><h2 id="s-loc">Lokasi</h2></div>
                <div class="tk-card-body row g-3">
                    <div class="col-md-7">
                        <label for="f-venue" class="form-label">Nama venue <span class="req">*</span></label>
                        <input id="f-venue" name="venue" class="form-control<?= invalid('venue') ?>" value="<?= esc($val('venue')) ?>" required>
                        <?= field_error('venue') ?>
                    </div>
                    <div class="col-md-5">
                        <label for="f-city" class="form-label">Kota <span class="req">*</span></label>
                        <input id="f-city" name="city" class="form-control<?= invalid('city') ?>" value="<?= esc($val('city')) ?>" required>
                        <?= field_error('city') ?>
                    </div>
                    <div class="col-12">
                        <label for="f-addr" class="form-label">Alamat lengkap <span class="req">*</span></label>
                        <textarea id="f-addr" name="address" rows="2" class="form-control<?= invalid('address') ?>" required><?= esc($val('address')) ?></textarea>
                        <?= field_error('address') ?>
                    </div>
                </div>
            </section>
        </div>

        <aside class="col-xl-4 d-flex flex-column" style="gap:24px">
            <section class="tk-card" aria-labelledby="s-status">
                <div class="tk-card-header"><h2 id="s-status">Status publikasi</h2></div>
                <fieldset class="tk-card-body d-flex flex-column gap-2 m-0">
                    <legend class="visually-hidden">Status publikasi</legend>
                    <?php foreach ([
                        'draft'     => ['Draft', 'Belum terlihat oleh pelanggan.'],
                        'published' => ['Published', 'Tampil di katalog dan bisa dipesan.'],
                        'archived'  => ['Archived', 'Disembunyikan; histori transaksi tetap tersimpan.'],
                    ] as $k => [$l, $d]): ?>
                        <label class="tk-option compact">
                            <input type="radio" name="status" value="<?= $k ?>" <?= $st === $k ? 'checked' : '' ?>>
                            <span class="dot"></span>
                            <span class="d-flex flex-column"><span class="fs-14 fw-semibold"><?= $l ?></span><span class="fs-12 text-n1"><?= $d ?></span></span>
                        </label>
                    <?php endforeach ?>
                    <?= field_error('status') ?>
                </fieldset>
            </section>

            <section class="tk-card" aria-labelledby="s-poster">
                <div class="tk-card-header"><h2 id="s-poster">Poster</h2></div>
                <div class="tk-card-body d-flex flex-column gap-3">
                    <div id="posterPreview"><?= $event ? event_cover($event + ['color' => $color], 'poster169', 40) : '<div class="tk-cover poster169" style="background:' . esc($color, 'attr') . '"><i class="bi bi-image" style="font-size:40px" aria-hidden="true"></i></div>' ?></div>
                    <label class="tk-upload<?= ! empty((session('errors') ?? [])['poster']) ? ' border-danger' : '' ?>" for="f-poster">
                        <?= icon('cloud-arrow-up', 'fs-22') ?>
                        <span class="fs-14 fw-semibold">Pilih file poster</span>
                        <span class="fs-12 text-n1" data-file-name>JPG, PNG, atau WebP · maks. 2 MB · rasio 16:9</span>
                    </label>
                    <input id="f-poster" type="file" name="poster" accept="image/jpeg,image/png,image/webp" class="visually-hidden" data-preview-target="posterPreview">
                    <?= field_error('poster') ?>
                </div>
            </section>

            <?php if ($event): ?>
                <section class="tk-card" aria-labelledby="s-tix">
                    <div class="tk-card-header"><h2 id="s-tix">Kategori tiket</h2><a href="<?= site_url('admin/tickets?event=' . $event['id']) ?>" class="fs-14 fw-semibold">Kelola</a></div>
                    <div class="tk-card-body d-flex flex-column gap-2">
                        <?php if (! $tickets): ?><div class="fs-13 text-n1">Belum ada kategori tiket. Acara tidak bisa dipesan sebelum tiket ditambahkan.</div><?php endif ?>
                        <?php foreach ($tickets as $t): ?>
                            <div class="d-flex justify-content-between gap-2 fs-13" style="padding:8px 0;border-bottom:1px solid var(--tk-raised)">
                                <span><span class="fw-semibold"><?= esc($t['ticket_name']) ?></span> <span class="text-n1">· <?= rupiah($t['price']) ?></span></span>
                                <span class="tabular"><?= nf($t['sold_qty']) ?>/<?= nf($t['quota']) ?></span>
                            </div>
                        <?php endforeach ?>
                    </div>
                </section>
            <?php else: ?>
                <div class="tk-alert tone-info"><?= icon('info-circle') ?><div>Setelah acara disimpan, Anda diarahkan ke halaman kategori tiket untuk menambah harga dan kuota.</div></div>
            <?php endif ?>
        </aside>
    </div>
</form>
<?= $this->endSection() ?>
