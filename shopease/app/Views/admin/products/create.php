<?php $errors = session()->getFlashdata('errors') ?? []; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-1">Tambah Produk</h1>
        <p class="text-secondary mb-0">Isi data produk, lalu unggah satu atau beberapa gambar.</p>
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

<form class="card card-body shadow-sm" method="post" action="/admin/products/store" enctype="multipart/form-data" novalidate>
    <?= csrf_field() ?>

    <div class="row g-3">
        <div class="col-md-8">
            <label class="form-label" for="name">Nama Produk <span class="text-danger">*</span></label>
            <input class="form-control" id="name" name="name" required minlength="3" maxlength="150"
                   value="<?= esc(old('name')) ?>" placeholder="Contoh: Sepatu Sneakers">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="id_category">Kategori <span class="text-danger">*</span></label>
            <select class="form-select" id="id_category" name="id_category" required>
                <option value="">— Pilih kategori —</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id_category'] ?>" <?= (string) old('id_category') === (string) $c['id_category'] ? 'selected' : '' ?>>
                        <?= esc($c['name']) ?>
                    </option>
                <?php endforeach ?>
            </select>
            <?php if (! $categories): ?>
                <div class="form-text text-danger">Belum ada kategori. <a href="/admin/categories/create">Tambah kategori dulu</a>.</div>
            <?php endif ?>
        </div>

        <div class="col-12">
            <label class="form-label" for="description">Deskripsi</label>
            <textarea class="form-control" id="description" name="description" rows="4" maxlength="10000"><?= esc(old('description')) ?></textarea>
        </div>

        <div class="col-md-4">
            <label class="form-label" for="price">Harga (Rp) <span class="text-danger">*</span></label>
            <input class="form-control" id="price" name="price" type="number" min="0" step="0.01" required
                   value="<?= esc(old('price')) ?>" placeholder="299000">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="stock">Stok <span class="text-danger">*</span></label>
            <input class="form-control" id="stock" name="stock" type="number" min="0" required
                   value="<?= esc(old('stock', '0')) ?>">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="tersedia" <?= old('status') === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                <option value="tidak tersedia" <?= old('status') === 'tidak tersedia' ? 'selected' : '' ?>>Tidak Tersedia</option>
            </select>
        </div>

        <div class="col-12">
            <label class="form-label" for="images">Gambar Produk (bisa lebih dari satu)</label>
            <input class="form-control" id="images" name="images[]" type="file" multiple
                   accept="image/jpeg,image/png,image/webp">
            <div class="form-text">JPG, PNG, atau WebP · maksimal 2 MB per gambar. Gambar pertama otomatis menjadi gambar utama.</div>
            <!-- Tugas 2 — preview sebelum upload -->
            <div class="preview-grid mt-3" id="preview"></div>
        </div>
    </div>

    <div class="mt-4 d-flex gap-2">
        <button class="btn btn-primary">Simpan Produk</button>
        <a class="btn btn-outline-secondary" href="/admin/products">Batal</a>
    </div>
</form>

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
