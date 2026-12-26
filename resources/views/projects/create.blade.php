@extends('layouts.app')
@section('title', 'Proyek baru')
@section('back-url', route('projects.index'))
@section('breadcrumb')<li class="breadcrumb-item"><a href="{{ route('projects.index') }}">Proyek</a></li><li class="breadcrumb-item active">Baru</li>@endsection

@section('content')
<form method="POST" action="{{ route('projects.store') }}" id="wizard" class="erp-card" style="max-width:920px"><div class="erp-card-body">
    @csrf
    <div class="steps mb-4">
        @foreach (['Dasar proyek', 'Alur kerja', 'Tim'] as $i => $label)
            <div class="step {{ $i === 0 ? 'current' : '' }}" data-step-ind="{{ $i + 1 }}"><span class="dot">{{ $i + 1 }}</span><div><div class="t">{{ $label }}</div></div></div>
        @endforeach
    </div>

    <div data-step="1">
        <div class="row g-3">
            <div class="col-md-8"><label class="form-label req">Nama proyek</label><input name="name" class="form-control" required maxlength="120" value="{{ old('name') }}" autofocus></div>
            <div class="col-md-4"><label class="form-label">Kode <span class="text-muted small">(otomatis bila kosong)</span></label><input name="key" class="form-control text-uppercase" maxlength="10" value="{{ old('key') }}" placeholder="WEB"></div>
            <div class="col-12"><label class="form-label">Deskripsi / tujuan</label><textarea name="description" rows="3" class="form-control" maxlength="5000">{{ old('description') }}</textarea></div>
            <div class="col-md-3"><label class="form-label">Mulai</label><input type="date" name="start_date" class="form-control" value="{{ old('start_date') }}"></div>
            <div class="col-md-3"><label class="form-label">Target selesai</label><input type="date" name="due_date" class="form-control" value="{{ old('due_date') }}"></div>
            <div class="col-md-3"><label class="form-label">Warna</label><input type="color" name="color" class="form-control form-control-color w-100" value="{{ old('color', '#2563eb') }}"></div>
            <div class="col-md-3"><label class="form-label">Progres dihitung dari</label><select name="progress_basis" class="form-select">@foreach (config('devflow.bases') as $k => $l)<option value="{{ $k }}" @selected(old('progress_basis', 'points') === $k)>{{ $l }}</option>@endforeach</select></div>
        </div>
    </div>

    <div data-step="2" class="d-none">
        <p class="text-muted">Pilih template alur kerja. Semuanya bisa diubah kapan saja di Pengaturan: tambah/ganti nama/urutkan kolom, batas WIP, dan aturan.</p>
        <div class="row g-3">
            @foreach ($templates as $k => $t)
                <div class="col-md-6"><label class="tpl-card d-block h-100"><input type="radio" name="template" value="{{ $k }}" class="d-none" data-method="{{ $t[2] }}" @checked(old('template', 'kanban') === $k)>
                    <div class="tpl-body"><div class="fw-bold">{{ $t[0] }}</div><div class="small text-muted mb-2">{{ $t[1] }}</div>
                        <div class="d-flex flex-wrap gap-1">@foreach ($t[3] as $c)<span class="tag" style="background:{{ $c[3] }}22;color:{{ $c[3] }}">{{ $c[0] }}</span>@endforeach</div></div></label></div>
            @endforeach
        </div>
        <div class="row g-3 mt-1"><div class="col-md-5"><label class="form-label">Metode kerja</label><select name="method" class="form-select" id="methodSel">
            <option value="">Ikuti template</option>@foreach (config('devflow.methods') as $k => $l)<option value="{{ $k }}" @selected(old('method') === $k)>{{ $l }}</option>@endforeach</select>
            <div class="form-text">Scrum/Hybrid mengaktifkan sprint dan backlog; Kanban murni tanpa sprint.</div></div></div>
    </div>

    <div data-step="3" class="d-none">
        <p class="text-muted">Anda menjadi <b>Owner</b>. Pilih anggota awal (bisa ditambah nanti). Pengguna muncul di sini setelah pernah membuka DevFlow.</p>
        <input type="search" class="form-control form-control-sm mb-2" placeholder="Cari nama…" id="memberSearch">
        <div class="member-pick">
            @forelse ($users as $u)
                <label class="member-item"><input type="checkbox" name="members[]" value="{{ $u->id }}" class="form-check-input mt-0" @checked(in_array($u->id, old('members', [])))>
                    <span class="avatar" style="background:{{ $u->color() }}">{{ $u->initials() }}</span><span class="flex-grow-1" data-name>{{ $u->name }}</span><span class="small text-muted">{{ config('sso.roles.'.$u->role.'.0', $u->role) }}</span></label>
            @empty<div class="text-muted small p-3">Belum ada pengguna lain. Anda bisa menambahkan anggota nanti.</div>@endforelse
        </div>
    </div>

    <div class="d-flex justify-content-between mt-4 pt-3 border-top">
        <button type="button" class="btn btn-light" id="wizPrev" disabled><i class="bi bi-arrow-left me-1"></i>Sebelumnya</button>
        <div><button type="button" class="btn btn-primary btn-primary-rounded" id="wizNext">Lanjut<i class="bi bi-arrow-right ms-1"></i></button>
            <button class="btn btn-success d-none" id="wizDone"><i class="bi bi-check2 me-1"></i>Buat proyek</button></div>
    </div>
</div></form>
@endsection
