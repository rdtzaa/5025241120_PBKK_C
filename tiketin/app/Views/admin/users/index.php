<?= $this->extend('layouts/admin') ?>

<?php
$qs        = static fn (array $o = []) => http_build_query(array_filter(array_merge(['q' => $q, 'role' => $role ?: null], $o), static fn ($v) => $v !== null && $v !== ''));
$roleTone  = ['admin' => 'info', 'organizer' => 'warning', 'officer' => 'success', 'customer' => 'neutral'];
$roleIcon  = ['admin' => 'shield-lock', 'organizer' => 'briefcase', 'officer' => 'qr-code-scan', 'customer' => 'person'];
$errs      = session('errors') ?? [];
$modalUser = $editing ?: null;
$showModal = $openNew || $editing;
$f         = static fn (string $k, $d = '') => old($k, $modalUser[$k] ?? $d);
$selRole   = old('role', $modalUser['role_name'] ?? 'customer');
$selEvents = array_map('intval', (array) old('events', $modalUser['events'] ?? []));
?>

<?= $this->section('header') ?>
<header class="tk-page-header">
    <div class="d-flex flex-column" style="gap:2px">
        <h1>Pengguna</h1>
        <span class="sub">Kelola akun dan peran: Super Admin, Event Organizer, Ticket Officer, dan Pelanggan.</span>
    </div>
    <a href="<?= site_url('admin/users?new') ?>" class="btn btn-primary"><?= icon('person-plus') ?>Tambah pengguna</a>
</header>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="d-flex flex-wrap gap-3 justify-content-between align-items-end">
    <div class="tk-segment" role="tablist" aria-label="Peran">
        <a href="<?= site_url('admin/users?' . $qs(['role' => null])) ?>" role="tab" aria-selected="<?= $role === '' ? 'true' : 'false' ?>" class="<?= $role === '' ? 'active' : '' ?>">Semua <span class="count"><?= $counts[''] ?></span></a>
        <?php foreach ($roles as $r): ?>
            <a href="<?= site_url('admin/users?' . $qs(['role' => $r['role_name']])) ?>" role="tab" aria-selected="<?= $role === $r['role_name'] ? 'true' : 'false' ?>" class="<?= $role === $r['role_name'] ? 'active' : '' ?>"><?= esc($r['label']) ?> <span class="count"><?= $counts[$r['role_name']] ?></span></a>
        <?php endforeach ?>
    </div>
    <form method="get" class="d-flex gap-2">
        <?php if ($role): ?><input type="hidden" name="role" value="<?= esc($role) ?>"><?php endif ?>
        <div class="input-icon"><?= icon('search') ?><label for="u-q" class="visually-hidden">Cari pengguna</label>
            <input id="u-q" name="q" type="search" class="form-control" style="width:260px" placeholder="Nama, email, organisasi" value="<?= esc($q) ?>"></div>
    </form>
</div>

<div class="tk-table-wrap">
    <table class="tk-table" style="min-width:960px">
        <thead><tr><th>Pengguna</th><th>Peran</th><th>Organisasi / penugasan</th><th>Login terakhir</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
        <?php if (! $users): ?><tr><td colspan="6" class="text-center text-n1" style="padding:32px">Tidak ada pengguna yang cocok.</td></tr><?php endif ?>
        <?php foreach ($users as $u): $on = $u['status'] === 'active'; $self = (int) $u['id'] === user_id(); ?>
            <tr>
                <td><div class="d-flex gap-3 align-items-center"><span class="tk-avatar raised"><?= esc(initials($u['name'])) ?></span><div class="d-flex flex-column"><span class="fw-semibold"><?= esc($u['name']) ?><?= $self ? ' <span class="text-n1 fw-normal">(Anda)</span>' : '' ?></span><span class="text-n1 fs-12"><?= esc($u['email']) ?></span></div></div></td>
                <td><span class="tk-badge tone-<?= $roleTone[$u['role_name']] ?? 'neutral' ?>"><?= icon($roleIcon[$u['role_name']] ?? 'person') ?><?= esc($u['role_label']) ?></span></td>
                <td class="fs-13"><?php if ($u['role_name'] === 'officer'): ?><?= isset($assign[$u['id']]) ? esc(implode(', ', $assign[$u['id']])) : '<span class="text-n1">Belum ditugaskan</span>' ?><?php else: ?><?= esc($u['organization'] ?: '—') ?><?php endif ?></td>
                <td class="text-nowrap text-n1"><?= $u['last_login_at'] ? tgl($u['last_login_at'], 'dt') : 'Belum pernah' ?></td>
                <td>
                    <form action="<?= site_url('admin/users/' . $u['id'] . '/toggle') ?>" method="post" class="m-0" <?= $on ? 'data-confirm="Nonaktifkan akun ini?" data-confirm-body="' . esc($u['name'], 'attr') . ' tidak akan bisa login sampai diaktifkan kembali." data-confirm-ok="Nonaktifkan"' : '' ?>>
                        <?= csrf_field() ?>
                        <button type="submit" class="tk-switch<?= $on ? ' on' : '' ?>" role="switch" aria-checked="<?= $on ? 'true' : 'false' ?>" aria-label="Status akun <?= esc($u['name'], 'attr') ?>" <?= $self ? 'disabled' : '' ?>><span class="track"></span><span class="lbl"><?= $on ? 'Aktif' : 'Nonaktif' ?></span></button>
                    </form>
                </td>
                <td>
                    <div class="d-flex gap-1 justify-content-end">
                        <a href="<?= site_url('admin/users?' . $qs(['edit' => $u['id']])) ?>" class="btn btn-outline btn-icon" title="Edit" aria-label="Edit <?= esc($u['name'], 'attr') ?>"><?= icon('pencil') ?></a>
                        <a href="<?= site_url('admin/users?' . $qs(['edit' => $u['id'], 'reset' => 1])) ?>" class="btn btn-outline btn-icon" title="Reset password" aria-label="Reset password <?= esc($u['name'], 'attr') ?>"><?= icon('key') ?></a>
                    </div>
                </td>
            </tr>
        <?php endforeach ?>
        </tbody>
    </table>
</div>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 fs-13 text-n1">
    <span>Menampilkan <?= count($users) ?> dari <?= nf($pager->getTotal()) ?> pengguna</span>
    <?= $pager->links('default', 'tk') ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('modals') ?>
<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalTitle" aria-hidden="true" <?= $showModal ? 'data-autoshow' : '' ?>>
    <div class="modal-dialog modal-dialog-scrollable" style="max-width:560px">
        <form class="modal-content" action="<?= site_url($modalUser ? 'admin/users/' . $modalUser['id'] : 'admin/users') ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <?php if ($modalUser): ?><input type="hidden" name="_method" value="PUT"><?php endif ?>
            <div class="modal-header"><h2 class="modal-title" id="userModalTitle"><?= $modalUser ? 'Edit pengguna' : 'Tambah pengguna' ?></h2><a href="<?= site_url('admin/users?' . $qs()) ?>" class="btn-close" aria-label="Tutup"></a></div>
            <div class="modal-body d-flex flex-column gap-3">
                <div>
                    <label for="u-name" class="form-label">Nama lengkap <span class="req">*</span></label>
                    <input id="u-name" name="name" class="form-control<?= invalid('name') ?>" value="<?= esc($f('name')) ?>" required>
                    <?= field_error('name') ?>
                </div>
                <div class="row g-3">
                    <div class="col-sm-7">
                        <label for="u-email" class="form-label">Email <span class="req">*</span></label>
                        <input id="u-email" type="email" name="email" class="form-control<?= invalid('email') ?>" value="<?= esc($f('email')) ?>" required>
                        <?= field_error('email') ?>
                    </div>
                    <div class="col-sm-5">
                        <label for="u-phone" class="form-label">Nomor HP</label>
                        <input id="u-phone" name="phone" class="form-control<?= invalid('phone') ?>" value="<?= esc($f('phone')) ?>" inputmode="tel">
                        <?= field_error('phone') ?>
                    </div>
                </div>
                <fieldset>
                    <legend class="form-label">Peran <span class="req">*</span></legend>
                    <div class="row g-2">
                        <?php foreach ($roles as $r): ?>
                            <div class="col-6"><label class="tk-option compact"><input type="radio" name="role" value="<?= $r['role_name'] ?>" <?= $selRole === $r['role_name'] ? 'checked' : '' ?> data-role-radio><span class="dot"></span><span class="fs-14 fw-semibold"><?= esc($r['label']) ?></span></label></div>
                        <?php endforeach ?>
                    </div>
                    <?= field_error('role') ?>
                </fieldset>
                <div data-role-show="organizer" <?= $selRole === 'organizer' ? '' : 'hidden' ?>>
                    <label for="u-org" class="form-label">Nama organisasi</label>
                    <input id="u-org" name="organization" class="form-control<?= invalid('organization') ?>" value="<?= esc($f('organization')) ?>" placeholder="mis. Svara Live">
                    <?= field_error('organization') ?>
                </div>
                <fieldset data-role-show="officer" <?= $selRole === 'officer' ? '' : 'hidden' ?>>
                    <legend class="form-label">Tugaskan ke acara</legend>
                    <div class="d-flex flex-column gap-2" style="max-height:200px;overflow:auto;padding:2px">
                        <?php foreach ($events as $ev): ?>
                            <label class="form-check d-flex gap-2 align-items-center m-0"><input type="checkbox" class="form-check-input m-0" name="events[]" value="<?= $ev['id'] ?>" <?= in_array((int) $ev['id'], $selEvents, true) ? 'checked' : '' ?>><span class="fs-13"><?= esc($ev['event_name']) ?> <span class="text-n1">· <?= tgl($ev['event_date']) ?></span></span></label>
                        <?php endforeach ?>
                    </div>
                    <div class="form-text">Petugas hanya bisa memvalidasi tiket untuk acara yang ditugaskan.</div>
                </fieldset>
                <div>
                    <label for="u-pass" class="form-label"><?= $modalUser ? 'Password baru' : 'Password' ?> <?= $modalUser ? '' : '<span class="req">*</span>' ?></label>
                    <div class="tk-pass">
                        <input id="u-pass" type="password" name="password" class="form-control<?= invalid('password') ?>" autocomplete="new-password" <?= $modalUser ? '' : 'required' ?> <?= service('request')->getGet('reset') ? 'data-autofocus' : '' ?>>
                        <button type="button" data-toggle-pass="u-pass" aria-label="Tampilkan password"><?= icon('eye') ?></button>
                    </div>
                    <?= field_error('password') ?>
                    <div class="form-text"><?= $modalUser ? 'Kosongkan jika tidak ingin mereset password. ' : '' ?>Minimal 8 karakter, kombinasi huruf dan angka.</div>
                </div>
            </div>
            <div class="modal-footer">
                <a href="<?= site_url('admin/users?' . $qs()) ?>" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary"><?= icon('check-lg') ?><?= $modalUser ? 'Simpan perubahan' : 'Tambah pengguna' ?></button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const m = document.getElementById('userModal');
    document.querySelectorAll('[data-role-radio]').forEach((r) => r.addEventListener('change', () => {
        document.querySelectorAll('[data-role-show]').forEach((el) => { el.hidden = el.dataset.roleShow !== r.value; });
    }));
    if (m.hasAttribute('data-autoshow')) {
        const modal = new bootstrap.Modal(m);
        m.addEventListener('shown.bs.modal', () => { (m.querySelector('[data-autofocus]') || m.querySelector('.is-invalid') || m.querySelector('#u-name')).focus(); });
        modal.show();
    }
    // Tombol "Tambah pengguna" tanpa reload
    document.querySelectorAll('a[href$="admin/users?new"]').forEach((a) => a.addEventListener('click', (e) => {
        if (m.querySelector('input[name="_method"]')) return;
        e.preventDefault(); new bootstrap.Modal(m).show();
    }));
})();
</script>
<?= $this->endSection() ?>
