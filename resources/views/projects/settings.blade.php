@extends('layouts.app')
@section('title', $project->name.' — Pengaturan')
@section('back-url', route('projects.show', $project))
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('projects.index') }}">Proyek</a></li><li class="breadcrumb-item active">{{ $project->key }} · Pengaturan</li>@endsection

@section('content')
@include('partials.project-head', ['project' => $project])
@unless ($canManage)<div class="alert alert-info"><i class="bi bi-eye me-1"></i>Anda hanya bisa melihat pengaturan. Perubahan butuh peran Owner/Lead atau Manajer.</div>@endunless
@php($dis = $canManage ? '' : 'disabled')
<ul class="nav nav-pills gap-1 mb-3" role="tablist">
    @foreach (['umum' => 'Umum', 'anggota' => 'Anggota', 'alur' => 'Alur kerja', 'otomasi' => 'Otomasi', 'label' => 'Label & field'] as $k => $l)
        <li class="nav-item"><button class="nav-link py-1 px-3 {{ $loop->first ? 'active' : '' }}" data-bs-toggle="pill" data-bs-target="#set-{{ $k }}" data-tab-hash="{{ $k }}" type="button">{{ $l }}</button></li>
    @endforeach
</ul>

<div class="tab-content">
<div class="tab-pane fade show active" id="set-umum">
    <form method="POST" action="{{ route('projects.update', $project) }}" class="erp-card mb-3" data-ajax data-after="reload"><div class="erp-card-body">
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-md-8"><label class="form-label req">Nama</label><input name="name" class="form-control" value="{{ $project->name }}" required maxlength="120" {{ $dis }}></div>
            <div class="col-md-4"><label class="form-label">Kode</label><input class="form-control" value="{{ $project->key }}" disabled><div class="form-text">Kode tidak bisa diubah karena dipakai pada nomor tugas.</div></div>
            <div class="col-12"><label class="form-label">Deskripsi</label><textarea name="description" rows="3" class="form-control" maxlength="5000" {{ $dis }}>{{ $project->description }}</textarea></div>
            <div class="col-md-4"><label class="form-label">Metode kerja</label><select name="method" class="form-select" {{ $dis }}>@foreach (config('devflow.methods') as $k => $l)<option value="{{ $k }}" @selected($project->method === $k)>{{ $l }}</option>@endforeach</select><div class="form-text">Bisa diganti kapan saja; data tidak hilang.</div></div>
            <div class="col-md-4"><label class="form-label">Progres dihitung dari</label><select name="progress_basis" class="form-select" {{ $dis }}>@foreach (config('devflow.bases') as $k => $l)<option value="{{ $k }}" @selected($project->progress_basis === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Status</label><select name="status" class="form-select" {{ $dis }}>@foreach (config('devflow.project_statuses') as $k => $l)<option value="{{ $k }}" @selected($project->status === $k)>{{ $l }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label">Mulai</label><input type="date" name="start_date" class="form-control" value="{{ $project->start_date?->format('Y-m-d') }}" {{ $dis }}></div>
            <div class="col-md-3"><label class="form-label">Target selesai</label><input type="date" name="due_date" class="form-control" value="{{ $project->due_date?->format('Y-m-d') }}" {{ $dis }}></div>
            <div class="col-md-3"><label class="form-label">Warna</label><input type="color" name="color" class="form-control form-control-color w-100" value="{{ $project->color }}" {{ $dis }}></div>
        </div>
        @if ($canManage)<button class="btn btn-primary btn-primary-rounded mt-3"><i class="bi bi-check2 me-1"></i>Simpan</button>@endif
    </div></form>

    @if (\App\Support\Access::canCreateProject(me()))
    <form method="POST" action="{{ route('projects.duplicate', $project) }}" class="erp-card mb-3"><div class="erp-card-body">
        @csrf
        <div class="fw-bold mb-1">Salin sebagai proyek baru / template</div><div class="small text-muted mb-2">Menyalin kolom, aturan, otomasi, label, field kustom, dan anggota — tanpa tugas.</div>
        <div class="row g-2"><div class="col-md-5"><input name="name" class="form-control form-control-sm" placeholder="Nama proyek baru" required maxlength="120"></div><div class="col-md-3"><input name="key" class="form-control form-control-sm text-uppercase" placeholder="Kode (opsional)" maxlength="10"></div><div class="col-md-2"><button class="btn btn-light btn-sm">Salin</button></div></div>
    </div></form>
    @endif
    @if (me()->isAdmin())
    <form method="POST" action="{{ route('projects.destroy', $project) }}" class="erp-card border-danger-subtle" data-confirm="Hapus proyek {{ $project->name }} beserta SELURUH tugasnya secara permanen? Tindakan ini tidak bisa dibatalkan." data-confirm-ok="Ya, hapus permanen"><div class="erp-card-body d-flex align-items-center gap-3">
        @csrf @method('DELETE')<div class="flex-grow-1"><div class="fw-bold text-danger">Hapus proyek</div><div class="small text-muted">Menghapus proyek dan semua datanya. Untuk menyembunyikan saja, ubah status menjadi Arsip.</div></div><button class="btn btn-outline-danger btn-sm">Hapus proyek</button>
    </div></form>
    @endif
</div>

<div class="tab-pane fade" id="set-anggota">
    <div class="erp-card"><div class="erp-card-body">
        <table class="table table-modern align-middle"><thead><tr><th>Anggota</th><th>Level Portal</th><th style="width:200px">Peran di proyek</th><th></th></tr></thead><tbody>
        @foreach ($project->members as $m)
            <tr><td><span class="avatar me-2" style="background:{{ $m->user->color() }}">{{ $m->user->initials() }}</span>{{ $m->user->name }}<div class="small text-muted ms-4 ps-2">{{ $m->user->email }}</div></td>
                <td class="small text-muted">{{ config('sso.roles.'.$m->user->role.'.0', $m->user->role) }}</td>
                <td><form method="POST" action="{{ route('members.update', $m) }}" data-ajax data-after="reload">@csrf @method('PUT')<select name="role" class="form-select form-select-sm" data-submit-on-change {{ $dis }}>@foreach (config('devflow.project_roles') as $k => $l)<option value="{{ $k }}" @selected($m->role === $k)>{{ $l }}</option>@endforeach</select></form></td>
                <td class="text-end">@if ($canManage)<form method="POST" action="{{ route('members.destroy', $m) }}" data-ajax data-after="reload" data-confirm="Keluarkan {{ $m->user->name }}? Tugasnya menjadi belum ditugaskan." data-confirm-ok="Ya, keluarkan">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-person-dash"></i></button></form>@endif</td></tr>
        @endforeach</tbody></table>
        @if ($canManage)
        <form method="POST" action="{{ route('members.store', $project) }}" class="row g-2 mt-1" data-ajax data-after="reload">@csrf
            <div class="col-md-5"><select name="user_id" class="form-select form-select-sm" required><option value="">Tambah anggota…</option>@foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }} ({{ config('sso.roles.'.$u->role.'.0', $u->role) }})</option>@endforeach</select></div>
            <div class="col-md-3"><select name="role" class="form-select form-select-sm">@foreach (config('devflow.project_roles') as $k => $l)<option value="{{ $k }}" @selected($k === 'dev')>{{ $l }}</option>@endforeach</select></div>
            <div class="col-md-2"><button class="btn btn-primary btn-sm btn-primary-rounded w-100">Tambah</button></div>
        </form>
        <div class="small text-muted mt-2">Pengguna baru muncul di daftar setelah pertama kali membuka DevFlow lewat Portal.</div>
        @endif
        <div class="small text-muted mt-3"><b>Peran:</b> Owner/Lead = kelola pengaturan, alur kerja, sprint, dan anggota · Developer/QA = buat dan ubah tugas · Pengamat = hanya lihat.</div>
    </div></div>
</div>

<div class="tab-pane fade" id="set-alur">
    <div class="erp-card mb-3"><div class="erp-card-body">
        <div class="fw-bold mb-1">Kolom alur kerja</div>
        <div class="small text-muted mb-3">Kolom menentukan status tugas. <b>Progres%</b> adalah progres bawaan tugas di kolom itu. <b>Kategori Selesai</b> = tugas dianggap selesai. Aturan opsional membatasi perpindahan ke kolom tersebut.</div>
        <div id="colList" data-reorder="{{ route('columns.reorder', $project) }}">
        @foreach ($columns as $c)
            <form method="POST" action="{{ route('columns.update', $c) }}" class="col-row" data-ajax data-after="reload" data-col="{{ $c->id }}">@csrf @method('PUT')
                <span class="grip text-muted" title="Tarik untuk mengurutkan"><i class="bi bi-grip-vertical"></i></span>
                <input type="color" name="color" value="{{ $c->color }}" class="form-control form-control-color form-control-sm" style="width:40px" {{ $dis }}>
                <input name="name" value="{{ $c->name }}" class="form-control form-control-sm" style="max-width:170px" maxlength="60" required {{ $dis }}>
                <select name="category" class="form-select form-select-sm" style="max-width:130px" {{ $dis }}>@foreach (config('devflow.categories') as $k => $l)<option value="{{ $k }}" @selected($c->category === $k)>{{ $l }}</option>@endforeach</select>
                <div class="input-group input-group-sm" style="max-width:100px" title="Progres%"><input type="number" name="progress" min="0" max="100" value="{{ $c->progress }}" class="form-control" {{ $dis }}><span class="input-group-text">%</span></div>
                <input type="number" name="wip_limit" min="1" max="999" value="{{ $c->wip_limit }}" class="form-control form-control-sm" style="max-width:80px" placeholder="WIP" title="Batas WIP (kosong = bebas)" {{ $dis }}>
                <div class="d-flex flex-wrap gap-2 small">
                    <label class="form-check mb-0"><input type="checkbox" class="form-check-input" name="require_assignee" value="1" @checked($c->require_assignee) {{ $dis }}> wajib assignee</label>
                    <label class="form-check mb-0"><input type="checkbox" class="form-check-input" name="require_checklist" value="1" @checked($c->require_checklist) {{ $dis }}> checklist selesai</label>
                    <label class="form-check mb-0"><input type="checkbox" class="form-check-input" name="lead_only" value="1" @checked($c->lead_only) {{ $dis }}> hanya Lead</label>
                </div>
                <span class="small text-muted ms-auto">{{ $taskCounts[$c->id] ?? 0 }} tugas</span>
                @if ($canManage)<button class="btn btn-light btn-sm" title="Simpan"><i class="bi bi-check2"></i></button>
                    <button type="button" class="btn btn-light btn-sm text-danger" data-del-col="{{ route('columns.destroy', $c) }}" data-count="{{ $taskCounts[$c->id] ?? 0 }}" data-name="{{ $c->name }}" title="Hapus"><i class="bi bi-trash"></i></button>@endif
            </form>
        @endforeach
        </div>
        @if ($canManage)
        <form method="POST" action="{{ route('columns.store', $project) }}" class="col-row mt-2 border-top pt-3" data-ajax data-after="reload">@csrf
            <span class="text-muted"><i class="bi bi-plus-lg"></i></span>
            <input type="color" name="color" value="#64748b" class="form-control form-control-color form-control-sm" style="width:40px">
            <input name="name" class="form-control form-control-sm" style="max-width:170px" placeholder="Nama kolom baru" maxlength="60" required>
            <select name="category" class="form-select form-select-sm" style="max-width:130px">@foreach (config('devflow.categories') as $k => $l)<option value="{{ $k }}" @selected($k === 'doing')>{{ $l }}</option>@endforeach</select>
            <div class="input-group input-group-sm" style="max-width:100px"><input type="number" name="progress" min="0" max="100" value="50" class="form-control"><span class="input-group-text">%</span></div>
            <input type="number" name="wip_limit" min="1" class="form-control form-control-sm" style="max-width:80px" placeholder="WIP">
            <button class="btn btn-primary btn-sm btn-primary-rounded">Tambah kolom</button>
        </form>
        @endif
    </div></div>
</div>

<div class="tab-pane fade" id="set-otomasi">
    <div class="erp-card"><div class="erp-card-body">
        <div class="fw-bold mb-1">Otomasi "Jika … maka …"</div>
        <div class="small text-muted mb-3">Aturan berjalan otomatis saat tugas berubah. Contoh: jika semua subtask selesai → pindahkan induk ke Review; jika melewati due date → naikkan prioritas dan beri tahu Lead.</div>
        @forelse ($automations as $a)
            @php($colName = fn ($id) => $columns->firstWhere('id', (int) $id)?->name ?? '?')
            <div class="d-flex align-items-center gap-2 py-2 border-bottom">
                <form method="POST" action="{{ route('automations.toggle', $a) }}" data-ajax data-after="reload">@csrf @method('PUT')<div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" role="switch" data-submit-on-change @checked($a->active) {{ $dis }} aria-label="Aktif"></div></form>
                <div class="flex-grow-1"><div class="fw-semibold">{{ $a->name }}</div>
                    <div class="small text-muted">JIKA {{ config('devflow.triggers.'.$a->trigger) }}@if ($a->trigger === 'moved_to') <b>{{ $colName($a->trigger_value) }}</b>@endif → {{ config('devflow.actions.'.$a->action) }}
                        @if ($a->action === 'move_to') <b>{{ $colName($a->action_value) }}</b>@elseif ($a->action === 'set_priority') <b>{{ config('devflow.priorities.'.$a->action_value.'.0') }}</b>@elseif ($a->action === 'add_label') <b>{{ $project->labels->firstWhere('id', (int) $a->action_value)?->name }}</b>@elseif ($a->action === 'assign') <b>{{ $project->members->firstWhere('user_id', (int) $a->action_value)?->user->name }}</b>@endif</div></div>
                @if ($canManage)<form method="POST" action="{{ route('automations.destroy', $a) }}" data-ajax data-after="reload" data-confirm="Hapus aturan {{ $a->name }}?">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>@endif
            </div>
        @empty<div class="text-muted small">Belum ada aturan.</div>@endforelse
        @if ($canManage)
        <form method="POST" action="{{ route('automations.store', $project) }}" class="row g-2 mt-3" data-ajax data-after="reload" id="autoForm">@csrf
            <div class="col-12"><input name="name" class="form-control form-control-sm" placeholder="Nama aturan, mis. 'Subtask beres → Review'" required maxlength="120"></div>
            <div class="col-md-3"><select name="trigger" class="form-select form-select-sm" id="autoTrigger">@foreach (config('devflow.triggers') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="trigger_value" class="form-select form-select-sm" id="autoTriggerVal"><option value="">— kolom —</option>@foreach ($columns as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="action" class="form-select form-select-sm" id="autoAction">@foreach (config('devflow.actions') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="action_value" class="form-select form-select-sm" id="autoActionVal">
                <optgroup label="Kolom" data-for="move_to">@foreach ($columns as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</optgroup>
                <optgroup label="Prioritas" data-for="set_priority">@foreach (config('devflow.priorities') as $k => $m)<option value="{{ $k }}">{{ $m[0] }}</option>@endforeach</optgroup>
                <optgroup label="Label" data-for="add_label">@foreach ($project->labels as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</optgroup>
                <optgroup label="Anggota" data-for="assign">@foreach ($project->members as $m)<option value="{{ $m->user_id }}">{{ $m->user->name }}</option>@endforeach</optgroup>
            </select></div>
            <div class="col-12"><button class="btn btn-primary btn-sm btn-primary-rounded">Tambah aturan</button></div>
        </form>
        @endif
    </div></div>
</div>

<div class="tab-pane fade" id="set-label">
    <div class="row g-3">
        <div class="col-lg-6"><div class="erp-card h-100"><div class="erp-card-body">
            <div class="fw-bold mb-2">Label</div>
            <div class="d-flex flex-wrap gap-2 mb-3">@forelse ($project->labels as $l)
                <span class="tag" style="background:{{ $l->color }}22;color:{{ $l->color }}">{{ $l->name }}@if ($canManage)<form class="d-inline" method="POST" action="{{ route('labels.destroy', $l) }}" data-ajax data-after="reload" data-confirm="Hapus label {{ $l->name }}?">@csrf @method('DELETE')<button class="btn p-0 ms-1" style="color:inherit" aria-label="Hapus"><i class="bi bi-x"></i></button></form>@endif</span>@empty<span class="small text-muted">Belum ada label.</span>@endforelse</div>
            @if ($canManage)<form method="POST" action="{{ route('labels.store', $project) }}" class="d-flex gap-2" data-ajax data-after="reload">@csrf<input type="color" name="color" value="#2563eb" class="form-control form-control-color form-control-sm"><input name="name" class="form-control form-control-sm" placeholder="Nama label" maxlength="40" required><button class="btn btn-primary btn-sm btn-primary-rounded">Tambah</button></form>@endif
        </div></div></div>
        <div class="col-lg-6"><div class="erp-card h-100"><div class="erp-card-body">
            <div class="fw-bold mb-2">Field kustom</div>
            @forelse ($project->customFields as $f)<div class="d-flex align-items-center py-1 border-bottom"><span class="flex-grow-1">{{ $f->name }} <span class="badge badge-soft-secondary">{{ ['text' => 'teks', 'number' => 'angka', 'date' => 'tanggal', 'select' => 'pilihan'][$f->type] }}</span>@if ($f->options)<span class="small text-muted">{{ implode(', ', $f->options) }}</span>@endif</span>
                @if ($canManage)<form method="POST" action="{{ route('fields.destroy', $f) }}" data-ajax data-after="reload" data-confirm="Hapus field {{ $f->name }} beserta nilainya?">@csrf @method('DELETE')<button class="btn btn-sm p-0 text-danger"><i class="bi bi-trash"></i></button></form>@endif</div>@empty<div class="small text-muted mb-2">Belum ada field.</div>@endforelse
            @if ($canManage)<form method="POST" action="{{ route('fields.store', $project) }}" class="row g-2 mt-2" data-ajax data-after="reload">@csrf
                <div class="col-5"><input name="name" class="form-control form-control-sm" placeholder="Nama field" maxlength="60" required></div>
                <div class="col-3"><select name="type" class="form-select form-select-sm" id="fieldType">@foreach (['text' => 'Teks', 'number' => 'Angka', 'date' => 'Tanggal', 'select' => 'Pilihan'] as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                <div class="col-4"><button class="btn btn-primary btn-sm btn-primary-rounded w-100">Tambah</button></div>
                <div class="col-12 d-none" id="fieldOptions"><input name="options" class="form-control form-control-sm" placeholder="Opsi dipisah koma: Kecil, Sedang, Besar" maxlength="500"></div></form>@endif
        </div></div></div>
    </div>
</div>
</div>

<div class="modal fade" id="delColModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="POST" data-ajax data-after="reload" id="delColForm" style="border-radius:16px">@csrf @method('DELETE')
    <div class="modal-header"><h5 class="modal-title">Hapus kolom <span id="delColName"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div id="delColMove" class="d-none"><p>Kolom ini berisi <b id="delColCount"></b> tugas. Pindahkan ke:</p><select name="move_to" class="form-select">@foreach ($columns as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div><div id="delColEmpty" class="d-none">Kolom kosong akan dihapus.</div></div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-danger">Hapus kolom</button></div></form></div></div>
@endsection
