<h1>Kelola <?= esc($title) ?>
</h1><?php foreach (array_merge([[]],$rows) as $r): $id=$r['id']??0; ?>
<details <?= !$id?'open':'' ?>><summary><?= $id?esc($r['name'].(isset($r['status'])?' · '.$r['status'].' · stok '.$r['stock']:'')):'Tambah '.esc($title) ?></summary>
<form class="stack panel" enctype="multipart/form-data" method="post" action="/admin/<?= $kind ?>/<?= $id ?>/save"><?= csrf_field() ?>
<label>Nama<input name="name" required value="<?= esc($r['name']??'') ?>">
</label>
<label>Deskripsi<textarea name="description"><?= esc($r['description']??'') ?></textarea>
</label><?php if ($kind==='products'): ?>
<label>Kategori<select name="category_id"><?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= ($r['category_id']??0)==$c['id']?'selected':'' ?>><?= esc($c['name']) ?></option><?php endforeach ?></select>
</label>
<div class="row">
<label>Harga (Rp)<input type="number" min="0.01" step="0.01" name="price" value="<?= esc($r['price']??'') ?>" required>
</label>
<label>Stok<input type="number" min="0" name="stock" value="<?= esc($r['stock']??0) ?>" required>
</label>
</div>
<label>Status<select name="status"><option value="active">Aktif</option><option value="inactive" <?= ($r['status']??'')==='inactive'?'selected':'' ?>>Nonaktif</option></select>
</label><?php if (!empty($r['image'])): ?><img width="120" src="<?= esc(image_url($r['image'])) ?>" alt="<?= esc($r['name']) ?>"><?php endif ?>
<label>Foto produk (maks. 2 MB)<input type="file" name="image" accept="image/jpeg,image/png,image/webp">
</label><?php endif ?><button>Simpan <?= esc($title) ?></button>
</form><?php if ($id): ?>
<form method="post" action="/admin/<?= $kind ?>/<?= $id ?>/delete"><?= csrf_field() ?><button class="light"><?= $kind==='products'?'Nonaktifkan produk':'Hapus kategori' ?></button>
</form><?php endif ?>
</details><?php endforeach ?>
