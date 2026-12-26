@extends('layouts.app')
@section('title', 'Notifikasi')
@section('back-url', route('dashboard.index'))
@section('breadcrumb')<li class="breadcrumb-item active">Notifikasi</li>@endsection

@section('content')
<div class="row g-3"><div class="col-lg-8">
    <div class="erp-card"><div class="erp-card-body">
        <div class="d-flex align-items-center mb-2"><div class="fw-bold">Notifikasi</div>
            <form class="ms-auto" method="POST" action="{{ route('notifications.read') }}" data-ajax data-after="reload">@csrf<button class="btn btn-light btn-sm"><i class="bi bi-check2-all me-1"></i>Tandai semua dibaca</button></form></div>
        @forelse ($items as $n)
            <a href="{{ route('notifications.open', $n) }}" class="notif-item {{ $n->read_at ? '' : 'unread' }}">
                <i class="bi {{ ['assigned' => 'bi-person-check', 'mention' => 'bi-at', 'comment' => 'bi-chat', 'blocked' => 'bi-slash-circle', 'blocker' => 'bi-exclamation-triangle', 'moved' => 'bi-arrow-right-circle', 'member' => 'bi-person-plus', 'automation' => 'bi-lightning-charge'][$n->type] ?? 'bi-bell' }}"></i>
                <div class="flex-grow-1 min-w-0"><div class="fw-semibold text-truncate">{{ $n->title }}</div>@if ($n->body)<div class="small text-muted text-truncate">{{ $n->body }}</div>@endif</div>
                <div class="small text-muted text-nowrap">{{ rel($n->created_at) }}</div>
            </a>
        @empty<div class="text-center text-muted py-5"><i class="bi bi-bell-slash fs-1 d-block mb-2"></i>Belum ada notifikasi.</div>@endforelse
        {{ $items->links() }}
    </div></div>
</div>
<div class="col-lg-4"><form class="erp-card" method="POST" action="{{ route('notifications.settings') }}" data-ajax data-after="reload"><div class="erp-card-body">
    @csrf @method('PUT')
    <div class="fw-bold mb-2">Email notifikasi</div>
    @foreach (['instant' => ['Langsung', 'Email dikirim saat ada pembaruan.'], 'daily' => ['Ringkasan harian', 'Satu email berisi semua pembaruan tiap pagi.'], 'off' => ['Matikan', 'Tidak ada notifikasi sama sekali (termasuk di sini).']] as $k => [$l, $d])
        <div class="form-check mb-2"><input class="form-check-input" type="radio" name="notify_mode" value="{{ $k }}" id="nm{{ $k }}" @checked($mode === $k)><label class="form-check-label" for="nm{{ $k }}"><b>{{ $l }}</b><div class="small text-muted">{{ $d }}</div></label></div>
    @endforeach
    <button class="btn btn-primary btn-primary-rounded btn-sm mt-2">Simpan</button>
</div></form></div></div>
@endsection
