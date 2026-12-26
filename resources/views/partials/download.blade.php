{{-- Tombol Unduh (Excel / PDF). Pakai: @include('partials.download', ['xlsx' => url, 'pdf' => url]) --}}
<div class="dropdown d-inline-block">
    <button class="btn btn-light btn-sm btn-action-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-download me-1"></i>Unduh</button>
    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
        <li><a class="dropdown-item" href="{{ $xlsx }}" data-no-loading><i class="bi bi-file-earmark-excel text-success me-2"></i>Excel (.xlsx)</a></li>
        <li><a class="dropdown-item" href="{{ $pdf }}" data-no-loading><i class="bi bi-file-earmark-pdf text-danger me-2"></i>PDF</a></li>
    </ul>
</div>
