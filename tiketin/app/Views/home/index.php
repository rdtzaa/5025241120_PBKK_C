<?= $this->extend('layouts/customer') ?>

<?= $this->section('hero') ?>
<header class="tk-hero">
    <div class="tk-container d-flex flex-column" style="padding-top:56px;padding-bottom:64px;gap:24px">
        <div class="eyebrow" style="color:#CECECE">Seminar · Konser · Festival · Komunitas</div>
        <h1>Pesan tiket acara favoritmu, terima e-ticket dalam hitungan menit</h1>
        <form class="tk-search" action="<?= site_url('events') ?>" method="get" role="search">
            <div style="flex:2 1 260px">
                <label for="q" class="form-label">Cari acara</label>
                <input id="q" name="q" type="search" class="form-control" placeholder="Nama acara, artis, atau penyelenggara">
            </div>
            <div style="flex:1 1 160px">
                <label for="city" class="form-label">Kota</label>
                <select id="city" name="city" class="form-select">
                    <option value="">Semua kota</option>
                    <?php foreach ($cities as $c): ?><option><?= esc($c) ?></option><?php endforeach ?>
                </select>
            </div>
            <div style="flex:1 1 160px">
                <label for="date" class="form-label">Tanggal</label>
                <input id="date" name="date" type="date" class="form-control" min="<?= date('Y-m-d') ?>">
            </div>
            <button type="submit" class="btn btn-magenta" style="min-height:44px;min-width:150px"><?= icon('search') ?>Cari</button>
        </form>
    </div>
</header>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex flex-column" style="padding:48px 0 64px;gap:56px">
    <?= $this->include('partials/flash') ?>

    <section aria-labelledby="cat-h" class="d-flex flex-column" style="gap:20px">
        <h2 id="cat-h" class="tk-h2">Kategori</h2>
        <div class="tk-cat-grid">
            <?php foreach ($categories as $c): $on = $activeCat && $activeCat['id'] === $c['id']; ?>
                <a href="<?= $on ? site_url('/') . '#events' : site_url('?category=' . $c['slug']) . '#events' ?>" class="tk-cat<?= $on ? ' active' : '' ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>">
                    <span class="chip" style="background:<?= esc($c['color'], 'attr') ?>"><?= icon($c['icon']) ?></span>
                    <span class="d-flex flex-column" style="gap:2px"><span class="fs-14 fw-bold"><?= esc($c['category_name']) ?></span><span class="fs-12 fw-medium" style="opacity:.85"><?= (int) $c['event_count'] ?> acara</span></span>
                </a>
            <?php endforeach ?>
        </div>
    </section>

    <?php if ($popular): ?>
    <section aria-labelledby="pop-h" class="d-flex flex-column" style="gap:20px">
        <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2">
            <h2 id="pop-h" class="tk-h2">Acara populer</h2>
            <a href="<?= site_url('events') ?>" class="fs-16 fw-semibold">Lihat semua</a>
        </div>
        <div class="tk-event-grid">
            <?php foreach ($popular as $e): ?><?= view('partials/event_card', ['e' => $e]) ?><?php endforeach ?>
        </div>
    </section>
    <?php endif ?>

    <section id="events" aria-labelledby="new-h" class="d-flex flex-column" style="gap:20px">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h2 id="new-h" class="tk-h2">Acara terbaru<?= $activeCat ? ' · ' . esc($activeCat['category_name']) : '' ?></h2>
            <a href="<?= site_url('events' . ($activeCat ? '?category=' . $activeCat['slug'] : '')) ?>" class="fs-16 fw-semibold">Jelajahi semua acara</a>
        </div>
        <?php if ($latest): ?>
            <div class="tk-event-grid">
                <?php foreach ($latest as $e): ?><?= view('partials/event_card', ['e' => $e]) ?><?php endforeach ?>
            </div>
        <?php else: ?>
            <div class="tk-empty">
                <div class="fs-16 fw-semibold">Belum ada acara di kategori ini</div>
                <a href="<?= site_url('/') ?>#events" class="btn btn-primary">Tampilkan semua acara</a>
            </div>
        <?php endif ?>
    </section>
</div>
<?= $this->endSection() ?>
