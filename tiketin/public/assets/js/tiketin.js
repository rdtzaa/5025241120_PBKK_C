/* TIKETIN — interaksi kecil sisi klien (progressive enhancement; semua aksi tetap divalidasi di server). */
(function () {
    'use strict';

    const $ = (sel, root = document) => root.querySelector(sel);
    const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
    const rupiah = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');

    // Tampilkan / sembunyikan password
    $$('[data-toggle-pass]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.togglePass);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
            btn.innerHTML = '<i class="bi bi-' + (show ? 'eye-slash' : 'eye') + '" aria-hidden="true"></i>';
        });
    });

    // Auto-submit filter
    $$('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form && el.form.submit()));

    // Salin ke clipboard
    $$('[data-copy]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(btn.dataset.copy);
                const old = btn.textContent;
                btn.textContent = 'Tersalin';
                setTimeout(() => { btn.textContent = old; }, 2000);
            } catch (e) { /* abaikan */ }
        });
    });

    // Hitung mundur batas pembayaran
    $$('[data-countdown]').forEach((el) => {
        const end = new Date(el.dataset.countdown).getTime();
        const tick = () => {
            const left = Math.max(0, Math.floor((end - Date.now()) / 1000));
            const m = Math.floor(left / 60), s = left % 60;
            el.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            if (left === 0) {
                clearInterval(timer);
                if (el.dataset.reload !== undefined) setTimeout(() => window.location.reload(), 1500);
            }
        };
        const timer = setInterval(tick, 1000);
        tick();
    });

    // Dialog konfirmasi untuk aksi penting (arsipkan, refund, batalkan)
    let confirmModal = null;
    const ensureModal = () => {
        if (confirmModal) return confirmModal;
        const wrap = document.createElement('div');
        wrap.innerHTML = '<div class="modal fade" id="tkConfirm" tabindex="-1" aria-modal="true" role="dialog" aria-labelledby="tkConfirmTitle">' +
            '<div class="modal-dialog" style="max-width:440px;margin-top:120px"><div class="modal-content"><div class="modal-body d-flex flex-column gap-3" style="padding:24px">' +
            '<h2 class="fs-18 fw-bold m-0" id="tkConfirmTitle"></h2><p class="fs-14 text-n1 m-0 lh-16" id="tkConfirmBody"></p>' +
            '<div class="d-flex justify-content-end gap-2"><button type="button" class="btn btn-outline" data-bs-dismiss="modal">Batal</button>' +
            '<button type="button" class="btn btn-red" id="tkConfirmOk">Lanjutkan</button></div></div></div></div></div>';
        document.body.appendChild(wrap.firstChild);
        confirmModal = new bootstrap.Modal('#tkConfirm');
        return confirmModal;
    };
    $$('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (ev) => {
            if (form.dataset.confirmed === '1') return;
            ev.preventDefault();
            const m = ensureModal();
            $('#tkConfirmTitle').textContent = form.dataset.confirm;
            $('#tkConfirmBody').textContent = form.dataset.confirmBody || '';
            const ok = $('#tkConfirmOk');
            ok.textContent = form.dataset.confirmOk || 'Lanjutkan';
            ok.className = 'btn ' + (form.dataset.confirmTone === 'primary' ? 'btn-primary' : 'btn-red');
            ok.onclick = () => { form.dataset.confirmed = '1'; m.hide(); form.requestSubmit ? form.requestSubmit() : form.submit(); };
            m.show();
        });
    });

    // Pemilihan tiket di detail acara
    const buy = $('[data-buy-form]');
    if (buy) {
        const fee = Number(buy.dataset.fee || 0);
        const maxTotal = Number(buy.dataset.maxTotal || 10);
        const rows = $$('[data-ticket-row]', buy);
        const update = () => {
            let count = 0, subtotal = 0;
            rows.forEach((r) => {
                const q = Number($('input', r).value || 0);
                count += q;
                subtotal += q * Number(r.dataset.price);
            });
            rows.forEach((r) => {
                const input = $('input', r);
                const q = Number(input.value || 0);
                const cap = Math.min(Number(r.dataset.available), Number(r.dataset.max), maxTotal - (count - q));
                $('[data-dec]', r).disabled = q <= 0;
                $('[data-inc]', r).disabled = r.dataset.disabled === '1' || q >= cap;
            });
            const f = count > 0 && subtotal > 0 ? fee : 0;
            $('[data-count]', buy).textContent = count;
            $('[data-subtotal]', buy).textContent = rupiah(subtotal);
            $('[data-fee]', buy).textContent = rupiah(f);
            $('[data-total]', buy).textContent = rupiah(subtotal + f);
            const sub = $('[data-submit]', buy), empty = $('[data-empty]', buy);
            if (sub) sub.hidden = count === 0;
            if (empty) empty.hidden = count > 0;
        };
        rows.forEach((r) => {
            const input = $('input', r);
            $('[data-inc]', r).addEventListener('click', () => { input.value = Number(input.value) + 1; update(); });
            $('[data-dec]', r).addEventListener('click', () => { input.value = Math.max(0, Number(input.value) - 1); update(); });
        });
        update();
    }

    // Data peserta: "Sama dengan data pemesan"
    $$('[data-same-as-buyer]').forEach((cb) => {
        const fs = cb.closest('fieldset');
        const sync = () => {
            const name = $('[data-att-name]', fs), mail = $('[data-att-email]', fs);
            if (cb.checked) {
                name.value = $('#b-name').value;
                mail.value = $('#b-email').value;
            }
            name.readOnly = mail.readOnly = cb.checked;
        };
        cb.addEventListener('change', sync);
        ['#b-name', '#b-email'].forEach((s) => $(s) && $(s).addEventListener('input', () => cb.checked && sync()));
        sync();
    });

    // Metode pembayaran: tampilkan pilihan bank / e-wallet sesuai metode
    $$('input[name="method"]').forEach((r) => r.addEventListener('change', () => {
        $$('[data-method-extra]').forEach((el) => { el.hidden = el.dataset.methodExtra !== r.value; });
        const label = $('[data-method-label]');
        if (label) label.textContent = r.dataset.short;
    }));

    // Pilih banyak baris tabel (bulk action)
    const bulk = $('[data-bulk]');
    if (bulk) {
        const boxes = $$('[data-bulk-item]');
        const bar = $('[data-bulk-bar]');
        const refresh = () => {
            const sel = boxes.filter((b) => b.checked);
            bar.hidden = sel.length === 0;
            $('[data-bulk-count]').textContent = sel.length;
            boxes.forEach((b) => b.closest('tr').classList.toggle('sel', b.checked));
        };
        boxes.forEach((b) => b.addEventListener('change', refresh));
        $('[data-bulk-clear]') && $('[data-bulk-clear]').addEventListener('click', () => { boxes.forEach((b) => { b.checked = false; }); refresh(); });
        refresh();
    }

    // Pratinjau poster sebelum diunggah
    $$('[data-preview-target]').forEach((input) => input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        const target = document.getElementById(input.dataset.previewTarget);
        if (!file || !target) return;
        const url = URL.createObjectURL(file);
        target.innerHTML = '<img src="' + url + '" alt="Pratinjau poster">';
        const name = $('[data-file-name]');
        if (name) name.textContent = file.name;
    }));

    // Slug otomatis dari nama acara
    const nameInput = $('[data-slug-source]');
    if (nameInput) {
        const out = $('[data-slug-out]');
        const slugify = (s) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'acara';
        nameInput.addEventListener('input', () => { out.textContent = slugify(nameInput.value); });
    }

    // Validasi jam selesai > jam mulai (umpan balik cepat)
    const start = $('#f-start'), end = $('#f-end');
    if (start && end) {
        const err = $('#f-end-live');
        const check = () => {
            const bad = start.value && end.value && end.value <= start.value;
            end.classList.toggle('is-invalid', !!bad);
            end.setAttribute('aria-invalid', bad ? 'true' : 'false');
            if (err) err.hidden = !bad;
        };
        start.addEventListener('change', check);
        end.addEventListener('change', check);
    }
})();
