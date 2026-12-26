<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
    window.__t = function (s) { return s; };      {{-- app.js / dialog.js memakai __t() untuk terjemahan; aplikasi ini hanya satu bahasa --}}
    $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
</script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
@stack('scripts')
<script src="{{ asset('assets/js/app.js') }}?v={{ substr(md5_file(public_path('assets/js/app.js')), 0, 10) }}"></script>
<script src="{{ asset('assets/js/devflow.js') }}?v={{ substr(md5_file(public_path('assets/js/devflow.js')), 0, 10) }}"></script>
<script src="{{ asset('assets/js/dialog.js') }}?v={{ substr(md5_file(public_path('assets/js/dialog.js')), 0, 10) }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.tom-select').forEach(function (el) { if (!el.tomselect) new TomSelect(el, { allowEmptyOption: true }); });

    const appShell = document.getElementById('appShell');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    if (appShell) {
        if (localStorage.getItem('sidebarCollapsed') === 'true') appShell.classList.add('sidebar-collapsed');
        document.documentElement.classList.remove('sidebar-collapsed-init');
        if (toggleBtn) toggleBtn.addEventListener('click', function () {
            appShell.classList.toggle('sidebar-collapsed');
            localStorage.setItem('sidebarCollapsed', appShell.classList.contains('sidebar-collapsed'));
        });
    }
    document.addEventListener('click', function (e) {
        const toggle = e.target.closest('[data-sidebar-toggle]');
        if (!toggle) return;
        const content = toggle.nextElementSibling;
        if (!content || !content.classList.contains('sidebar-collapse-content')) return;
        const closing = !content.classList.contains('closed');
        content.classList.toggle('closed', closing);
        toggle.classList.toggle('collapsed', closing);
    });
});
</script>
