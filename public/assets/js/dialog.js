// Dialog konfirmasi bertema aplikasi, pengganti window.confirm bawaan browser.
//
// Pakai di HTML (tanpa JavaScript):
//   <form method="POST" action="..." data-confirm=__t("Hapus data ini?")>                      -> tampil saat form dikirim
//   <button type="submit" form="x" data-confirm=__t("Terapkan usulan?")>                        -> tampil saat tombol diklik
//   <a href="..." data-confirm=__t("Keluar dari halaman ini?")>                                 -> tampil saat tautan diklik
//   Opsi: data-confirm-title, data-confirm-ok (tulisan tombol), data-confirm-variant (danger | warning | primary | success), data-confirm-icon (kelas bootstrap-icons).
//
// Pakai di JavaScript:
//   akpConfirm(__t('Kosongkan atasan?'), { variant: 'danger' }).then(function (ok) { if (ok) { ... } });
(function () {
    const VARIANTS = {
        danger: { icon: 'bi-trash3', title: __t('Hapus atau batalkan?') },
        warning: { icon: 'bi-exclamation-triangle', title: __t('Perlu konfirmasi') },
        primary: { icon: 'bi-question-circle', title: __t('Konfirmasi tindakan') },
        success: { icon: 'bi-check2-circle', title: __t('Setujui tindakan ini?') },
    };

    // Tebakan variasi dari isi pesan, supaya semua tombol lama tampil sesuai maknanya tanpa konfigurasi.
    function guessVariant(text) {
        if (/\b(hapus|batalkan|kosongkan|keluarkan|blacklist|tolak|buang)\b/i.test(text)) return 'danger';
        if (/\b(setujui|selesaikan|terapkan|simpan|kirim)\b/i.test(text)) return 'success';
        if (/\b(kembalikan|reset|ubah|ganti)\b/i.test(text)) return 'warning';
        return 'primary';
    }

    function guessOk(text, variant) {
        const word = (text.match(/^\s*([A-Za-zÀ-ÿ]+)/) || [])[1];
        if (word && word.length < 14) return 'Ya, ' + word.toLowerCase();
        return variant === 'danger' ? __t('Ya, lanjutkan') : 'Ya';
    }

    let modalEl = null, modal = null, pending = null;

    function build() {
        if (modalEl) return;
        modalEl = document.createElement('div');
        modalEl.className = 'modal fade akp-dialog';
        modalEl.tabIndex = -1;
        modalEl.setAttribute('aria-hidden', 'true');
        modalEl.innerHTML =
            '<div class="modal-dialog modal-dialog-centered"><div class="modal-content">' +
            '<div class="modal-body text-center">' +
            '<div class="akp-dialog-icon"><i class="bi"></i></div>' +
            '<h5 class="akp-dialog-title"></h5>' +
            '<p class="akp-dialog-text"></p>' +
            '</div>' +
            '<div class="akp-dialog-actions">' +
            '<button type="button" class="btn btn-light akp-dialog-cancel">Batal</button>' +
            '<button type="button" class="btn akp-dialog-ok">Ya</button>' +
            '</div></div></div>';
        document.body.appendChild(modalEl);
        modal = new bootstrap.Modal(modalEl, { backdrop: 'static', keyboard: true });

        const settle = function (value) {
            const resolve = pending;
            pending = null;
            if (resolve) resolve(value);
        };
        modalEl.querySelector('.akp-dialog-ok').addEventListener('click', function () { settle(true); modal.hide(); });
        modalEl.querySelector('.akp-dialog-cancel').addEventListener('click', function () { settle(false); modal.hide(); });
        modalEl.addEventListener('hidden.bs.modal', function () { settle(false); });                // Esc / ditutup dengan cara lain = batal
        modalEl.addEventListener('shown.bs.modal', function () {
            modalEl.querySelector(modalEl.dataset.variant === 'danger' ? '.akp-dialog-cancel' : '.akp-dialog-ok').focus();
        });
    }

    window.akpConfirm = function (message, options) {
        options = options || {};
        if (typeof bootstrap === 'undefined') return Promise.resolve(window.confirm(message));        // cadangan bila Bootstrap gagal dimuat

        build();
        if (pending) { pending(false); pending = null; }

        const variant = VARIANTS[options.variant] ? options.variant : guessVariant(message);
        const def = VARIANTS[variant];
        modalEl.dataset.variant = variant;
        modalEl.className = 'modal fade akp-dialog akp-dialog-' + variant;
        modalEl.querySelector('.akp-dialog-icon i').className = 'bi ' + (options.icon || def.icon);
        modalEl.querySelector('.akp-dialog-title').textContent = options.title || def.title;
        modalEl.querySelector('.akp-dialog-text').textContent = message;
        const ok = modalEl.querySelector('.akp-dialog-ok');
        ok.textContent = options.ok || guessOk(message, variant);
        ok.className = 'btn akp-dialog-ok ' + (variant === 'danger' ? 'btn-danger' : variant === 'success' ? 'btn-success' : variant === 'warning' ? 'btn-warning' : 'btn-primary');
        modalEl.querySelector('.akp-dialog-cancel').textContent = options.cancel || __t('Batal');

        return new Promise(function (resolve) { pending = resolve; modal.show(); });
    };

    const optionsOf = function (el) {
        return { title: el.dataset.confirmTitle, ok: el.dataset.confirmOk, variant: el.dataset.confirmVariant, icon: el.dataset.confirmIcon };
    };

    // Form dengan data-confirm: tahan pengiriman, tanya dulu, kirim ulang lewat requestSubmit supaya validasi dan layar memuat tetap jalan.
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (!form.hasAttribute || !form.hasAttribute('data-confirm') || form.__akpConfirmed) return;

        e.preventDefault();
        e.stopImmediatePropagation();
        const submitter = e.submitter;
        window.akpConfirm(form.getAttribute('data-confirm'), optionsOf(form)).then(function (ok) {
            if (!ok) return;
            form.__akpConfirmed = true;
            try { submitter ? form.requestSubmit(submitter) : form.requestSubmit(); } finally { form.__akpConfirmed = false; }
        });
    }, true);

    // Tombol / tautan dengan data-confirm (di luar form ber-data-confirm).
    document.addEventListener('click', function (e) {
        const el = e.target.closest('[data-confirm]');
        if (!el || el.tagName === 'FORM' || el.__akpConfirmed || e.button !== 0) return;

        e.preventDefault();
        e.stopImmediatePropagation();
        window.akpConfirm(el.getAttribute('data-confirm'), optionsOf(el)).then(function (ok) {
            if (!ok) return;
            el.__akpConfirmed = true;
            try { el.click(); } finally { el.__akpConfirmed = false; }
        });
    }, true);
})();
