<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 mb-1">Kelola Kategori</h1>
        <p class="text-secondary mb-0"><?= (int) $stats['categories'] ?> kategori · <?= (int) $stats['products'] ?> produk</p>
    </div>
    <a class="btn btn-primary" href="/admin/categories/create">+ Tambah Kategori</a>
</div>

<form class="card card-body shadow-sm mb-4" method="get" action="/admin/categories">
    <div class="row g-2 align-items-end">
        <div class="col-md-8">
            <label class="form-label" for="q">Cari kategori</label>
            <input class="form-control" id="q" name="q" value="<?= esc($q) ?>" placeholder="Contoh: fashion">
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button class="btn btn-primary w-100">Cari</button>
            <a class="btn btn-outline-secondary" href="/admin/categories" title="Reset">↺</a>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:70px">No</th>
                    <th>Nama Kategori</th>
                    <th>Slug</th>
                    <th>Deskripsi</th>
                    <th class="text-center">Jumlah Produk</th>
                    <th class="text-end" style="width:170px">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (! $categories): ?>
                <tr><td colspan="6" class="text-center text-secondary py-4">Kategori tidak ditemukan.</td></tr>
            <?php endif ?>
            <?php $no = 1 + (($pager->getCurrentPage('categories') - 1) * 10); ?>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td class="fw-semibold"><?= esc($c['name']) ?></td>
                    <td><code><?= esc($c['slug']) ?></code></td>
                    <td class="text-secondary"><?= esc(mb_strimwidth((string) ($c['description'] ?? ''), 0, 70, '…')) ?: '—' ?></td>
                    <td class="text-center">
                        <span class="badge bg-primary-subtle text-primary-emphasis"><?= (int) $c['total_products'] ?></span>
                    </td>
                    <td class="text-end">
                        <a class="btn btn-sm btn-outline-primary" href="/admin/categories/edit/<?= (int) $c['id_category'] ?>">Edit</a>
                        <form class="d-inline" method="post" action="/admin/categories/delete/<?= (int) $c['id_category'] ?>" onsubmit="return confirm('Hapus kategori &quot;<?= esc($c['name'], 'js') ?>&quot;?')">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-outline-danger" <?= (int) $c['total_products'] > 0 ? 'title="Kategori masih memiliki produk"' : '' ?>>Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-secondary">Menampilkan halaman <?= $pager->getCurrentPage('categories') ?> dari <?= max(1, $pager->getPageCount('categories')) ?></small>
        <?= $pager->only(['q'])->links('categories', 'bootstrap_full') ?>
    </div>
</div>
