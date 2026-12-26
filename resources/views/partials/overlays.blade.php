{{-- Elemen global DevFlow: toast, palet perintah (Ctrl/⌘+K), panel tugas (geser dari kanan), bantuan pintasan. --}}
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toasts" style="z-index:2000"></div>

<div class="modal fade" id="paletteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" style="max-width:560px">
        <div class="modal-content" style="border-radius:16px">
            <div class="p-3 border-bottom"><div class="input-group"><span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span>
                <input type="search" id="paletteInput" class="form-control border-start-0" placeholder="Cari proyek, kode tugas (WEB-12), atau judul…" autocomplete="off"></div></div>
            <div class="list-group list-group-flush" id="paletteList"></div>
            <div class="px-3 py-2 small text-muted border-top">↑↓ pilih · Enter buka · Esc tutup</div>
        </div>
    </div>
</div>

<div class="offcanvas offcanvas-end task-panel" tabindex="-1" id="taskPanel" aria-labelledby="taskPanelTitle" style="--bs-offcanvas-width:min(720px,100vw)">
    <div class="offcanvas-header border-bottom py-2">
        <div class="fw-semibold" id="taskPanelTitle">Detail tugas</div>
        <div class="ms-auto d-flex gap-2 align-items-center">
            <a href="#" id="taskPanelOpen" class="btn btn-light btn-sm" title="Buka sebagai halaman penuh"><i class="bi bi-arrows-angle-expand"></i></a>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>
    </div>
    <div class="offcanvas-body p-0" id="taskPanelBody"></div>
</div>

<div class="modal fade" id="shortcutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:16px">
        <div class="modal-header"><h5 class="modal-title">Pintasan keyboard</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><table class="table table-sm mb-0">
            @foreach ([['Ctrl/⌘ + K', 'Cari proyek atau tugas'], ['N', 'Tambah tugas cepat (di papan/daftar)'], ['/', 'Fokus ke pencarian halaman'], ['G lalu B', 'Ke papan proyek'], ['G lalu H', 'Ke beranda'], ['?', 'Tampilkan bantuan ini'], ['Esc', 'Tutup panel/dialog']] as [$k, $d])
                <tr><td style="width:40%"><kbd>{{ $k }}</kbd></td><td>{{ $d }}</td></tr>
            @endforeach
        </table>
        <div class="mt-3 small text-muted"><b>Tambah cepat:</b> <code>Perbaiki login @budi !tinggi #bug besok 3sp</code> → assignee, prioritas, tipe, due date, dan poin terisi otomatis.</div></div>
    </div></div>
</div>
