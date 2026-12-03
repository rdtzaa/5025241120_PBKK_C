<article class="auth">
<div class="auth-tabs"><a href="/login" class="<?= $title==='Masuk'?'current':'' ?>">Masuk</a><a href="/register" class="<?= $title==='Daftar'?'current':'' ?>">Daftar</a>
</div>
<h1><?= $title==='Masuk'?'Selamat Datang Kembali':'Buat Akun Baru' ?>
</h1>
<form class="stack" method="post"><?= csrf_field() ?><?php if ($title==='Daftar'): ?>
<label>Nama lengkap<input name="name" required maxlength="100" autocomplete="name">
</label><?php endif ?>
<label>Email<input type="email" name="email" required autocomplete="email">
</label>
<label>Kata sandi<input type="password" name="password" required autocomplete="<?= $title==='Daftar'?'new-password':'current-password' ?>" <?= $title==='Daftar'?'minlength="8"':'' ?>>
</label><button><?= esc($title) ?></button>
</form>
<p><a href="<?= $title==='Daftar'?'/login':'/register' ?>"><?= $title==='Daftar'?'Sudah punya akun? Masuk':'Belum punya akun? Daftar' ?></a>
</p>
</article>
