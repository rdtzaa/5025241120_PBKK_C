<?php helper('shop'); $role = session('role'); ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title) ?> · ShopEase Admin</title>
    <link rel="stylesheet" href="<?= base_url('vendor/bootstrap/5.3.3/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('admin.css') ?>">
</head>
<body class="bg-body-tertiary">

<nav class="navbar navbar-expand-lg bg-dark navbar-dark">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="/admin/products">Shop<span class="text-warning">Ease</span> <small class="fw-normal text-secondary-emphasis">Admin</small></a>
        <div class="d-flex align-items-center gap-3">
            <span class="text-white-50 small"><?= esc(ucfirst((string) $role)) ?></span>
            <a class="btn btn-sm btn-outline-light" href="/">Lihat Toko</a>
            <form action="/logout" method="post" class="m-0"><?= csrf_field() ?><button class="btn btn-sm btn-light">Keluar</button></form>
        </div>
    </div>
</nav>

<div class="container-fluid">
    <div class="row">
        <aside class="col-lg-2 d-none d-lg-block bg-white border-end min-vh-100 p-3 admin-sidebar">
            <a href="/admin/products" class="<?= str_starts_with($view, 'products') ? 'active' : '' ?>">Produk</a>
            <a href="/admin/categories" class="<?= str_starts_with($view, 'categories') ? 'active' : '' ?>">Kategori</a>
            <?php if ($role === 'admin'): ?>
                <a href="/admin/dashboard">Dashboard &amp; Laporan</a>
                <a href="/admin/customers">Pelanggan</a>
            <?php endif ?>
            <hr>
            <a href="/admin/orders">Pesanan Masuk</a>
        </aside>

        <main class="col-lg-10 py-4 px-4">
            <?php foreach (['error' => 'danger', 'message' => 'success'] as $key => $type): ?>
                <?php if ($msg = session()->getFlashdata($key)): ?>
                    <div class="alert alert-<?= $type ?> alert-dismissible fade show" role="alert">
                        <?= esc($msg) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                <?php endif ?>
            <?php endforeach ?>

            <?= view('admin/' . $view, $data) ?>
        </main>
    </div>
</div>

<script src="<?= base_url('vendor/bootstrap/5.3.3/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
