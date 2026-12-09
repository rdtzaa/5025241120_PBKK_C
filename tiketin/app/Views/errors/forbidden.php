<!doctype html>
<html lang="id">
<head><?= view('partials/head', ['title' => 'Akses ditolak']) ?></head>
<body>
<main class="tk-container" style="min-height:100vh;display:flex;align-items:center;justify-content:center">
    <div class="tk-card tk-card-body text-center d-flex flex-column align-items-center gap-3" style="max-width:460px">
        <span class="tk-icon-chip" style="background:var(--danger-bg);color:var(--danger-fg)"><?= icon('shield-lock') ?></span>
        <h1 class="fs-22 fw-800 m-0">Akses ditolak</h1>
        <p class="fs-14 text-n1 m-0">Peranmu tidak memiliki izin untuk membuka halaman ini.</p>
        <a href="<?= role_home() ?>" class="btn btn-primary">Kembali ke beranda</a>
    </div>
</main>
</body>
</html>
