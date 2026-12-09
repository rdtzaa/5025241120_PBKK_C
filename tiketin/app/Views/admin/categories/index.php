<?= $this->extend('layouts/admin') ?>

<?php
$c   = $editing ?? [];
$v   = static fn ($k, $d = '') => old($k, $c[$k] ?? $d);
$col = $v('color', $colors[0]);
$ic  = $v('icon', $icons[0]);
?>

<?= $this->section('header') ?>
<header class="tk-page-header">
    <div class="d-flex flex-column" style="gap:2px">
        <h1>Kategori acara</h1>
        <span class="sub">Kelompok acara yang tampil di beranda dan filter katalog.</span>
    </div>
</header>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-4 align-items-start">
    <section class="col-xl-7" aria-label="Daftar kategori">
        <div class="tk-table-wrap">
            <table class="tk-table">
                <thead><tr><th>Kategori</th><th>Slug</th><th class="num">Acara</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($cats as $cat): ?>
                    <tr class="<?= $editing && (int) $editing['id'] === (int) $cat['id'] ? 'sel' : '' ?>">
                        <td><div class="d-flex gap-3 align-items-center"><span class="tk-icon-chip sm" style="background:<?= esc($cat['color'], 'attr') ?>;color:#fff"><?= icon($cat['icon']) ?></span><div class="d-flex flex-column"><span class="fw-semibold"><?= esc($cat['category_name']) ?></span><span class="text-n1 fs-12"><?= esc($cat['description'] ?: '—') ?></span></div></div></td>
                        <td class="mono"><?= esc($cat['slug']) ?></td>
                        <td class="num"><?= nf($cat['event_count']) ?></td>
                        <td>
                            <div class="d-flex gap-1 justify-content-end">
                                <a href="<?= site_url('admin/event-categories?edit=' . $cat['id']) ?>" class="btn btn-outline btn-icon" aria-label="Edit <?= esc($cat['category_name'], 'attr') ?>"><?= icon('pencil') ?></a>
                                <form action="<?= site_url('admin/event-categories/' . $cat['id']) ?>" method="post" class="m-0" data-confirm="Hapus kategori ini?" data-confirm-body="Kategori <?= esc($cat['category_name'], 'attr') ?> akan dihapus. Kategori yang masih dipakai acara tidak bisa dihapus." data-confirm-ok="Hapus">
                                    <?= csrf_field() ?><input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="btn btn-outline btn-icon danger" aria-label="Hapus <?= esc($cat['category_name'], 'attr') ?>" <?= $cat['event_count'] > 0 ? 'disabled title="Masih dipakai acara"' : '' ?>><?= icon('trash') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </section>

    <aside class="col-xl-5">
        <form class="tk-card" action="<?= site_url($editing ? 'admin/event-categories/' . $editing['id'] : 'admin/event-categories') ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <?php if ($editing): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
            <div class="tk-card-header"><h2><?= $editing ? 'Edit kategori' : 'Kategori baru' ?></h2><?php if ($editing): ?><a href="<?= site_url('admin/event-categories') ?>" class="btn btn-ghost btn-icon" aria-label="Batal edit"><?= icon('x-lg') ?></a><?php endif ?></div>
            <div class="tk-card-body d-flex flex-column gap-3">
                <div>
                    <label for="c-name" class="form-label">Nama kategori <span class="req">*</span></label>
                    <input id="c-name" name="category_name" class="form-control<?= invalid('category_name') ?>" value="<?= esc($v('category_name')) ?>" required>
                    <?= field_error('category_name') ?>
                </div>
                <div>
                    <label for="c-desc" class="form-label">Deskripsi singkat</label>
                    <input id="c-desc" name="description" class="form-control<?= invalid('description') ?>" value="<?= esc($v('description')) ?>">
                    <?= field_error('description') ?>
                </div>
                <fieldset>
                    <legend class="form-label">Warna</legend>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($colors as $hex): ?>
                            <label class="tk-option compact" style="padding:6px;min-height:0" title="<?= $hex ?>"><input type="radio" name="color" value="<?= $hex ?>" <?= $col === $hex ? 'checked' : '' ?>><span style="width:28px;height:28px;background:<?= $hex ?>;display:block;border-radius:2px"></span><span class="visually-hidden"><?= $hex ?></span></label>
                        <?php endforeach ?>
                    </div>
                </fieldset>
                <fieldset>
                    <legend class="form-label">Ikon</legend>
                    <div class="d-flex flex-wrap gap-2">
                        <?php foreach ($icons as $i): ?>
                            <label class="tk-option compact" style="padding:8px;min-height:0" title="<?= $i ?>"><input type="radio" name="icon" value="<?= $i ?>" <?= $ic === $i ? 'checked' : '' ?>><?= icon($i, 'fs-18') ?><span class="visually-hidden"><?= $i ?></span></label>
                        <?php endforeach ?>
                    </div>
                </fieldset>
                <div class="d-flex justify-content-end gap-2">
                    <?php if ($editing): ?><a href="<?= site_url('admin/event-categories') ?>" class="btn btn-outline">Batal</a><?php endif ?>
                    <button type="submit" class="btn btn-primary"><?= icon('check-lg') ?><?= $editing ? 'Simpan' : 'Tambah kategori' ?></button>
                </div>
            </div>
        </form>
    </aside>
</div>
<?= $this->endSection() ?>
