<?php /** @var array $stats */ ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 mb-1">Kelola Produk</h1>
        <p class="text-secondary mb-0">Tambah, ubah, cari, dan pantau stok produk ShopEase.</p>
    </div>
    <a class="btn btn-primary" href="/admin/products/create">+ Tambah Produk</a>
</div>

<!-- Tugas 4 — Dashboard Product -->
<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Total Produk', $stats['products'], 'primary'],
        ['Total Kategori', $stats['categories'], 'info'],
        ['Produk Tersedia', $stats['available'], 'success'],
        ['Tidak Tersedia', $stats['unavailable'], 'secondary'],
        ['Stok Menipis (≤ ' . $lowStock . ')', $stats['low_stock'], 'warning'],
        ['Stok Habis', $stats['out_stock'], 'danger'],
    ];
    foreach ($cards as [$label, $value, $color]): ?>
        <div class="col-6 col-md-4 col-xl-2">
            <div class="card stat-card shadow-sm h-100" style="border-left-color: var(--bs-<?= $color ?>)">
                <div class="card-body py-3">
                    <div class="text-secondary small"><?= esc($label) ?></div>
                    <div class="stat-value text-<?= $color ?>"><?= (int) $value ?></div>
                </div>
            </div>
        </div>
    <?php endforeach ?>
</div>

<!-- Tugas 1 + 3 — pencarian, filter kategori, filter stok -->
<form class="card card-body shadow-sm mb-4" method="get" action="/admin/products">
    <div class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label" for="q">Cari nama produk</label>
            <input class="form-control" id="q" name="q" value="<?= esc($q) ?>" placeholder="Contoh: sneakers">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="category">Kategori</label>
            <select class="form-select" id="category" name="category">
                <option value="0">Semua kategori</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id_category'] ?>" <?= (int) $category === (int) $c['id_category'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="stock">Status stok</label>
            <select class="form-select" id="stock" name="stock">
                <option value="">Semua stok</option>
                <option value="low" <?= $stock === 'low' ? 'selected' : '' ?>>Stok menipis (≤ <?= $lowStock ?>)</option>
                <option value="out" <?= $stock === 'out' ? 'selected' : '' ?>>Stok habis</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-primary w-100">Terapkan</button>
            <a class="btn btn-outline-secondary" href="/admin/products" title="Reset">↺</a>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:70px">No</th>
                    <th>Gambar</th>
                    <th>Nama Produk</th>
                    <th>Kategori</th>
                    <th class="text-end">Harga</th>
                    <th style="width:130px">Stok</th>
                    <th>Status</th>
                    <th class="text-end" style="width:170px">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (! $products): ?>
                <tr><td colspan="8" class="text-center text-secondary py-4">Produk tidak ditemukan.</td></tr>
            <?php endif ?>
            <?php $no = 1 + (($pager->getCurrentPage('products') - 1) * 10); ?>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td>
                        <?php if (! empty($p['image'])): ?>
                            <img class="thumb" src="<?= esc(image_url($p['image'])) ?>" alt="<?= esc($p['name']) ?>">
                        <?php else: ?>
                            <span class="text-secondary small">—</span>
                        <?php endif ?>
                    </td>
                    <td>
                        <div class="fw-semibold"><?= esc($p['name']) ?></div>
                        <div class="text-secondary small"><?= esc($p['slug']) ?></div>
                    </td>
                    <td><?= esc($p['category'] ?? '-') ?></td>
                    <td class="text-end"><?= rupiah($p['price']) ?></td>
                    <td>
                        <?php if ((int) $p['stock'] === 0): ?>
                            <span class="badge bg-danger">Habis</span>
                        <?php elseif ((int) $p['stock'] <= $lowStock): ?>
                            <span class="badge bg-warning text-dark"><?= (int) $p['stock'] ?> · menipis</span>
                        <?php else: ?>
                            <span class="badge bg-success-subtle text-success-emphasis"><?= (int) $p['stock'] ?></span>
                        <?php endif ?>
                        <!-- Tugas 3 — update stok cepat -->
                        <form class="d-flex gap-1 mt-2" method="post" action="/admin/products/<?= (int) $p['id_product'] ?>/stock">
                            <?= csrf_field() ?>
                            <input class="form-control form-control-sm" type="number" min="0" name="stock" value="<?= (int) $p['stock'] ?>" style="width:80px" aria-label="Stok <?= esc($p['name']) ?>">
                            <button class="btn btn-sm btn-outline-primary" title="Simpan stok">✓</button>
                        </form>
                    </td>
                    <td>
                        <span class="badge <?= $p['status'] === 'tersedia' ? 'bg-success' : 'bg-secondary' ?>"><?= esc($p['status']) ?></span>
                    </td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-primary" href="/admin/products/edit/<?= (int) $p['id_product'] ?>">Edit</a>
                        <form class="d-inline" method="post" action="/admin/products/delete/<?= (int) $p['id_product'] ?>" onsubmit="return confirm('Hapus produk &quot;<?= esc($p['name'], 'js') ?>&quot; beserta gambarnya?')">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-secondary">Menampilkan halaman <?= $pager->getCurrentPage('products') ?> dari <?= max(1, $pager->getPageCount('products')) ?></small>
        <?= $pager->only(['q', 'category', 'stock'])->links('products', 'bootstrap_full') ?>
    </div>
</div>
