<?php $errors = session()->getFlashdata('errors') ?? []; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-1">Edit Produk</h1>
        <p class="text-secondary mb-0"><?= esc($product['name']) ?> · <code><?= esc($product['slug']) ?></code></p>
    </div>
    <a class="btn btn-outline-secondary" href="/admin/products">← Kembali</a>
</div>

<?php if (! empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?><li><?= esc($err) ?></li><?php endforeach ?>
        </ul>
    </div>
<?php endif ?>

<form class="card card-body shadow-sm mb-4" method="post" action="/admin/products/update/<?= (int) $product['id_product'] ?>" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>

    <div class="row g-3">
        <div class="col-md-8">
            <label class="form-label" for="name">Nama Produk <span class="text-danger">*</span></label>
            <input class="form-control" id="name" name="name" required minlength="3" maxlength="150"
                   value="<?= esc(old('name', $product['name'])) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="id_category">Kategori <span class="text-danger">*</span></label>
            <select class="form-select" id="id_category" name="id_category" required>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id_category'] ?>" <?= (int) old('id_category', $product['id_category']) === (int) $c['id_category'] ? 'selected' : '' ?>>
                        <?= esc($c['name']) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </div>

        <div class="col-12">
            <label class="form-label" for="description">Deskripsi</label>
            <textarea class="form-control" id="description" name="description" rows="4" maxlength="10000"><?= esc(old('description', $product['description'])) ?></textarea>
        </div>

        <div class="col-md-4">
            <label class="form-label" for="price">Harga (Rp) <span class="text-danger">*</span></label>
            <input class="form-control" id="price" name="price" type="number" min="0" step="0.01" required
                   value="<?= esc(old('price', $product['price'])) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="stock">Stok <span class="text-danger">*</span></label>
            <input class="form-control" id="stock" name="stock" type="number" min="0" required
                   value="<?= esc(old('stock', $product['stock'])) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="tersedia" <?= old('status', $product['status']) === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                <option value="tidak tersedia" <?= old('status', $product['status']) === 'tidak tersedia' ? 'selected' : '' ?>>Tidak Tersedia</option>
            </select>
        </div>

        <div class="col-12">
            <label class="form-label" for="images">Tambah Gambar Baru</label>
            <input class="form-control" id="images" name="images[]" type="file" multiple accept="image/jpeg,image/png,image/webp">
            <div class="form-text">JPG, PNG, atau WebP · maksimal 2 MB per gambar.</div>
            <div class="preview-grid mt-3" id="preview"></div>
        </div>
    </div>

    <div class="mt-4 d-flex gap-2">
        <button class="btn btn-primary">Simpan Perubahan</button>
        <a class="btn btn-outline-secondary" href="/admin/products">Batal</a>
    </div>
</form>

<!-- Tugas 2 — Galeri gambar: gambar utama & hapus per gambar -->
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <strong>Galeri Gambar</strong>
        <span class="badge bg-secondary"><?= count($images) ?> gambar</span>
    </div>
    <div class="card-body">
        <?php if (! $images): ?>
            <p class="text-secondary mb-0">Belum ada gambar. Unggah melalui form di atas.</p>
        <?php endif ?>

        <div class="d-flex flex-wrap gap-3">
            <?php foreach ($images as $img): $primary = (int) $img['is_primary'] === 1; ?>
                <div class="gallery-item <?= $primary ? 'is-primary' : '' ?>">
                    <img src="<?= esc(image_url($img['image'])) ?>" alt="<?= esc($product['name']) ?>">
                    <?php if ($primary): ?>
                        <span class="badge bg-success">Utama</span>
                    <?php endif ?>

                    <div class="d-flex gap-1 mt-2">
                        <?php if (! $primary): ?>
                            <form method="post" action="/admin/products/images/<?= (int) $img['id_image'] ?>/primary">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-outline-success" title="Jadikan gambar utama">Jadikan utama</button>
                            </form>
                        <?php endif ?>
                        <form method="post" action="/admin/products/images/<?= (int) $img['id_image'] ?>/delete" onsubmit="return confirm('Hapus gambar ini?')">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                        </form>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
    </div>
</div>

<script>
document.getElementById('images').addEventListener('change', function (event) {
    const preview = document.getElementById('preview');
    preview.innerHTML = '';

    Array.from(event.target.files).forEach(function (file) {
        if (!file.type.startsWith('image/')) return;

        const img = document.createElement('img');
        img.alt = file.name;
        img.src = URL.createObjectURL(file);
        img.onload = function () { URL.revokeObjectURL(img.src); };
        preview.appendChild(img);
    });
});
</script>
