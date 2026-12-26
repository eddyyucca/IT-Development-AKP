// Penanda menu aktif ditentukan server sesuai halaman yang dibuka (lihat MenuService), bukan oleh klik.

// Layar __t("Memuat data..."): muncul bila perpindahan halaman / pengiriman form lebih lama dari SHOW_AFTER ms,
// jadi halaman yang cepat tidak berkedip. Tautan unduhan diberi data-no-loading (atau href memuat /unduh, /export, /download, /cadangan, /template, /excel, /pdf, /csv) karena halaman tidak berganti.
(function () {
    const SHOW_AFTER = 150;
    const GIVE_UP_AFTER = 120000;           // jaga-jaga: layar tidak boleh menutup halaman selamanya
    let showTimer = null, giveUpTimer = null;

    const overlay = () => document.getElementById('pageLoading');

    function show() {
        document.documentElement.classList.add('is-navigating');      // bar tipis di atas langsung muncul; layar penuh menyusul bila lama
        clearTimeout(showTimer);
        showTimer = setTimeout(function () {
            const el = overlay();
            if (!el) return;
            el.classList.add('is-visible');
            el.setAttribute('aria-hidden', 'false');
            giveUpTimer = setTimeout(hide, GIVE_UP_AFTER);
        }, SHOW_AFTER);
    }

    function hide() {
        document.documentElement.classList.remove('is-navigating');
        clearTimeout(showTimer);
        clearTimeout(giveUpTimer);
        const el = overlay();
        if (!el) return;
        el.classList.remove('is-visible');
        el.setAttribute('aria-hidden', 'true');
    }

    document.addEventListener('click', function (e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const link = e.target.closest('a[href]');
        if (!link || link.hasAttribute('download') || link.hasAttribute('data-no-loading') || link.hasAttribute('data-bs-toggle')) return;
        if (link.target && link.target !== '_self') return;

        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return;

        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin || /\/(unduh|export|download|cadangan|template|excel|pdf|csv)(\/|$|\?)/.test(url.pathname) || /\.(xlsx|pdf|csv)$/i.test(url.pathname)) return;
        if (url.pathname === location.pathname && url.search === location.search && url.hash) return;      // loncat ke anchor di halaman yang sama

        show();
    });

    document.addEventListener('submit', function (e) {
        const form = e.target;
        // Listener lain (konfirmasi, AJAX) bisa membatalkan pengiriman; periksa setelah semuanya selesai.
        setTimeout(function () {
            if (e.defaultPrevented || form.target === '_blank' || form.hasAttribute('data-no-loading')) return;
            show();
        }, 0);
    });

    // Filter yang mengirim form lewat form.submit() (mis. onchange pada dropdown) tidak memicu event submit.
    const nativeSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function () {
        if (this.target !== '_blank' && !this.hasAttribute('data-no-loading')) show();
        return nativeSubmit.call(this);
    };

    // Kembali dengan tombol back (halaman dari cache browser) tidak boleh menampilkan layar ini lagi.
    window.addEventListener('pageshow', hide);
})();

// Tombol Kembali di header selalu menuju halaman induk tetap (@section('back-url')), tidak bergantung riwayat browser,
// supaya hasilnya bisa ditebak: halaman menu -> Beranda, halaman rincian -> daftarnya.

// Pencarian langsung: form GET bertanda data-live-search memperbarui hasil di bawahnya (tabel, pager) saat mengetik atau mengganti filter,
// tanpa tombol cari dan tanpa memuat ulang halaman. Bila respons tidak sesuai harapan, jatuh ke pemuatan halaman biasa.
document.addEventListener('DOMContentLoaded', function () {
    if (!window.fetch) return;

    const after = el => { const out = []; for (let n = el.nextElementSibling; n; n = n.nextElementSibling) out.push(n); return out; };

    document.querySelectorAll('form[data-live-search]').forEach(function (form) {
        let timer = null, controller = null;

        function load() {
            const params = new URLSearchParams(new FormData(form));
            [...params.keys()].forEach(key => { if (params.get(key) === '') params.delete(key); });
            params.delete('page');
            const url = (form.getAttribute('action') || location.pathname).split('?')[0] + (params.toString() ? '?' + params : '');

            if (controller) controller.abort();
            controller = new AbortController();
            after(form).forEach(el => { el.style.opacity = '.5'; });

            fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: controller.signal })
                .then(r => r.text())
                .then(html => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const index = [...document.querySelectorAll('form[data-live-search]')].indexOf(form);
                    const next = doc.querySelectorAll('form[data-live-search]')[index];
                    if (!next) { window.location = url; return; }
                    after(form).forEach(el => el.remove());
                    form.after(...after(next));
                    history.replaceState(null, '', url);
                })
                .catch(e => { if (e.name !== 'AbortError') window.location = url; });
        }

        form.addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(timer); load(); });
        form.querySelectorAll('input[type=search], input[type=text]').forEach(el => el.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(load, 300); }));
        form.querySelectorAll('select, input[type=date], input[type=month], input[type=checkbox]').forEach(el => el.addEventListener('change', load));
    });
});

// Unduhan laporan: halaman tidak berpindah, jadi beri umpan balik di tombol (tanpa layar loading penuh) lalu pulihkan.
document.addEventListener('click', function (e) {
    const a = e.target.closest('a[data-no-loading][href]');
    if (!a || !/\/(laporan|dokumen)|\.(xlsx|pdf)(\?|$)/i.test(a.getAttribute('href')) || a.dataset.busy) return;
    const icon = a.querySelector('i'), old = icon ? icon.className : '';
    a.dataset.busy = '1';
    if (icon) icon.className = 'spinner-border spinner-border-sm me-2';
    a.classList.add('disabled');
    setTimeout(function () { delete a.dataset.busy; a.classList.remove('disabled'); if (icon) icon.className = old; }, 6000);
});

// Input Rupiah: tampil "1.500.000" dengan awalan Rp; yang dikirim ke server angka bersih (tanpa titik).
(function () {
    const digits = v => String(v == null ? '' : v).replace(/\D+/g, '');
    const fmt = v => { const d = digits(v).replace(/^0+(?=\d)/, ''); return d === '' ? '' : d.replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };

    function wrap(el) {
        if (el.dataset.rupiahReady) return;
        el.dataset.rupiahReady = '1';
        el.type = 'text'; el.inputMode = 'numeric'; el.autocomplete = 'off';
        const n = parseFloat(el.value);
        if (!isNaN(n)) el.value = fmt(Math.round(n));           // nilai awal dari server (bisa ber-desimal)
        if (!el.parentElement.classList.contains('input-group')) {
            const g = document.createElement('div'); g.className = 'input-group input-group-sm flex-nowrap';
            el.parentNode.insertBefore(g, el); g.appendChild(el);
        }
        const pre = document.createElement('span'); pre.className = 'input-group-text'; pre.textContent = 'Rp';
        el.parentElement.insertBefore(pre, el);
    }
    window.initRupiah = (root) => (root || document).querySelectorAll('input[data-rupiah]').forEach(wrap);
    window.rupiahValue = el => Number(digits(el.value)) || 0;

    document.addEventListener('DOMContentLoaded', () => window.initRupiah());
    document.addEventListener('input', function (e) {
        const el = e.target;
        if (!el.matches || !el.matches('input[data-rupiah]')) return;
        const pos = el.value.length - (el.selectionStart ?? el.value.length);
        el.value = fmt(el.value);
        const p = Math.max(0, el.value.length - pos); try { el.setSelectionRange(p, p); } catch (x) {}
    });
    // Sebelum dikirim: buang titik. (Fase capture agar lebih dulu dari pengiriman form lain.)
    document.addEventListener('submit', function (e) {
        e.target.querySelectorAll('input[data-rupiah]').forEach(el => { el.value = digits(el.value); });
    }, true);
    window.addEventListener('pageshow', () => document.querySelectorAll('input[data-rupiah]').forEach(el => { if (el.value) el.value = fmt(el.value); }));
})();
