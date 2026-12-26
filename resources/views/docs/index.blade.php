@extends('layouts.app')
@section('title', 'Dokumentasi')
@section('breadcrumb')<li class="breadcrumb-item active">Dokumentasi</li>@endsection

@php
    $md = fn (string $t) => preg_replace('/`([^`]+)`/', '<code>$1</code>', e($t));
    $badge = ['GET' => 'success', 'POST' => 'primary', 'PUT' => 'warning', 'DELETE' => 'danger'];
    $count = collect($groups)->sum(fn ($g) => count($g['items']));
@endphp

@section('content')
<div class="mb-3"><div class="fs-4 fw-bold"><i class="bi bi-journal-code me-1"></i>Dokumentasi DevFlow</div>
    <div class="text-muted">Untuk pengguna baru dan developer lain: cara memakai, port dan link, {{ $count }} endpoint, dan teknologi yang dipakai.</div></div>

<ul class="nav nav-tabs mb-3" role="tablist">
    @foreach (['guide' => ['Panduan cepat', 'bi-lightning-charge'], 'ports' => ['Port & link', 'bi-hdd-network'], 'api' => ['REST / Endpoint', 'bi-braces'], 'tech' => ['Teknologi', 'bi-cpu']] as $id => [$label, $icon])
        <li class="nav-item"><button class="nav-link {{ $loop->first ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#doc-{{ $id }}" type="button"><i class="bi {{ $icon }} me-1"></i>{{ $label }}</button></li>
    @endforeach
</ul>

<div class="tab-content">
    {{-- 1. Panduan cepat --}}
    <div class="tab-pane fade show active" id="doc-guide">
        <div class="row g-3">
            <div class="col-lg-7"><div class="erp-card h-100"><div class="erp-card-body">
                <div class="fw-bold mb-2">Mulai dalam 5 langkah</div>
                <ol class="mb-0 ps-3 doc-steps">
                    <li><b>Buat proyek</b> (Manajer/Admin): <i>Proyek → Proyek baru</i>, pilih template alur (Kanban, Scrum, Bug triage, Release) dan dasar progres.</li>
                    <li><b>Tambah tugas cepat</b> di papan: ketik <code>Perbaiki login @budi !tinggi #bug besok 3sp</code> lalu Enter. Nama, prioritas, tipe, tanggal, dan poin dibaca otomatis.</li>
                    <li><b>Geser kartu</b> antar kolom. Progres tugas, epic, sprint, dan proyek <b>dihitung otomatis</b>; tidak ada input persen manual.</li>
                    <li><b>Delegasikan</b>: buka tugas → menu <i class="bi bi-three-dots"></i> → <i>Delegasikan…</i>, pilih orang dan tulis pesan. Penerima dikabari dan tampil di Beranda &gt; Delegasi.</li>
                    <li><b>Pantau</b>: <i>Ikhtisar</i> proyek (burndown, tren, beban kerja), <i>Beranda</i> (lintas proyek), dan unduh <i>Laporan</i> PDF/Excel.</li>
                </ol>
            </div></div></div>
            <div class="col-lg-5"><div class="erp-card h-100"><div class="erp-card-body">
                <div class="fw-bold mb-2">Pintasan</div>
                <div class="small d-grid gap-1" style="grid-template-columns:auto 1fr;column-gap:.75rem">
                    <kbd>Ctrl/⌘ K</kbd><span>Cari proyek dan tugas (atau ketik kode, mis. <code>PORT-12</code>)</span>
                    <kbd>N</kbd><span>Tugas baru</span><kbd>/</kbd><span>Cari di halaman</span><kbd>?</kbd><span>Daftar pintasan</span>
                </div>
            </div></div></div>
            <div class="col-lg-6"><div class="erp-card h-100"><div class="erp-card-body">
                <div class="fw-bold mb-2">Siapa boleh apa</div>
                <table class="table table-sm small mb-1"><thead><tr><th>Level Portal</th><th>Hak</th></tr></thead><tbody>
                    <tr><td><b>admin</b></td><td>Semua proyek; hapus proyek; semua pengaturan</td></tr>
                    <tr><td><b>manager</b></td><td>Buat proyek, lihat semua proyek, laporan lintas proyek</td></tr>
                    <tr><td><b>member</b></td><td>Bekerja di proyek tempat menjadi anggota</td></tr>
                    <tr><td><b>viewer</b></td><td>Hanya lihat proyek tempat menjadi anggota</td></tr></tbody></table>
                <div class="small text-muted">Peran di proyek: Owner/Lead (kelola alur, sprint, anggota) · Dev/QA (ubah tugas) · Pengamat (lihat saja). Bukan anggota = proyek tidak terlihat (404).</div>
            </div></div></div>
            <div class="col-lg-6"><div class="erp-card h-100"><div class="erp-card-body">
                <div class="fw-bold mb-2">Cara progres dihitung</div>
                <ul class="small mb-0 ps-3">
                    <li>Tugas di kolom <b>Selesai</b> = 100%.</li><li>Tugas dengan <b>subtask</b> = rata-rata subtask.</li>
                    <li>Lainnya = persen yang diatur pada <b>kolom</b>, atau checklist bila lebih tinggi.</li>
                    <li>Epic, sprint, dan proyek = rata-rata <b>berbobot</b> (story point, jam, atau jumlah tugas).</li>
                    <li><b>Aturan kolom</b> (wajib assignee, checklist lengkap, hanya Lead) dan <b>otomasi</b> "Jika…maka…" bisa diatur per proyek di <i>Pengaturan</i>.</li>
                </ul>
            </div></div></div>
        </div>
    </div>

    {{-- 2. Port & link --}}
    <div class="tab-pane fade" id="doc-ports">
        <div class="erp-card mb-3"><div class="erp-card-body">
            <div class="fw-bold mb-2">Port dan alamat</div>
            <div class="table-responsive"><table class="table table-sm align-middle small mb-0">
                <thead><tr><th>Lingkungan</th><th>Layanan</th><th>Port</th><th>Alamat</th><th>Catatan</th></tr></thead><tbody>
                @foreach ($ports as [$env, $svc, $port, $addr, $note])
                    <tr><td><span class="badge badge-soft-{{ $env === 'Produksi' ? 'success' : ($env === 'Lokal (dev)' ? 'secondary' : 'primary') }}">{{ $env }}</span></td><td>{{ $svc }}</td><td><code>{{ $port }}</code></td>
                        <td>@if (str_starts_with($addr, 'http'))<a href="{{ $addr }}" target="_blank" rel="noopener">{{ $addr }}</a>@else{!! $md($addr) !!}@endif</td><td class="text-muted">{!! $md($note) !!}</td></tr>
                @endforeach</tbody></table></div>
        </div></div>
        <div class="erp-card"><div class="erp-card-body">
            <div class="fw-bold mb-2">Link penting di aplikasi ini</div>
            <div class="row g-2 small">
                @foreach ([['Beranda (dashboard)', route('dashboard.index')], ['Daftar proyek', route('projects.index')], ['Laporan', route('reports.index')], ['Notifikasi', route('notifications.index')], ['Health check', url('/up')], ['Manifest level (untuk Portal)', url('/sso/manifest')], ['Tes koneksi Portal', url('/sso/health')], ['Template impor CSV', route('import.template')]] as [$l, $u])
                    <div class="col-md-6"><a href="{{ $u }}" target="_blank" rel="noopener">{{ $l }}</a> <span class="text-muted">— <code>{{ $u }}</code></span></div>
                @endforeach
            </div>
        </div></div>
    </div>

    {{-- 3. REST / Endpoint --}}
    <div class="tab-pane fade" id="doc-api">
        <div class="erp-card mb-3"><div class="erp-card-body">
            <div class="fw-bold mb-2">Cara memanggil</div>
            <table class="table table-sm small mb-2"><tbody>@foreach ($auth as $k => $v)<tr><th style="width:150px">{{ $k }}</th><td>{!! $md($v) !!}</td></tr>@endforeach</tbody></table>
            <pre class="small bg-light border rounded p-2 mb-0" style="white-space:pre-wrap">{{ $curl }}</pre>
            <div class="small mt-2"><span class="text-muted">Akses:</span> <b>lihat</b> anggota proyek · <b>ubah</b> Owner/Lead/Dev/QA · <b>kelola</b> Owner/Lead · <b>manajer</b>/<b>admin</b> level Portal. <span class="text-muted">* = wajib. Berkas Markdown yang sama: <code>docs/API.md</code>.</span></div>
        </div></div>
        <input type="search" class="form-control form-control-sm mb-3" id="apiFilter" placeholder="Cari endpoint… (mis. delegasi, sprint, /tugas)" aria-label="Cari endpoint">
        @foreach ($groups as $g)
            <div class="erp-card mb-3 api-group"><div class="erp-card-body">
                <div class="fw-bold">{{ $g['title'] }} <span class="badge badge-soft-secondary">{{ count($g['items']) }}</span></div>
                @if ($g['note'])<div class="small text-muted mb-2">{!! $md($g['note']) !!}</div>@endif
                <div class="table-responsive"><table class="table table-sm align-top small mb-0">
                    <thead><tr><th style="width:70px">Metode</th><th>Path</th><th>Fungsi</th><th>Akses</th><th>Parameter</th><th>Hasil</th></tr></thead><tbody>
                    @foreach ($g['items'] as [$m, $path, $name, $sum, $acc, $par, $res])
                        <tr class="api-row"><td><span class="badge text-bg-{{ $badge[$m] ?? 'secondary' }}">{{ $m }}</span></td><td><code>{{ $path }}</code>@if ($name !== '—')<div class="text-muted" style="font-size:.7rem">{{ $name }}</div>@endif</td>
                            <td>{!! $md($sum) !!}</td><td class="text-nowrap">{{ $acc }}</td><td>{!! $md($par) !!}</td><td>{!! $md($res) !!}</td></tr>
                    @endforeach</tbody></table></div>
            </div></div>
        @endforeach
    </div>

    {{-- 4. Teknologi --}}
    <div class="tab-pane fade" id="doc-tech">
        <div class="row g-3">
            @foreach ($tech as $title => $rows)
                <div class="col-lg-6"><div class="erp-card h-100"><div class="erp-card-body">
                    <div class="fw-bold mb-2">{{ $title }}</div>
                    <table class="table table-sm small mb-0"><tbody>@foreach ($rows as [$k, $v])<tr><th style="width:36%">{{ $k }}</th><td>{!! $md($v) !!}</td></tr>@endforeach</tbody></table>
                </div></div></div>
            @endforeach
        </div>
    </div>
</div>
@push('scripts')
<script>
    document.getElementById('apiFilter')?.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        document.querySelectorAll('.api-row').forEach(r => { r.style.display = !q || r.textContent.toLowerCase().includes(q) ? '' : 'none'; });
        document.querySelectorAll('.api-group').forEach(g => { g.style.display = [...g.querySelectorAll('.api-row')].some(r => r.style.display !== 'none') ? '' : 'none'; });
    });
</script>
@endpush
@endsection
