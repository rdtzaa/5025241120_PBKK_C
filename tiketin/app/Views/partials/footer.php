<footer class="tk-footer">
    <div class="tk-footer-inner">
        <div class="d-flex flex-wrap justify-content-between" style="gap:32px">
            <div class="d-flex flex-column gap-2" style="max-width:360px">
                <div class="fs-20 fw-800" style="letter-spacing:.5px">TIKETIN</div>
                <div class="fs-13 muted lh-16">Platform pemesanan dan pengelolaan tiket digital yang mudah, aman, dan transparan.</div>
            </div>
            <div class="d-flex flex-wrap" style="gap:48px">
                <div class="d-flex flex-column" style="gap:10px">
                    <div class="col-title">PELANGGAN</div>
                    <a href="<?= site_url('events') ?>">Jelajahi Acara</a>
                    <a href="<?= site_url('customer/tickets') ?>">Tiket Saya</a>
                    <a href="mailto:<?= esc(setting_value('support_email'), 'attr') ?>">Bantuan</a>
                </div>
                <div class="d-flex flex-column" style="gap:10px">
                    <div class="col-title">PENYELENGGARA</div>
                    <a href="<?= site_url('admin/events/new') ?>">Buat Acara</a>
                    <a href="<?= site_url('officer') ?>">Portal Petugas</a>
                    <a href="mailto:<?= esc(setting_value('support_email'), 'attr') ?>">Kontak Kami</a>
                </div>
            </div>
        </div>
        <div class="fs-12 muted" style="border-top:1px solid #373737;padding-top:16px">© <?= date('Y') ?> TIKETIN. Seluruh hak dilindungi.</div>
    </div>
</footer>
