@php $iconV = is_file(public_path('favicon.ico')) ? substr(md5_file(public_path('favicon.ico')), 0, 8) : '1'; @endphp
<link rel="icon" href="{{ asset('favicon.ico') }}?v={{ $iconV }}" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}?v={{ $iconV }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}?v={{ $iconV }}">
<link rel="manifest" href="{{ asset('site.webmanifest') }}?v={{ $iconV }}">
<meta name="theme-color" content="#203868">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<link href="{{ asset('assets/css/app.css') }}?v={{ substr(md5_file(public_path('assets/css/app.css')), 0, 10) }}" rel="stylesheet">
<link href="{{ asset('assets/css/devflow.css') }}?v={{ substr(md5_file(public_path('assets/css/devflow.css')), 0, 10) }}" rel="stylesheet">
<style>
    .status-pill{display:inline-flex;align-items:center;gap:.3rem;border-radius:999px;padding:.15rem .65rem;font-size:.75rem;font-weight:600}
    .tbl-num{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}
    .score-bar{height:6px;border-radius:3px;background:#e9edf5;overflow:hidden;min-width:60px}
    .score-bar>span{display:block;height:100%;background:var(--accent)}
    .rank-badge{width:28px;height:28px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;background:#eef1f8;color:var(--primary)}
    .rank-badge.r1{background:#fef3c7;color:#92400e}
    .calc-box{background:#f8fafc;border:1px dashed #cbd5e1;border-radius:var(--radius-md);padding:.85rem 1rem}
    .req::after{content:" *";color:#dc2626}
    .kv dt{color:var(--text-muted);font-weight:500}
    .kv dd{margin-bottom:.55rem}
</style>
