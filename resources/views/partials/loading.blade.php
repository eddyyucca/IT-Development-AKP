{{-- Layar memuat: ditampilkan app.js bila perpindahan halaman / pengiriman form lebih lama dari 150 ms --}}
<div id="pageLoading" class="page-loading" role="status" aria-live="polite" aria-hidden="true">
    <div class="page-loading-box">
        <div class="spinner-border text-primary" aria-hidden="true"></div>
        <div class="fw-semibold mt-3">{{ __('Memuat data...') }}</div>
        <div class="text-muted small">{{ __('Mohon tunggu, data sedang diproses.') }}</div>
    </div>
</div>
