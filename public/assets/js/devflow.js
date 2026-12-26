// DevFlow: papan Kanban, panel tugas, tambah cepat, palet perintah, grafik, dan pintasan keyboard.
// Semua aksi memakai fetch + JSON; bila gagal, tampilan dikembalikan dan pesan kesalahan ditampilkan (tidak ada perubahan diam-diam).
(function () {
    'use strict';
    const $ = (s, r) => (r || document).querySelector(s);
    const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
    const csrf = () => ($('meta[name="csrf-token"]') || {}).content || '';
    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    // ---- Jaringan -----------------------------------------------------------------------------------------------
    async function api(url, method, body) {
        const opt = { method: method || 'GET', headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' };
        if (body instanceof FormData) opt.body = body;
        else if (body) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
        let data = {}, r;
        try { r = await fetch(url, opt); } catch (e) { return { ok: false, message: 'Tidak bisa terhubung ke server. Periksa koneksi Anda.', status: 0 }; }
        try { data = await r.json(); } catch (e) { data = {}; }
        if (!r.ok) {
            data.ok = false;
            if (data.errors) data.message = Object.values(data.errors).flat()[0];
            else if (r.status === 419) data.message = 'Sesi habis. Muat ulang halaman lalu coba lagi.';
            else if (r.status === 403) data.message = data.message || 'Anda tidak punya hak untuk aksi ini.';
            else data.message = data.message || 'Terjadi kesalahan (' + r.status + ').';
        }
        data.status = r.status;
        return data;
    }

    function toast(msg, kind, action, delay) {
        const box = $('#toasts');
        if (!box || !window.bootstrap) { return; }
        const el = document.createElement('div');
        const tone = kind === 'error' ? 'danger' : kind === 'warning' ? 'warning' : 'dark';
        el.className = 'toast align-items-center border-0 text-bg-' + tone;
        el.setAttribute('role', kind === 'error' ? 'alert' : 'status');
        el.innerHTML = '<div class="d-flex"><div class="toast-body flex-grow-1">' + esc(msg) + '</div>' + (action ? '<button type="button" class="btn btn-sm btn-link text-white fw-bold" data-act>' + esc(action.label) + '</button>' : '') + '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button></div>';
        box.appendChild(el);
        if (action) $('[data-act]', el).addEventListener('click', () => { action.fn(); bootstrap.Toast.getInstance(el).hide(); });
        el.addEventListener('hidden.bs.toast', () => el.remove());
        new bootstrap.Toast(el, { delay: delay || (action ? 7000 : (kind === 'error' ? 6000 : 2600)) }).show();
    }
    window.dfToast = toast;

    // ---- Grafik -------------------------------------------------------------------------------------------------
    function initCharts(root) {
        if (!window.Chart) return;
        $$('canvas[data-chart]', root).forEach(c => {
            if (c._df) return;
            let cfg; try { cfg = JSON.parse(c.dataset.chart); } catch (e) { return; }
            const round = cfg.type === 'doughnut';
            const opts = {
                responsive: true, maintainAspectRatio: false, indexAxis: cfg.horizontal ? 'y' : 'x', spanGaps: false,
                plugins: { legend: { display: cfg.legend !== false && (round || cfg.datasets.length > 1), position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } } },
            };
            if (!round) {
                const num = { beginAtZero: true, max: cfg.max, stacked: !!cfg.stacked, ticks: { precision: cfg.integer ? 0 : undefined }, grid: { color: '#eef1f6' } };
                const cat = { stacked: !!cfg.stacked, grid: { display: false } };
                opts.scales = cfg.horizontal ? { x: num, y: cat } : { x: cat, y: num };
                opts.interaction = { mode: 'index', intersect: false };
            }
            c._df = new Chart(c, { type: cfg.type, data: { labels: cfg.labels, datasets: cfg.datasets }, options: opts });
        });
    }

    // ---- Panel tugas --------------------------------------------------------------------------------------------
    const panelEl = $('#taskPanel');
    const panel = panelEl && window.bootstrap ? bootstrap.Offcanvas.getOrCreateInstance(panelEl) : null;
    let panelUrl = null, panelTab = 'detail';

    async function loadPanel(url) {
        const body = $('#taskPanelBody');
        panelUrl = url;
        $('#taskPanelOpen').href = url;
        body.innerHTML = '<div class="p-5 text-center text-muted"><div class="spinner-border spinner-border-sm me-2"></div>Memuat…</div>';
        let r;
        try { r = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' }); } catch (e) { body.innerHTML = '<div class="p-4 text-danger">Tidak bisa memuat tugas.</div>'; return; }
        if (!r.ok) { body.innerHTML = '<div class="p-4 text-danger">Tugas tidak ditemukan atau Anda tidak punya akses.</div>'; return; }
        body.innerHTML = await r.text();
        const tab = $('[data-bs-target="#tp-' + panelTab + '-' + ($('.tp', body) || {}).dataset?.task + '"]', body);
        if (tab) bootstrap.Tab.getOrCreateInstance(tab).show();
    }
    function openTask(url) {
        if (!panel) { location.href = url; return; }
        panelTab = 'detail';
        loadPanel(url);
        panel.show();
    }
    function reloadPanel() {
        const tp = $('#taskPanelBody .tp');
        if (tp) { const act = $('#taskPanelBody .nav-link.active'); panelTab = act ? (act.dataset.bsTarget || '').split('-')[1] || 'detail' : 'detail'; loadPanel(panelUrl); }
        else location.reload();
    }
    const inPanel = el => !!(el && el.closest && el.closest('#taskPanel'));

    // Klik kartu/baris -> buka panel (kecuali klik pada kontrol di dalamnya atau dengan tombol modifier)
    document.addEventListener('click', e => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (e.target.closest('a:not([data-task-link]), button, input, select, textarea, label, form, .dropdown-menu')) return;
        const link = e.target.closest('[data-task-link]');
        if (link) { e.preventDefault(); e.stopImmediatePropagation(); openTask(link.dataset.taskLink); return; }
        const row = e.target.closest('.tcard[data-url], .row-task[data-url], .brow[data-url], .tl-row[data-url]');
        if (row && !dragging) openTask(row.dataset.url);
    }, true);
    document.addEventListener('click', e => {
        const a = e.target.closest('a[data-task-link]');
        if (a && !e.metaKey && !e.ctrlKey && !e.shiftKey && e.button === 0) { e.preventDefault(); openTask(a.dataset.taskLink); }
    });

    // ---- Form AJAX (data-ajax) ----------------------------------------------------------------------------------
    document.addEventListener('submit', async e => {
        const f = e.target;
        if (!f.matches || !f.matches('form[data-ajax]')) return;
        e.preventDefault();
        const btn = $('button:not([type=button]):not([data-bs-dismiss])', f);
        const html = btn ? btn.innerHTML : '';
        if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>'; }
        const res = await api(f.action, 'POST', new FormData(f));
        if (btn) { btn.disabled = false; btn.innerHTML = html; }
        if (!res.ok) { toast(res.message, 'error'); return; }
        (res.warnings || []).forEach(w => toast(w, 'warning'));
        afterAction(f, res);
    });

    function afterAction(f, res) {
        const mode = f.dataset.after || 'refresh';
        if (mode === 'deleted') {
            const tp = f.closest('.tp');
            const id = tp ? tp.dataset.task : null;
            if (panel && inPanel(f)) panel.hide();
            const card = id ? $('.tcard[data-id="' + id + '"], .brow[data-id="' + id + '"]') : null;
            if (card) { card.remove(); refreshCounts(); }
            toast(res.message, 'success', res.undo ? { label: 'Urungkan', fn: async () => { const r = await api(res.undo, 'POST'); r.ok ? location.reload() : toast(r.message, 'error'); } } : null);
            if (!card && !inPanel(f) && res.redirect) location.href = res.redirect;
            return;
        }
        toast(res.message);
        if (mode === 'created') {
            const modalEl = f.closest('.modal');
            if (modalEl) bootstrap.Modal.getOrCreateInstance(modalEl).hide();
            f.reset();
            if (res.card && res.task && $('#board')) { addCard(res.task.column_id, res.card); } else location.reload();
        } else if (mode === 'goto') {
            if (res.redirect) location.href = res.redirect; else location.reload();
        } else if (mode === 'reload') {
            location.reload();
        } else if (mode === 'refresh') {
            if (res.card && res.task) replaceCard(res.task.id, res.card);
            inPanel(f) ? reloadPanel() : location.reload();
        } else {
            location.reload();
        }
    }

    // ---- Papan --------------------------------------------------------------------------------------------------
    let dragging = false;
    const board = $('#board');

    function listFor(columnId, laneId) {
        const lists = $$('.tcol[data-column="' + columnId + '"] [data-list]', board || document);
        if (laneId != null) { const l = lists.find(x => (x.closest('.lane') || {}).dataset?.laneId == laneId); if (l) return l; }
        return lists[0] || null;
    }
    function refreshCounts() {
        $$('.tcol').forEach(col => {
            const pill = $('[data-count]', col); if (!pill) return;
            const n = $$('.tcard', col).length, wip = pill.dataset.wip;
            pill.textContent = n + (wip ? '/' + wip : '');
            pill.classList.toggle('over', !!wip && n > +wip);
        });
    }
    function replaceCard(id, html) {
        const old = $('.tcard[data-id="' + id + '"]'); if (!old || !html) return;
        const t = document.createElement('div'); t.innerHTML = html.trim();
        const fresh = t.firstElementChild;
        const oldList = old.parentElement, newList = listFor(fresh ? (fresh.closest ? null : null) : null);
        old.replaceWith(fresh);
    }
    function addCard(columnId, html, laneId) {
        const list = listFor(columnId, laneId); if (!list) { location.reload(); return; }
        list.insertAdjacentHTML('beforeend', html.trim());
        refreshCounts();
    }
    function updateProject(p) {
        if (!p) return;
        const set = (sel, v) => { const el = $(sel); if (el) el.textContent = v; };
        set('[data-project-percent]', (Math.round(p.percent * 10) / 10).toLocaleString('id-ID') + '%');
        set('[data-project-done]', p.done); set('[data-project-count]', p.count);
        const bar = $('[data-project-bar]'); if (bar) bar.style.width = p.percent + '%';
    }

    async function onMoved(evt) {
        dragging = true; setTimeout(() => dragging = false, 80);
        if (evt.from === evt.to && evt.oldIndex === evt.newIndex) return;
        const card = evt.item, id = card.dataset.id;
        const toCol = evt.to.closest('.tcol').dataset.column, fromCol = evt.from.closest('.tcol').dataset.column;
        const lane = evt.to.closest('.lane');
        const body = { column_id: toCol };
        if (!lane) body.index = evt.newIndex;
        if (lane && board.dataset.lane === 'assignee' && +lane.dataset.laneId > 0 && lane.dataset.laneId !== (card.dataset.assignee || '')) body.assignee_id = lane.dataset.laneId;
        const revert = () => { const ref = evt.from.children[evt.oldIndex] || null; evt.from.insertBefore(card, ref); refreshCounts(); };
        card.classList.add('is-saving');
        const res = await api('/tugas/' + id + '/pindah', 'POST', body);
        card.classList.remove('is-saving');
        if (!res.ok) { revert(); toast(res.message, 'error'); return; }
        const t = document.createElement('div'); t.innerHTML = res.card.trim();
        card.replaceWith(t.firstElementChild);
        refreshCounts(); updateProject(res.project);
        (res.warnings || []).forEach(w => toast(w, 'warning'));
        if (fromCol !== toCol) {
            toast(res.message, 'success', { label: 'Urungkan', fn: async () => {
                const u = await api('/tugas/' + id + '/pindah', 'POST', { column_id: fromCol, index: evt.oldIndex });
                u.ok ? location.reload() : toast(u.message, 'error');
            } });
        }
    }

    function initBoard() {
        if (!board || !window.Sortable) return;
        const canEdit = board.dataset.canEdit === '1';
        $$('[data-list]', board).forEach(list => Sortable.create(list, {
            group: 'tasks', animation: 150, ghostClass: 'tcard-ghost', chosenClass: 'tcard-chosen', disabled: !canEdit, delay: 150, delayOnTouchOnly: true, onStart: () => { dragging = true; }, onEnd: onMoved,
        }));
        // Tambah cepat di kolom
        board.addEventListener('keydown', async e => {
            const inp = e.target.closest('[data-quick]');
            if (!inp || e.key !== 'Enter') return;
            e.preventDefault();
            const text = inp.value.trim(); if (!text) return;
            inp.disabled = true;
            const lane = inp.closest('.lane');
            const body = { text, column_id: inp.dataset.column };
            if (board.dataset.sprint) body.sprint_id = board.dataset.sprint;
            if (lane && board.dataset.lane === 'assignee' && +lane.dataset.laneId > 0) body.assignee_id = lane.dataset.laneId;
            const res = await api(board.dataset.quickUrl, 'POST', body);
            inp.disabled = false;
            if (!res.ok) { toast(res.message, 'error'); inp.focus(); return; }
            addCard(res.task.column_id, res.card, lane ? lane.dataset.laneId : null);
            updateProject(res.project);
            inp.value = ''; inp.focus();
            toast(res.message);
        });
    }

    // ---- Tambah cepat di daftar/backlog/subtask -----------------------------------------------------------------
    document.addEventListener('keydown', async e => {
        if (e.key !== 'Enter') return;
        const inp = e.target.closest ? e.target.closest('[data-quick-list], [data-quick-sub]') : null;
        if (!inp) return;
        e.preventDefault();
        const text = inp.value.trim(); if (!text) return;
        inp.disabled = true;
        const body = { text };
        const bl = inp.closest('.blist, .erp-card')?.querySelector('.blist[data-sprint]');
        if (inp.dataset.quickSub) body.parent_id = inp.dataset.parent;
        else if (inp.closest('.erp-card') && $('.blist', inp.closest('.erp-card')) && $('.blist', inp.closest('.erp-card')).dataset.sprint) body.sprint_id = $('.blist', inp.closest('.erp-card')).dataset.sprint;
        const res = await api(inp.dataset.quickList || inp.dataset.quickSub, 'POST', body);
        inp.disabled = false;
        if (!res.ok) { toast(res.message, 'error'); inp.focus(); return; }
        toast(res.message);
        inp.dataset.quickSub ? reloadPanel() : location.reload();
    });

    // ---- Edit di tempat pada panel/halaman tugas ----------------------------------------------------------------
    async function saveField(tp, payload) {
        const res = await api(tp.dataset.updateUrl, 'PUT', payload);
        if (!res.ok) { toast(res.message, 'error'); reloadPanelOrPage(tp); return false; }
        if (res.card && res.task) {
            const old = $('.tcard[data-id="' + res.task.id + '"]');
            if (old) {
                const t = document.createElement('div'); t.innerHTML = res.card.trim();
                const fresh = t.firstElementChild;
                const wantCol = String(res.task.column_id), haveCol = old.closest('.tcol') && old.closest('.tcol').dataset.column;
                if (wantCol !== haveCol) { old.remove(); addCard(wantCol, res.card, fresh.dataset.assignee || 0); } else old.replaceWith(fresh);
                refreshCounts();
            }
            const bar = $('[data-progress-bar]', tp), txt = $('[data-progress-text]', tp);
            if (bar && txt && !tp.querySelector('[data-epic]')) { bar.style.width = res.task.progress + '%'; txt.textContent = Math.round(res.task.progress) + '%'; }
            updateProject(res.project);
        }
        (res.warnings || []).forEach(w => toast(w, 'warning'));
        toast('Tersimpan', 'success', null, 1200);
        return res;
    }
    const reloadPanelOrPage = tp => { inPanel(tp) ? reloadPanel() : location.reload(); };

    document.addEventListener('change', async e => {
        const el = e.target, tp = el.closest && el.closest('.tp');
        if (el.matches && el.matches('[data-autosubmit]') && el.form) { el.form.submit(); return; }
        if (el.matches && el.matches('[data-submit-on-change]') && el.form) { el.form.requestSubmit(); return; }
        if (!tp || el.disabled) return;
        const heavy = ['column_id', 'type', 'sprint_id', 'epic_id'];
        if (el.matches('[data-field]')) {
            let v = el.value;
            if (el.type === 'number' && v === '') v = null;
            if (el.dataset.field === 'title' && !v.trim()) { toast('Judul tidak boleh kosong.', 'error'); reloadPanelOrPage(tp); return; }
            const ok = await saveField(tp, { [el.dataset.field]: v === '' ? null : v });
            if (ok && heavy.includes(el.dataset.field)) reloadPanelOrPage(tp);
        } else if (el.matches('[data-custom]')) {
            await saveField(tp, { fields: { [el.dataset.custom]: el.value } });
        } else if (el.matches('[data-labels] input')) {
            await saveField(tp, { labels: $$('[data-labels] input:checked', tp).map(x => +x.value) });
        } else if (el.matches('[data-blocked]')) {
            const reason = $('[data-field="blocked_reason"]', tp);
            reason.classList.toggle('d-none', !el.checked);
            const payload = { blocked: el.checked }; if (el.checked && reason.value) payload.blocked_reason = reason.value;
            if (!el.checked) payload.blocked_reason = null;
            const ok = await saveField(tp, payload);
            if (ok) reloadPanelOrPage(tp); else el.checked = !el.checked;
        }
    });
    document.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches && e.target.matches('.tp input[data-field]')) e.target.blur(); });

    // Cegah label chip memicu dua kali
    // ---- Klik baris tabel ---------------------------------------------------------------------------------------

    // ---- Backlog: tarik antar sprint ----------------------------------------------------------------------------
    function initBacklog() {
        const root = $('#backlogLists'); if (!root || !window.Sortable) return;
        const can = root.dataset.canEdit === '1';
        $$('.blist', root).forEach(l => Sortable.create(l, {
            group: 'bl', animation: 150, handle: '.grip', ghostClass: 'tcard-ghost', disabled: !can, filter: '.blist-empty', onEnd: async evt => {
                if (evt.from === evt.to) return;
                const res = await api(root.dataset.assignUrl, 'POST', { task_ids: [evt.item.dataset.id], sprint_id: evt.to.dataset.sprint || null });
                if (!res.ok) { evt.from.insertBefore(evt.item, evt.from.children[evt.oldIndex] || null); toast(res.message, 'error'); return; }
                toast(res.message);
            },
        }));
    }

    // ---- Filter tersimpan ---------------------------------------------------------------------------------------
    document.addEventListener('click', async e => {
        const save = e.target.closest('[data-save-filter]');
        if (save) {
            e.preventDefault();
            const name = (window.prompt('Nama filter ini:') || '').trim(); if (!name) return;
            const r = await api(save.dataset.saveFilter, 'POST', { name, query: save.dataset.query });
            r.ok ? (toast(r.message), location.reload()) : toast(r.message, 'error');
        }
        const del = e.target.closest('[data-del-filter]');
        if (del) { e.preventDefault(); const r = await api(del.dataset.delFilter, 'DELETE'); r.ok ? location.reload() : toast(r.message, 'error'); }
    });

    // ---- Modal tugas baru ---------------------------------------------------------------------------------------
    function newTask() {
        const m = $('#newTaskModal'); if (!m) return false;
        bootstrap.Modal.getOrCreateInstance(m).show();
        m.addEventListener('shown.bs.modal', () => $('[name=title]', m).focus(), { once: true });
        return true;
    }
    document.addEventListener('click', e => { if (e.target.closest('[data-new-task]')) { e.preventDefault(); newTask(); } });

    // ---- Palet perintah & pintasan ------------------------------------------------------------------------------
    const pal = { el: $('#paletteModal'), input: $('#paletteInput'), list: $('#paletteList'), items: [], idx: 0, timer: null };
    function palRender() {
        pal.list.innerHTML = pal.items.length ? pal.items.map((it, i) => '<a href="' + esc(it.url) + '" class="list-group-item list-group-item-action ' + (i === pal.idx ? 'active' : '') + '" data-i="' + i + '"><i class="bi ' + esc(it.icon) + ' me-2"></i>' + esc(it.label) + '</a>').join('') : '<div class="list-group-item text-muted small">Tidak ada hasil.</div>';
    }
    async function palSearch() {
        const r = await api('/cari?q=' + encodeURIComponent(pal.input.value.trim()), 'GET');
        pal.items = [...(r.projects || []), ...(r.tasks || [])]; pal.idx = 0; palRender();
    }
    function openPalette() {
        if (!pal.el) return;
        bootstrap.Modal.getOrCreateInstance(pal.el).show();
        pal.el.addEventListener('shown.bs.modal', () => { pal.input.focus(); pal.input.select(); palSearch(); }, { once: true });
    }
    if (pal.el) {
        pal.input.addEventListener('input', () => { clearTimeout(pal.timer); pal.timer = setTimeout(palSearch, 180); });
        pal.input.addEventListener('keydown', e => {
            if (e.key === 'ArrowDown') { e.preventDefault(); pal.idx = Math.min(pal.items.length - 1, pal.idx + 1); palRender(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); pal.idx = Math.max(0, pal.idx - 1); palRender(); }
            else if (e.key === 'Enter' && pal.items[pal.idx]) { e.preventDefault(); const it = pal.items[pal.idx]; bootstrap.Modal.getInstance(pal.el).hide(); /\/tugas\//.test(it.url) ? openTask(it.url) : (location.href = it.url); }
        });
        pal.list.addEventListener('click', e => { const a = e.target.closest('a[data-i]'); if (a && /\/tugas\//.test(a.getAttribute('href'))) { e.preventDefault(); bootstrap.Modal.getInstance(pal.el).hide(); openTask(a.getAttribute('href')); } });
    }
    const pb = $('#paletteBtn'); if (pb) pb.addEventListener('click', openPalette);
    document.addEventListener('click', e => { if (e.target.closest('[data-shortcuts]')) { e.preventDefault(); bootstrap.Modal.getOrCreateInstance($('#shortcutModal')).show(); } });

    let gPending = false;
    document.addEventListener('keydown', e => {
        const typing = /^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName) || e.target.isContentEditable;
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openPalette(); return; }
        if (typing || e.ctrlKey || e.metaKey || e.altKey) return;
        if (document.querySelector('.modal.show, .offcanvas.show')) return;
        if (gPending) {
            gPending = false;
            if (e.key === 'h') location.href = '/';
            if (e.key === 'b' && board) location.href = '/proyek/' + board.dataset.project + '/papan';
            return;
        }
        if (e.key === 'g') { gPending = true; setTimeout(() => gPending = false, 900); }
        else if (e.key === 'n') { if (newTask()) e.preventDefault(); }
        else if (e.key === '/') { const s = $('[data-focus-slash]'); if (s) { e.preventDefault(); s.focus(); } }
        else if (e.key === '?') { bootstrap.Modal.getOrCreateInstance($('#shortcutModal')).show(); }
    });

    // ---- Wizard proyek baru -------------------------------------------------------------------------------------
    function initWizard() {
        const w = $('#wizard'); if (!w) return;
        let step = 1;
        const show = n => {
            step = n;
            $$('[data-step]', w).forEach(s => s.classList.toggle('d-none', +s.dataset.step !== n));
            $$('[data-step-ind]', w).forEach(s => { const i = +s.dataset.stepInd; s.classList.toggle('current', i === n); s.classList.toggle('done', i < n); });
            $('#wizPrev').disabled = n === 1; $('#wizNext').classList.toggle('d-none', n === 3); $('#wizDone').classList.toggle('d-none', n !== 3);
        };
        $('#wizNext').addEventListener('click', () => {
            const req = $$('[data-step="' + step + '"] [required]', w).find(x => !x.value.trim());
            if (req) { req.reportValidity(); return; }
            show(step + 1);
        });
        $('#wizPrev').addEventListener('click', () => show(step - 1));
        $$('.tpl-card input', w).forEach(r => r.addEventListener('change', () => $$('.tpl-card', w).forEach(c => c.classList.toggle('picked', $('input', c).checked))));
        const checked = $('.tpl-card input:checked', w); if (checked) checked.closest('.tpl-card').classList.add('picked');
        const ms = $('#memberSearch'); if (ms) ms.addEventListener('input', () => $$('.member-item', w).forEach(i => i.style.display = $('[data-name]', i).textContent.toLowerCase().includes(ms.value.toLowerCase()) ? '' : 'none'));
        w.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.tagName === 'INPUT' && step < 3) { e.preventDefault(); $('#wizNext').click(); } });
        show(1);
    }

    // ---- Pengaturan proyek --------------------------------------------------------------------------------------
    function initSettings() {
        const list = $('#colList');
        if (list && window.Sortable) Sortable.create(list, { handle: '.grip', animation: 150, onEnd: async () => {
            const order = $$('[data-col]', list).map(x => +x.dataset.col);
            const r = await api(list.dataset.reorder, 'POST', { order });
            r.ok ? toast(r.message) : (toast(r.message, 'error'), location.reload());
        } });
        document.addEventListener('click', e => {
            const b = e.target.closest('[data-del-col]'); if (!b) return;
            const f = $('#delColForm'); f.action = b.dataset.delCol;
            $('#delColName').textContent = b.dataset.name;
            const n = +b.dataset.count;
            $('#delColMove').classList.toggle('d-none', n === 0); $('#delColEmpty').classList.toggle('d-none', n !== 0);
            $('#delColCount').textContent = n;
            $$('#delColMove option').forEach(o => o.disabled = o.value === (b.closest('[data-col]') || {}).dataset?.col);
            bootstrap.Modal.getOrCreateInstance($('#delColModal')).show();
        });
        const trig = $('#autoTrigger'), act = $('#autoAction');
        if (trig && act) {
            const sync = () => {
                $('#autoTriggerVal').classList.toggle('d-none', trig.value !== 'moved_to');
                const v = $('#autoActionVal'), hide = ['notify_lead', 'notify_assignee'].includes(act.value);
                v.classList.toggle('d-none', hide);
                $$('optgroup', v).forEach(g => { const on = g.dataset.for === act.value; g.hidden = !on; g.disabled = !on; });
                const first = $$('optgroup:not([hidden]) option', v)[0]; if (first && !hide) v.value = first.value;
            };
            trig.addEventListener('change', sync); act.addEventListener('change', sync); sync();
        }
        const ft = $('#fieldType'); if (ft) ft.addEventListener('change', () => $('#fieldOptions').classList.toggle('d-none', ft.value !== 'select'));
        $$('[data-tab-hash]').forEach(t => t.addEventListener('shown.bs.tab', () => history.replaceState(null, '', '#' + t.dataset.tabHash)));
        const h = location.hash.slice(1), tab = h && $('[data-tab-hash="' + h + '"]'); if (tab) bootstrap.Tab.getOrCreateInstance(tab).show();
    }

    // ---- Laporan ------------------------------------------------------------------------------------------------
    document.addEventListener('click', e => {
        const b = e.target.closest('[data-dl]'); if (!b) return;
        const f = b.closest('form'); if (!f.reportValidity()) return;
        const qs = new URLSearchParams(new FormData(f)); [...qs.keys()].forEach(k => { if (!qs.get(k)) qs.delete(k); });
        const old = b.innerHTML; b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyiapkan…';
        location.href = b.dataset.dl + (qs.toString() ? '?' + qs : '');
        setTimeout(() => { b.disabled = false; b.innerHTML = old; }, 5000);
    });

    document.addEventListener('DOMContentLoaded', () => {
        initCharts(); initBoard(); initBacklog(); initWizard(); initSettings();
    });
    // Panel tugas yang dibuka dari halaman lain boleh berisi grafik (epic) — tidak ada; tab riwayat tidak butuh init.
    if (panelEl) panelEl.addEventListener('hidden.bs.offcanvas', () => { $('#taskPanelBody').innerHTML = ''; });
})();
