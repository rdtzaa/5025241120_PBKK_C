<?php $errors = session()->getFlashdata('errors') ?? []; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-1">Edit Kategori</h1>
        <p class="text-secondary mb-0"><?= esc($category['name']) ?> · <code><?= esc($category['slug']) ?></code></p>
    </div>
    <a class="btn btn-outline-secondary" href="/admin/categories">← Kembali</a>
</div>

<?php if (! empty($errors)): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $err): ?><li><?= esc($err) ?></li><?php endforeach ?>
        </ul>
    </div>
<?php endif ?>

<form class="card card-body shadow-sm" method="post" action="/admin/categories/update/<?= (int) $category['id_category'] ?>" novalidate>
    <?= csrf_field() ?>

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="name">Nama Kategori <span class="text-danger">*</span></label>
            <input class="form-control" id="name" name="name" required minlength="3" maxlength="100"
                   value="<?= esc(old('name', $category['name'])) ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="description">Deskripsi</label>
            <textarea class="form-control" id="description" name="description" rows="3" maxlength="10000"><?= esc(old('description', $category['description'])) ?></textarea>
        </div>
    </div>

    <div class="mt-4 d-flex gap-2">
        <button class="btn btn-primary">Simpan Perubahan</button>
        <a class="btn btn-outline-secondary" href="/admin/categories">Batal</a>
    </div>
</form>
