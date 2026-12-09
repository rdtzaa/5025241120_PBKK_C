<?= $this->extend('layouts/customer') ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column" style="padding:16px 0 48px;gap:24px">
    <div class="d-flex flex-column gap-1">
        <h1 class="fs-26 fw-800 m-0">Jelajahi acara</h1>
        <p class="fs-14 text-n1 m-0">Cari berdasarkan nama, kategori, kota, atau tanggal.</p>
    </div>
    <?= $this->include('partials/flash') ?>

    <form class="tk-search" style="max-width:none;border:1px solid var(--tk-hairline)" method="get" role="search">
        <div style="flex:2 1 240px"><label for="q" class="form-label">Cari acara</label>
            <input id="q" name="q" type="search" class="form-control" value="<?= esc($filters['q']) ?>" placeholder="Nama acara, venue, atau penyelenggara"></div>
        <div style="flex:1 1 170px"><label for="category" class="form-label">Kategori</label>
            <select id="category" name="category" class="form-select">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $c): ?><option value="<?= esc($c['slug']) ?>" <?= $filters['category'] === $c['slug'] ? 'selected' : '' ?>><?= esc($c['category_name']) ?></option><?php endforeach ?>
            </select></div>
        <div style="flex:1 1 150px"><label for="city" class="form-label">Kota</label>
            <select id="city" name="city" class="form-select">
                <option value="">Semua kota</option>
                <?php foreach ($cities as $c): ?><option <?= $filters['city'] === $c ? 'selected' : '' ?>><?= esc($c) ?></option><?php endforeach ?>
            </select></div>
        <div style="flex:1 1 150px"><label for="date" class="form-label">Tanggal</label>
            <input id="date" name="date" type="date" class="form-control" value="<?= esc($filters['date']) ?>"></div>
        <div style="flex:1 1 150px"><label for="sort" class="form-label">Urutkan</label>
            <select id="sort" name="sort" class="form-select">
                <option value="date" <?= $filters['sort'] === 'date' ? 'selected' : '' ?>>Tanggal terdekat</option>
                <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Terbaru</option>
                <option value="price" <?= $filters['sort'] === 'price' ? 'selected' : '' ?>>Harga terendah</option>
            </select></div>
        <button type="submit" class="btn btn-primary" style="min-height:44px"><?= icon('search') ?>Terapkan</button>
    </form>

    <?php if ($events): ?>
        <div class="fs-13 text-n1"><?= nf($pager->getTotal()) ?> acara ditemukan</div>
        <div class="tk-event-grid">
            <?php foreach ($events as $e): ?><?= view('partials/event_card', ['e' => $e]) ?><?php endforeach ?>
        </div>
        <?= $pager->links('default', 'tk') ?>
    <?php else: ?>
        <div class="tk-empty">
            <?= icon('calendar-x') ?>
            <div class="fs-16 fw-semibold">Tidak ada acara yang cocok</div>
            <div class="fs-13 text-n1">Coba ubah kata kunci atau hapus beberapa filter.</div>
            <a href="<?= site_url('events') ?>" class="btn btn-primary">Tampilkan semua acara</a>
        </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
