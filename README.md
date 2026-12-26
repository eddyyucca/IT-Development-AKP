# DevFlow

Manajemen proyek untuk tim development: **Kanban + Agile (Scrum/Hybrid)**, progres otomatis, dashboard, dan laporan PDF/Excel.
Modul AKPSatu (Laravel 12, login lewat Portal/SSO, tampilan sama dengan HRIS: tombol Kembali dan layar memuat).

## Fitur

- **Proyek fleksibel**: metode Kanban/Scrum/Hybrid yang bisa diganti kapan saja; template alur (Kanban, Scrum, Bug triage, Release/QA, Kosong); wizard 3 langkah; salin proyek sebagai template; impor tugas CSV.
- **Alur kerja dinamis**: kolom bisa ditambah/diubah/diurutkan (tarik), batas WIP, progres% per kolom, aturan transisi (wajib assignee, checklist harus selesai, hanya Lead), otomasi "Jika … maka …" (pindahkan, ubah prioritas, label, tugaskan, notifikasi), label, field kustom.
- **Progres otomatis**: dihitung dari kolom + checklist + subtask, tertimbang story point/jam/jumlah tugas; epic, sprint, dan proyek ikut berubah saat kartu dipindah.
- **Papan Kanban** (drag-drop, swimlane per orang/epic, filter + filter tersimpan, tambah cepat `Perbaiki login @budi !tinggi #bug besok 3sp`, edit di tempat lewat panel samping, Urungkan), **Daftar**, **Backlog & Sprint**, **Timeline**, **Kalender**, **Standup harian**.
- **Agile**: backlog, sprint (mulai/tutup, carry-over), burndown, velocity, epic, retrospektif.
- **Kolaborasi**: komentar + @mention, lampiran, checklist, subtask, log waktu, riwayat status per tugas, notifikasi (langsung/harian/mati; email lewat AKP Mail).
- **Dashboard**: Beranda "Pekerjaan saya" + ringkasan lintas proyek; ikhtisar per proyek (burndown, tren, cumulative flow, waktu per kolom, cycle/lead time, beban kerja, mandek/terlambat).
- **Laporan (PDF & Excel)**: Portofolio, Proyek, Sprint, Produktivitas, Terlambat & Blocked, Timesheet, Bug.
- **Delegasi**: limpahkan tugas ke anggota lain dengan pesan; penerima dan pemegang lama diberi tahu; terlacak di Beranda.
- **Pintasan**: `Ctrl/⌘+K` cari, `N` tugas baru, `/` cari di halaman, `?` bantuan.

## Dokumentasi untuk developer

Di aplikasi: menu **Dokumentasi** (`/dokumentasi`): panduan cepat, port & link, daftar endpoint beserta parameter dan hasil, dan teknologi. Versi Markdown: [docs/API.md](docs/API.md) (dibuat dengan `php artisan devflow:docs`; tes gagal bila tertinggal dari route).

## Hak akses

| Level Portal | Hak |
|---|---|
| `admin` | semua proyek, buat/hapus proyek, semua pengaturan |
| `manager` | melihat semua proyek, membuat proyek, kelola proyek, unduh laporan |
| `member` | bekerja di proyek tempat ia menjadi anggota |
| `viewer` | hanya melihat proyek tempat ia menjadi anggota |

Peran di proyek (terpisah dari level Portal): `owner`/`lead` kelola pengaturan, alur, sprint, anggota; `dev`/`qa` membuat dan mengubah tugas; `viewer` hanya lihat. Pengguna non-anggota mendapat 404 (keberadaan proyek tidak bocor).

## Menjalankan (lokal)

```
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate
php artisan devflow:demo              # opsional: 6 proyek contoh (Scrum, Bug triage, Release berbasis jam, Kanban, arsip) dengan sprint, velocity, bug, waktu, komentar, delegasi, riwayat
php artisan serve --port=8024
```

- Masuk tanpa Portal (hanya lokal, `DEVFLOW_LOCAL_LOGIN=true`): http://localhost:8024/dev-login?role=admin (atau `manager`, `member`, `viewer`; tambah `&as=nama` untuk beberapa pengguna uji)
- Tes: `php artisan test`
- Penjadwal (snapshot harian, otomasi terlambat, ringkasan email): `php artisan schedule:work` atau `php artisan devflow:daily`

## Menghubungkan ke Portal AKPSatu

1. Portal → Admin → Modul → tambah modul: kode **`devflow`**, nama DevFlow, URL aplikasi.
2. Salin rahasia SSO dari Integrasi modul ke `PORTAL_SSO_SECRET`.
3. Portal → Modul → Atur → **Deteksi level** (membaca `admin`, `manager`, `member`, `viewer` dari `config/sso.php`), lalu beri akses pengguna.
4. `php artisan portal-sso:check`

Pengguna muncul di daftar anggota proyek setelah pertama kali membuka DevFlow.

## Deploy (Portainer + GitHub)

Lihat [deploy/README.md](deploy/README.md).
