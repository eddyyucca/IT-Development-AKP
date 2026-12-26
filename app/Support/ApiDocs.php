<?php

namespace App\Support;

/**
 * Sumber tunggal dokumentasi endpoint DevFlow. Dipakai oleh halaman /dokumentasi dan `php artisan devflow:docs` (docs/API.md).
 * Tes `DocsTest` memastikan setiap route bernama ada di sini (dan sebaliknya), jadi dokumentasi tidak bisa tertinggal.
 *
 * Akses: login = pengguna Portal mana pun · lihat = anggota proyek (atau Manajer/Admin) · ubah = Owner/Lead/Dev/QA, bukan viewer Portal ·
 *        kelola = Owner/Lead (atau Manajer/Admin) · manajer = level Portal manager/admin · admin = level Portal admin.
 */
final class ApiDocs
{
    public const AUTH = [
        'Autentikasi' => 'Sesi Portal (SSO). Login lewat Portal, lalu browser membawa cookie sesi `akp_devflow_session`. Tidak ada API-key/token; ini API internal untuk UI, bukan API publik.',
        'CSRF' => 'Semua POST/PUT/DELETE wajib header `X-CSRF-TOKEN` (isi dari `<meta name="csrf-token">`) atau field `_token`.',
        'Format' => 'Kirim `Accept: application/json` (dan `X-Requested-With: XMLHttpRequest`) agar balasan berupa JSON. Body boleh form-urlencoded, multipart, atau JSON.',
        'Sukses' => '`200 {"ok": true, "message": "...", "redirect": "url|null", ...data}`',
        'Gagal validasi' => '`422 {"ok": false, "message": "pesan pertama"}` untuk aturan bisnis; validasi Laravel standar memberi `422 {"message", "errors": {field: [..]}}`',
        'Kode lain' => '`401/302` belum login · `403` login tetapi hak tidak cukup · `404` proyek/tugas tidak ada ATAU Anda bukan anggotanya (keberadaan proyek disembunyikan) · `419` CSRF kedaluwarsa',
    ];

    public const CURL = <<<'TXT'
# 1) Salin cookie sesi dari browser yang sudah login (DevTools > Application > Cookies) dan CSRF dari <meta name="csrf-token">
curl -X POST https://devflow.akp.co.id/tugas/42/pindah \
  -H "Cookie: akp_devflow_session=...; XSRF-TOKEN=..." \
  -H "X-CSRF-TOKEN: <token>" -H "Accept: application/json" \
  -d "column_id=7"
# => {"ok":true,"message":"PORT-42 dipindah ke In Progress.","redirect":null,"warnings":[],"card":"<html>","task":{...},"project":{...}}
TXT;

    /** @return list<array{title: string, note: string, items: list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: string, 6: string}>}> */
    public static function groups(): array
    {
        // [metode, path, nama route, ringkasan, akses, parameter, hasil]
        $snap = 'JSON + `card` (HTML kartu), `task` {id, column_id, progress, key, title}, `project` {percent, done, count}';

        return [
            ['title' => 'Platform & integrasi Portal', 'note' => 'Tanpa login (dipakai Portal dan monitoring). Dari paket akp/portal-sso.', 'items' => [
                ['GET', '/up', '—', 'Cek kesehatan aplikasi (healthcheck Docker).', 'publik', '—', '200 jika hidup'],
                ['GET', '/sso/health', '—', 'Tes koneksi Portal: kode modul + apakah rahasia SSO terpasang. Dengan `?challenge=` membalas bukti HMAC.', 'publik', '`challenge` (opsional)', '`{package, app, configured, proof}`'],
                ['GET', '/sso/manifest', '—', 'Daftar level (admin/manager/member/viewer) yang dibaca Portal pada "Deteksi level".', 'publik', '`challenge` (opsional)', '`{package, app, roles:[{code,name,description}], proof}`'],
                ['GET', '/sso/callback', '—', 'Tujuan redirect setelah login Portal; memverifikasi token bertanda tangan lalu membuat sesi.', 'publik', '`token`', '302 ke halaman tujuan'],
                ['POST', '/sso/logout', '—', 'Keluar dan kembali ke Portal.', 'login', '—', '302'],
            ]],
            ['title' => 'Beranda, pencarian, notifikasi', 'note' => '', 'items' => [
                ['GET', '/', 'dashboard.index', 'Beranda: pekerjaan saya, delegasi, KPI dan chart lintas proyek, aktivitas.', 'login', '—', 'HTML'],
                ['GET', '/cari', 'search', 'Pencarian palet perintah (Ctrl+K): proyek + tugas yang boleh dilihat. Kode seperti `PORT-12` dikenali.', 'login', '`q` (maks 80 huruf)', '`{projects:[{label,url,icon}], tasks:[...]}`'],
                ['GET', '/dokumentasi', 'docs', 'Halaman dokumentasi ini (panduan, port & link, endpoint, teknologi).', 'login', '—', 'HTML'],
                ['GET', '/notifikasi', 'notifications.index', 'Daftar notifikasi saya.', 'login', '`page`', 'HTML'],
                ['GET', '/notifikasi/{notification}/buka', 'notifications.open', 'Tandai dibaca lalu buka tujuannya (hanya alamat internal).', 'login (milik sendiri)', '—', '302'],
                ['POST', '/notifikasi/baca-semua', 'notifications.read', 'Tandai semua dibaca.', 'login', '—', 'JSON ok'],
                ['PUT', '/notifikasi/pengaturan', 'notifications.settings', 'Mode notifikasi email.', 'login', '`notify_mode`: instant|daily|off', 'JSON ok'],
            ]],
            ['title' => 'Proyek', 'note' => '`{project}` = ID proyek.', 'items' => [
                ['GET', '/proyek', 'projects.index', 'Daftar proyek yang boleh dilihat.', 'login', '`q`, `status` (bawaan active)', 'HTML'],
                ['GET', '/proyek/baru', 'projects.create', 'Wizard buat proyek (3 langkah).', 'manajer', '—', 'HTML'],
                ['POST', '/proyek', 'projects.store', 'Buat proyek dari template alur.', 'manajer', '`name`*, `template`* (kanban|scrum|bug|release|custom), `progress_basis`* (points|hours|count), `key` (2–10 huruf/angka), `method`, `description`, `color` (#RRGGBB), `start_date`, `due_date`, `members[]` (user id)', '302/JSON, `redirect` ke papan'],
                ['GET', '/proyek/{project}', 'projects.show', 'Ikhtisar: KPI, burndown, tren, CFD, beban kerja, cycle/lead time.', 'lihat', '—', 'HTML'],
                ['PUT', '/proyek/{project}', 'projects.update', 'Ubah pengaturan umum.', 'kelola', '`name`*, `method`*, `progress_basis`*, `status`*, `color`*, `description`, `start_date`, `due_date`', 'JSON ok'],
                ['DELETE', '/proyek/{project}', 'projects.destroy', 'Hapus proyek beserta isinya (permanen).', 'admin', '—', '302 ke daftar (arsipkan lewat Pengaturan bila hanya ingin menyembunyikan)'],
                ['POST', '/proyek/{project}/salin', 'projects.duplicate', 'Salin struktur proyek (kolom, label, otomasi) tanpa tugas.', 'manajer + lihat', '`name`*, `key`', '302 ke pengaturan salinan'],
                ['GET', '/proyek/{project}/pengaturan', 'projects.settings', 'Pengaturan (umum, anggota, alur, otomasi, label & field).', 'lihat', '—', 'HTML'],
                ['POST', '/proyek/{project}/anggota', 'members.store', 'Tambah anggota.', 'kelola', '`user_id`*, `role`* (owner|lead|dev|qa|viewer)', 'JSON ok'],
                ['PUT', '/anggota/{member}', 'members.update', 'Ubah peran anggota (minimal satu Owner).', 'kelola', '`role`*', 'JSON ok'],
                ['DELETE', '/anggota/{member}', 'members.destroy', 'Keluarkan anggota; tugasnya jadi belum ditugaskan.', 'kelola', '—', 'JSON ok'],
            ]],
            ['title' => 'Tampilan kerja (papan, daftar, backlog, timeline, kalender, standup)', 'note' => 'Semua GET berisi HTML; filter lewat query string.', 'items' => [
                ['GET', '/proyek/{project}/papan', 'projects.board', 'Papan Kanban (drag-drop, swimlane).', 'lihat', '`q`, `assignee`, `priority`, `type`, `label`, `epic`, `sprint`, `overdue`, `blocked`, `mine`, `lane` (assignee|epic)', 'HTML'],
                ['GET', '/proyek/{project}/daftar', 'projects.list', 'Tabel tugas, bisa diurutkan.', 'lihat', 'filter sama + `sort` (number|title|status|assignee|priority|due_date|points), `dir` (asc|desc)', 'HTML'],
                ['GET', '/proyek/{project}/backlog', 'projects.backlog', 'Backlog dan sprint (tarik tugas antar sprint).', 'lihat', '—', 'HTML'],
                ['GET', '/proyek/{project}/timeline', 'projects.timeline', 'Gantt sederhana; epic mengikuti rentang tugas di dalamnya.', 'lihat', '—', 'HTML'],
                ['GET', '/proyek/{project}/kalender', 'projects.calendar', 'Kalender due date.', 'lihat', '`bulan` (YYYY-MM)', 'HTML'],
                ['GET', '/proyek/{project}/standup', 'projects.standup', 'Update harian tim (hari ini + 7 hari terakhir).', 'lihat', '—', 'HTML'],
                ['POST', '/proyek/{project}/standup', 'projects.standup.save', 'Simpan update harian saya (kemarin/hari ini/hambatan).', 'ubah', '`yesterday`, `today`, `blockers` (minimal satu)', 'JSON ok'],
            ]],
            ['title' => 'Tugas', 'note' => '`{task}` = ID tugas. Balasan yang mengubah kartu memuat snapshot: '.$snap.'.', 'items' => [
                ['GET', '/tugas/{task}', 'tasks.show', 'Detail tugas. AJAX → potongan HTML panel samping; biasa → halaman penuh.', 'lihat', '—', 'HTML'],
                ['POST', '/proyek/{project}/tugas', 'tasks.store', 'Buat tugas lengkap.', 'ubah', '`title`*, `description`, `type` (epic|story|task|bug|subtask), `priority` (urgent|high|medium|low), `column_id`, `parent_id`, `epic_id`, `assignee_id`, `sprint_id`, `story_points`, `estimate_hours`, `start_date`, `due_date`, `blocked`, `blocked_reason`, `labels[]`', 'JSON + `url` + snapshot'],
                ['POST', '/proyek/{project}/tugas/cepat', 'tasks.quick', 'Tambah cepat dari satu kalimat: `Judul @nama !tinggi #bug besok 3sp 2jam`.', 'ubah', '`text`*, `column_id`, `sprint_id`, `parent_id`, `epic_id`, `assignee_id`', 'JSON + `url` + snapshot'],
                ['PUT', '/tugas/{task}', 'tasks.update', 'Ubah sebagian kolom (edit di tempat). Kirim hanya field yang berubah.', 'ubah', 'field sama dengan buat tugas', 'JSON + snapshot'],
                ['POST', '/tugas/{task}/pindah', 'tasks.move', 'Pindah kolom (menegakkan aturan kolom: assignee/checklist/Lead-only; menolak ke Selesai bila blocked/subtask terbuka).', 'ubah', '`column_id`*, `index`, `assignee_id`', 'JSON + `warnings[]` (mis. batas WIP) + snapshot; 422 bila melanggar aturan'],
                ['POST', '/tugas/{task}/delegasi', 'tasks.delegate', 'Delegasikan: ganti assignee, catat pemberi + pesan, kabari penerima dan pemegang lama.', 'ubah', '`assignee_id`* (anggota non-viewer), `note` (maks 300)', 'JSON + snapshot; 422 bila penerima tak valid/sama'],
                ['DELETE', '/tugas/{task}', 'tasks.destroy', 'Hapus lunak (bisa dipulihkan).', 'ubah', '—', 'JSON + `undo` (URL pulihkan)'],
                ['POST', '/tugas/{id}/pulihkan', 'tasks.restore', 'Batalkan penghapusan.', 'ubah', '—', 'JSON ok'],
                ['POST', '/tugas/{task}/komentar', 'tasks.comment', 'Komentar; `@nama` memberi notifikasi.', 'ubah', '`body`* (maks 5000)', 'JSON + `comment.id`'],
                ['DELETE', '/komentar/{comment}', 'comments.destroy', 'Hapus komentar sendiri (Lead boleh semua).', 'ubah', '—', 'JSON ok'],
                ['POST', '/tugas/{task}/checklist', 'checklist.store', 'Tambah item checklist.', 'ubah', '`body`* (maks 250)', 'JSON + snapshot'],
                ['PUT', '/checklist/{item}', 'checklist.update', 'Centang/batal centang (ikut menghitung progres).', 'ubah', '—', 'JSON + snapshot'],
                ['DELETE', '/checklist/{item}', 'checklist.destroy', 'Hapus item.', 'ubah', '—', 'JSON + snapshot'],
                ['POST', '/tugas/{task}/waktu', 'time.store', 'Catat waktu kerja.', 'ubah', '`duration`* (`90`, `1.5j`, `1j30m`, `1:30`; maks 24 jam), `work_date` (≤ hari ini, ≤ 1 tahun lalu), `note`', 'JSON ok'],
                ['DELETE', '/waktu/{log}', 'time.destroy', 'Hapus catatan waktu.', 'ubah', '—', 'JSON ok'],
                ['POST', '/tugas/{task}/lampiran', 'attachments.store', 'Unggah lampiran (multipart). Ekstensi dibatasi daftar putih.', 'ubah', '`file`* (maks `max_upload_kb`)', 'JSON ok; 422 jenis tak diizinkan'],
                ['GET', '/lampiran/{attachment}', 'attachments.download', 'Unduh lampiran (privat, lewat pemeriksaan akses; `nosniff`).', 'lihat', '—', 'berkas'],
                ['DELETE', '/lampiran/{attachment}', 'attachments.destroy', 'Hapus lampiran.', 'ubah', '—', 'JSON ok'],
            ]],
            ['title' => 'Sprint & retrospektif', 'note' => 'Hanya proyek Scrum/Hybrid.', 'items' => [
                ['POST', '/proyek/{project}/sprint', 'sprints.store', 'Buat sprint.', 'kelola', '`name`*, `goal`, `start_date`, `end_date`', 'JSON ok'],
                ['GET', '/sprint/{sprint}', 'sprints.show', 'Detail sprint: burndown, velocity, retro.', 'lihat', '—', 'HTML'],
                ['PUT', '/sprint/{sprint}', 'sprints.update', 'Ubah sprint.', 'kelola', 'sama dengan buat', 'JSON ok'],
                ['POST', '/sprint/{sprint}/mulai', 'sprints.start', 'Mulai sprint (satu yang aktif per proyek).', 'kelola', '`start_date`, `end_date`', 'JSON + `redirect` ke papan'],
                ['POST', '/sprint/{sprint}/tutup', 'sprints.close', 'Tutup sprint; sisa tugas dibawa.', 'kelola', '`leftover`* (backlog|next)', 'JSON + `redirect`'],
                ['DELETE', '/sprint/{sprint}', 'sprints.destroy', 'Hapus; tugas kembali ke backlog.', 'kelola', '—', 'JSON + `redirect`'],
                ['POST', '/proyek/{project}/sprint/pindah', 'sprints.assign', 'Pindahkan banyak tugas ke sprint/backlog.', 'ubah', '`task_ids[]`* (maks 200), `sprint_id` (kosong = backlog)', 'JSON ok'],
                ['POST', '/sprint/{sprint}/retro', 'retros.store', 'Tambah catatan retrospektif.', 'ubah', '`kind`* (good|improve|action), `body`* (maks 500)', 'JSON ok'],
                ['DELETE', '/retro/{retro}', 'retros.destroy', 'Hapus catatan.', 'ubah', '—', 'JSON ok'],
            ]],
            ['title' => 'Alur kerja dinamis: kolom, otomasi, label, field, filter', 'note' => 'Inilah yang membuat proses bisa disesuaikan per proyek.', 'items' => [
                ['POST', '/proyek/{project}/kolom', 'columns.store', 'Tambah kolom.', 'kelola', '`name`*, `category`* (todo|doing|done), `progress`* (0–100), `color`* (#RRGGBB), `wip_limit` (1–999), `require_assignee`, `require_checklist`, `lead_only`', 'JSON ok'],
                ['PUT', '/kolom/{column}', 'columns.update', 'Ubah kolom/aturannya.', 'kelola', 'sama', 'JSON ok; 422 bila menghapus kolom Selesai terakhir'],
                ['POST', '/proyek/{project}/kolom/urut', 'columns.reorder', 'Simpan urutan kolom (drag).', 'kelola', '`order[]`* (id kolom)', 'JSON ok'],
                ['DELETE', '/kolom/{column}', 'columns.destroy', 'Hapus kolom; bila berisi tugas wajib pilih tujuan.', 'kelola', '`move_to`', 'JSON ok'],
                ['POST', '/proyek/{project}/otomasi', 'automations.store', 'Tambah aturan "Jika … maka …".', 'kelola', '`name`*, `trigger`* (moved_to|subtasks_done|overdue|blocked), `trigger_value`, `action`* (move_to|set_priority|add_label|assign|notify_lead|notify_assignee), `action_value`', 'JSON ok'],
                ['PUT', '/otomasi/{rule}', 'automations.toggle', 'Aktif/nonaktifkan aturan.', 'kelola', '—', 'JSON ok'],
                ['DELETE', '/otomasi/{rule}', 'automations.destroy', 'Hapus aturan.', 'kelola', '—', 'JSON ok'],
                ['POST', '/proyek/{project}/label', 'labels.store', 'Tambah label.', 'kelola', '`name`* (unik per proyek), `color`* (#RRGGBB)', 'JSON ok'],
                ['DELETE', '/label/{label}', 'labels.destroy', 'Hapus label.', 'kelola', '—', 'JSON ok'],
                ['POST', '/proyek/{project}/bidang', 'fields.store', 'Tambah field kustom.', 'kelola', '`name`*, `type`* (text|number|date|select), `options` (pisah koma, untuk select)', 'JSON ok'],
                ['DELETE', '/bidang/{field}', 'fields.destroy', 'Hapus field kustom.', 'kelola', '—', 'JSON ok'],
                ['POST', '/proyek/{project}/filter', 'filters.store', 'Simpan filter papan milik saya.', 'lihat', '`name`*, `query` (query string filter)', 'JSON ok'],
                ['DELETE', '/filter/{filter}', 'filters.destroy', 'Hapus filter tersimpan.', 'lihat (milik sendiri)', '—', 'JSON ok'],
            ]],
            ['title' => 'Impor & laporan (PDF / Excel)', 'note' => '', 'items' => [
                ['GET', '/impor/template.csv', 'import.template', 'Unduh template CSV impor.', 'login', '—', 'CSV'],
                ['POST', '/proyek/{project}/impor', 'import.store', 'Impor tugas dari CSV (kolom wajib `judul`).', 'ubah', '`file`* (csv/txt, maks 2 MB)', '`{ok, message, errors[]}`'],
                ['GET', '/laporan', 'reports.index', 'Halaman pilih laporan.', 'login', '—', 'HTML'],
                ['GET', '/laporan/{report}.{format}', 'reports.download', 'Unduh laporan. `{report}`: portofolio, proyek, sprint, produktivitas, terlambat, timesheet, bug. `{format}`: xlsx | pdf.', 'login (hanya data proyek yang boleh dilihat)', '`project`, `sprint`, `from`, `to` (YYYY-MM-DD)', 'berkas xlsx/pdf'],
            ]],
        ];
    }

    /** Daftar nama route yang terdokumentasi. */
    public static function documentedRouteNames(): array
    {
        return collect(self::groups())->flatMap(fn ($g) => collect($g['items'])->pluck(2))->filter(fn ($n) => $n !== '—')->values()->all();
    }

    /** Tabel port dan alamat. Nilai produksi mengikuti deploy/portainer/docker-compose.git.yml. */
    public static function ports(): array
    {
        return [
            ['Lokal (dev)', 'Aplikasi (php artisan serve)', '8024', 'http://localhost:8024', 'Login dev: `/dev-login?role=admin|manager|member|viewer&as=nama` (hanya jika `DEVFLOW_LOCAL_LOGIN=true` dan env local)'],
            ['Lokal (dev)', 'Database', '—', 'SQLite `database/database.sqlite`', 'Tes memakai SQLite memori'],
            ['Produksi', 'Web (container `devflow`, Apache)', '8126 → 80', 'https://devflow.akp.co.id', 'Lewat Cloudflare Tunnel ke `http://localhost:8126`. Ubah dengan `DEVFLOW_WEB_PORT`'],
            ['Produksi', 'PostgreSQL 18 (container `db`)', '5456 → 5432', '127.0.0.1:5456 (hanya di server)', 'Untuk DBeaver lewat SSH tunnel. Ubah dengan `DEVFLOW_DB_PORT`. Database/pengguna `akp_devflow`'],
            ['Produksi', 'Penjadwal (container `scheduler`)', '—', '`php artisan schedule:work`', 'Snapshot progres harian, otomasi due date, ringkasan email'],
            ['Portal', 'AKPSatu Portal (SSO)', '443', 'https://portal.akp.co.id', 'Kode modul `devflow`; membaca `/sso/manifest`'],
            ['CI/CD', 'GitHub repo', '—', 'https://github.com/eddyyucca/IT-Development-AKP', 'Push ke `main` → tes → build image'],
            ['CI/CD', 'Image (ghcr.io)', '—', 'ghcr.io/eddyyucca/akp-devflow:latest', 'Publik; ditarik Portainer'],
            ['CI/CD', 'Portainer', '9443', 'Stacks → `devflow` (Repository)', 'Compose path: `deploy/portainer/docker-compose.git.yml`'],
        ];
    }

    /** Teknologi yang dipakai. Versi PHP/Laravel/DB dibaca saat berjalan; sisanya dari composer.json / CDN. */
    public static function tech(): array
    {
        return [
            'Runtime (terbaca langsung)' => [
                ['PHP', PHP_VERSION], ['Laravel', app()->version()], ['Basis data aktif', config('database.default').' ('.(\Illuminate\Support\Facades\DB::connection()->getDriverName()).')'],
                ['Lingkungan', app()->environment()], ['Zona waktu / bahasa', config('app.timezone').' / '.config('app.locale')],
            ],
            'Backend' => [
                ['Laravel 12', 'Framework (routing, Eloquent ORM, validasi, scheduler, antrean sinkron)'],
                ['akp/portal-sso', 'Paket SSO internal: login lewat Portal, `/sso/*`, middleware `portal.role`'],
                ['barryvdh/laravel-dompdf', 'Laporan PDF (A4)'], ['phpoffice/phpspreadsheet', 'Laporan Excel (angka asli, siap cetak)'],
                ['Blade', 'Template HTML sisi server; tanpa SPA/Node build'],
            ],
            'Frontend' => [
                ['Bootstrap 5 + Bootstrap Icons', 'Komponen UI dan ikon (template HRIS)'], ['SortableJS', 'Drag-drop kartu, kolom, backlog'],
                ['Chart.js', 'Semua chart dashboard (burndown, CFD, tren, beban kerja)'], ['TomSelect', 'Pilihan ganda dengan pencarian'],
                ['devflow.js (vanilla JS)', 'Panel tugas, form AJAX `data-ajax`, quick add, undo, palet perintah, pintasan keyboard'],
            ],
            'Data' => [
                ['PostgreSQL 18', 'Produksi'], ['SQLite', 'Dev dan tes otomatis'],
                ['Tabel inti', 'projects, project_members, workflow_columns, tasks (soft delete), sprints, labels, checklist_items, comments, attachments, time_logs, task_status_history, activity_logs, automation_rules, notifications, progress_snapshots, retrospectives, daily_updates, saved_filters, custom_fields'],
            ],
            'Infrastruktur' => [
                ['Docker (php:8.3-apache)', 'Image tunggal; `docker/entrypoint.sh` menjalankan migrasi bila `AUTO_MIGRATE=true`'],
                ['Portainer (stack dari Git)', '3 layanan: db, devflow (web), scheduler'], ['GitHub Actions', 'Tes (php artisan test) → build → push ke ghcr.io; deploy via webhook bila `AUTO_DEPLOY=true`'],
                ['Cloudflare Tunnel', 'HTTPS publik tanpa membuka port'], ['AKP Mail', 'Pengiriman email notifikasi (`MAIL_MAILER=akpmail` + `MAILSVC_TOKEN`)'],
            ],
            'Konsep kunci' => [
                ['Progres otomatis', 'Kolom Selesai = 100%; tugas bersubtask = rata-rata subtask; selain itu progres% kolom atau checklist. Proyek/epic/sprint = rata-rata berbobot (poin/jam/jumlah). Lihat `app/Services/ProgressMap.php`'],
                ['Dua lapis hak akses', 'Level Portal (admin/manager/member/viewer) + peran proyek (owner/lead/dev/qa/viewer). Lihat `app/Support/Access.php`'],
                ['Snapshot harian', '`progress_snapshots` memberi data burndown/CFD/tren; diperbarui tiap perubahan dan oleh `devflow:daily`'],
                ['Perintah artisan', '`devflow:daily` (jadwal), `devflow:demo` (data contoh), `devflow:docs` (tulis docs/API.md), `portal-sso:check`'],
            ],
        ];
    }

    /** Dokumen Markdown lengkap (ditulis ke docs/API.md oleh `php artisan devflow:docs`). Tanpa nilai runtime agar stabil. */
    public static function markdown(): string
    {
        $cell = fn (string $t) => str_replace(['|', "\n"], ['\|', ' '], $t);
        $o = "# DevFlow — Dokumentasi developer\n\n> Dibuat otomatis oleh `php artisan devflow:docs` dari `app/Support/ApiDocs.php`. Jangan edit manual; ubah sumbernya lalu jalankan ulang. Halaman yang sama ada di aplikasi: `/dokumentasi`.\n\n";
        $o .= "## Cara memanggil\n\n";
        foreach (self::AUTH as $k => $v) {
            $o .= "- **{$k}**: {$v}\n";
        }
        $o .= "\n```bash\n".self::CURL."\n```\n\nAkses: **lihat** = anggota proyek · **ubah** = Owner/Lead/Dev/QA · **kelola** = Owner/Lead · **manajer**/**admin** = level Portal. `*` = wajib.\n\n";
        $o .= "## Port dan alamat\n\n| Lingkungan | Layanan | Port | Alamat | Catatan |\n|---|---|---|---|---|\n";
        foreach (self::ports() as $r) {
            $o .= '| '.implode(' | ', array_map($cell, $r))." |\n";
        }
        $o .= "\n## Endpoint\n\n";
        foreach (self::groups() as $g) {
            $o .= "### {$g['title']}\n\n".($g['note'] ? $g['note']."\n\n" : '')."| Metode | Path | Fungsi | Akses | Parameter | Hasil |\n|---|---|---|---|---|---|\n";
            foreach ($g['items'] as [$m, $path, $name, $sum, $acc, $par, $res]) {
                $o .= "| {$m} | `{$path}` | ".$cell($sum).' | '.$cell($acc).' | '.$cell($par).' | '.$cell($res)." |\n";
            }
            $o .= "\n";
        }
        $o .= "## Teknologi\n\n";
        foreach (self::tech() as $title => $rows) {
            if (str_starts_with($title, 'Runtime')) {
                continue;
            }
            $o .= "### {$title}\n\n";
            foreach ($rows as [$k, $v]) {
                $o .= "- **{$k}** — {$v}\n";
            }
            $o .= "\n";
        }

        return $o;
    }
}
