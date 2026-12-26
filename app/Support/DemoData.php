<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Comment;
use App\Models\CustomField;
use App\Models\DailyUpdate;
use App\Models\Notification;
use App\Models\ProgressSnapshot;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Retrospective;
use App\Models\SavedFilter;
use App\Models\Task;
use App\Models\TaskStatusHistory;
use App\Models\User;
use App\Models\WorkflowColumn;
use App\Services\ProgressService;
use App\Services\SnapshotService;
use App\Services\SprintService;
use App\Services\TaskService;
use App\Services\WorkflowService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh tambahan yang luas untuk menguji SEMUA fitur: banyak proyek dengan metode/template berbeda, sprint yang sudah
 * ditutup (velocity), bug triage, proyek berbasis jam, proyek diarsipkan, subtask, checklist, blocked, terlambat, delegasi,
 * log waktu, komentar + @mention, retrospektif, update harian, notifikasi, filter tersimpan, dan field kustom.
 * Idempoten per kode proyek: menjalankan ulang tidak menggandakan data.
 */
class DemoData
{
    private TaskService $tasks;

    private WorkflowService $flow;

    private SprintService $sprints;

    private SnapshotService $snaps;

    /** @var array<string, User> */
    private array $u = [];

    public function __construct(private Command $cmd)
    {
        $this->tasks = app(TaskService::class);
        $this->flow = app(WorkflowService::class);
        $this->sprints = app(SprintService::class);
        $this->snaps = app(SnapshotService::class);
    }

    public static function run(Command $cmd): void
    {
        (new self($cmd))->all();
    }

    private function all(): void
    {
        mt_srand(2027);
        $mk = fn (string $id, string $name, string $role) => User::updateOrCreate(['portal_id' => 'local-'.$id], ['name' => $name, 'email' => $id.'@example.test', 'role' => $role]);
        foreach ([['admin', 'Admin', 'admin'], ['andi', 'Andi Manajer', 'manager'], ['budi', 'Budi Santoso', 'member'], ['citra', 'Citra Lestari', 'member'], ['dewi', 'Dewi Anggraini', 'member'],
            ['eko', 'Eko Prasetyo', 'member'], ['fajar', 'Fajar Nugroho', 'member'], ['gita', 'Gita Permata', 'member'], ['hendra', 'Hendra Wijaya', 'viewer'], ['indah', 'Indah Sari', 'manager']] as [$id, $n, $r]) {
            $this->u[$id] = $mk($id, $n, $r);
        }

        $made = [];
        foreach ([$this->mobile(), $this->bugs(), $this->release(), $this->ops(), $this->archive()] as $spec) {
            if (Project::where('key', $spec['key'])->exists()) {
                $this->cmd->line("  {$spec['key']} sudah ada, dilewati.");

                continue;
            }
            $made[] = $this->build($spec);
            $this->cmd->info("  {$spec['key']} · {$spec['name']} dibuat.");
        }
        if ($made) {
            $this->extras();
        }
    }

    // ------------------------------------------------------------------------------------------------------ spesifikasi

    private function mobile(): array
    {
        $T = fn (string $t, ?string $who, string $type, string $pri, float $pts, string $col, array $o = []) => ['t' => $t, 'who' => $who, 'type' => $type, 'pri' => $pri, 'pts' => $pts, 'col' => $col] + $o;

        return [
            'key' => 'MOB', 'name' => 'Aplikasi Mobile Karyawan', 'description' => 'Aplikasi Android/iOS untuk absensi, slip gaji, dan pengajuan cuti.', 'template' => 'scrum', 'method' => 'scrum', 'basis' => 'points',
            'color' => '#0891b2', 'start' => -42, 'due' => 40, 'owner' => 'indah',
            'members' => ['indah' => 'owner', 'admin' => 'lead', 'fajar' => 'dev', 'gita' => 'dev', 'budi' => 'dev', 'citra' => 'dev', 'dewi' => 'qa', 'hendra' => 'viewer'],
            'labels' => [['Android', '#16a34a'], ['iOS', '#2563eb'], ['API', '#7c3aed'], ['UX', '#ea580c']],
            'epics' => [['Absensi', 25], ['Slip gaji', 38], ['Cuti & izin', 52]],
            'sprints' => [['Sprint 1', 'Fondasi & login', 'closed', -42, -29], ['Sprint 2', 'Absensi dasar', 'closed', -28, -15], ['Sprint 3', 'Slip gaji & cuti', 'active', -8, 5], ['Sprint 4', 'Polesan & rilis beta', 'planned', 6, 19]],
            'automations' => [['Selesai → beri tahu Lead', 'blocked', null, 'notify_lead', null], ['Terlambat → ingatkan assignee', 'overdue', null, 'notify_assignee', null], ['Subtask beres → Testing', 'subtasks_done', null, 'move_to', 'Testing']],
            'fields' => [['Versi rilis', 'select', 'v1.0,v1.1,v2.0'], ['Link desain', 'text', null]],
            'tasks' => [
                // Sprint 1 (selesai, satu sisa)
                $T('Setup proyek & CI mobile', 'fajar', 'task', 'high', 3, 'Done', ['sp' => 0, 'epic' => null, 'lab' => ['API'], 'done_ago' => 40, 'chk' => 1, 'log' => 240]),
                $T('Layar login & biometrik', 'gita', 'story', 'high', 8, 'Done', ['sp' => 0, 'lab' => ['Android', 'UX'], 'done_ago' => 33, 'chk' => 1, 'log' => 600]),
                $T('Autentikasi token & refresh', 'budi', 'story', 'high', 5, 'Done', ['sp' => 0, 'lab' => ['API'], 'done_ago' => 31, 'chk' => 1, 'log' => 420]),
                $T('Bug: crash saat rotasi layar', 'fajar', 'bug', 'medium', 2, 'Done', ['sp' => 0, 'lab' => ['Android'], 'done_ago' => 30, 'chk' => 1]),
                $T('Navigasi bawah & tema', 'gita', 'task', 'low', 3, 'Done', ['sp' => 0, 'lab' => ['UX'], 'done_ago' => 32, 'chk' => 1]),
                $T('Penyimpanan aman offline', 'budi', 'story', 'medium', 5, 'Done', ['sp' => 0, 'lab' => ['iOS'], 'done_ago' => 29, 'chk' => 1]),
                $T('Halaman profil karyawan', 'citra', 'story', 'low', 5, 'In Progress', ['sp' => 0, 'lab' => ['iOS']]),   // sisa → backlog
                // Sprint 2 (selesai)
                $T('Absen masuk/pulang GPS', 'fajar', 'story', 'urgent', 13, 'Done', ['sp' => 1, 'epic' => 0, 'lab' => ['Android'], 'done_ago' => 18, 'chk' => 1, 'log' => 900]),
                $T('Geofence kantor', 'budi', 'story', 'high', 8, 'Done', ['sp' => 1, 'epic' => 0, 'lab' => ['API'], 'done_ago' => 17, 'chk' => 1, 'log' => 500]),
                $T('Riwayat absensi bulanan', 'gita', 'story', 'medium', 5, 'Done', ['sp' => 1, 'epic' => 0, 'lab' => ['UX'], 'done_ago' => 16, 'chk' => 1]),
                $T('Foto selfie saat absen', 'fajar', 'task', 'medium', 3, 'Done', ['sp' => 1, 'epic' => 0, 'lab' => ['iOS'], 'done_ago' => 20, 'chk' => 1]),
                $T('Bug: lokasi tidak akurat di dalam gedung', 'budi', 'bug', 'high', 3, 'Done', ['sp' => 1, 'epic' => 0, 'lab' => ['Android'], 'done_ago' => 16, 'chk' => 1]),
                $T('Sinkronisasi absen offline', 'gita', 'story', 'high', 8, 'Testing', ['sp' => 1, 'epic' => 0, 'lab' => ['API']]),   // sisa
                // Sprint 3 (aktif)
                $T('Daftar slip gaji', 'gita', 'story', 'high', 5, 'Done', ['sp' => 2, 'epic' => 1, 'lab' => ['Android'], 'done_ago' => 3, 'chk' => 1, 'log' => 300]),
                $T('Unduh slip gaji PDF', 'fajar', 'story', 'high', 5, 'Testing', ['sp' => 2, 'epic' => 1, 'lab' => ['Android'], 'chk' => 1, 'log' => 260, 'due' => 1]),
                $T('Autentikasi ulang sebelum lihat gaji', 'budi', 'story', 'urgent', 5, 'In Progress', ['sp' => 2, 'epic' => 1, 'lab' => ['API'], 'due' => -1, 'log' => 180]),
                $T('Form pengajuan cuti', 'citra', 'story', 'high', 8, 'In Progress', ['sp' => 2, 'epic' => 2, 'lab' => ['iOS', 'UX'], 'due' => 3, 'log' => 240, 'sub' => ['Validasi sisa cuti', 'Pilih tanggal', 'Lampiran surat dokter']]),
                $T('Persetujuan cuti oleh atasan', null, 'story', 'medium', 8, 'Ready', ['sp' => 2, 'epic' => 2, 'lab' => ['API']]),
                $T('Notifikasi push status cuti', 'budi', 'task', 'medium', 5, 'In Progress', ['sp' => 2, 'epic' => 2, 'lab' => ['API'], 'blk' => 'Menunggu sertifikat APNs dari tim infrastruktur']),
                $T('Bug: slip gaji kosong untuk karyawan baru', 'dewi', 'bug', 'urgent', 2, 'Ready', ['sp' => 2, 'epic' => 1, 'lab' => ['API'], 'due' => -3]),
                $T('Uji regresi absensi', 'dewi', 'task', 'medium', 3, 'Testing', ['sp' => 2, 'lab' => ['Android'], 'chk' => 1, 'due' => 2]),
                $T('Ikon & splash screen baru', 'gita', 'task', 'low', 2, 'Ready', ['sp' => 2, 'lab' => ['UX'], 'due' => 4]),
                // Sprint 4 (direncanakan) + backlog
                $T('Mode gelap', null, 'story', 'low', 5, 'Backlog', ['sp' => 3, 'lab' => ['UX']]),
                $T('Biometrik wajah iOS', null, 'story', 'medium', 8, 'Backlog', ['sp' => 3, 'lab' => ['iOS']]),
                $T('Laporan lembur', null, 'story', 'medium', 8, 'Backlog', ['sp' => 3, 'epic' => 2]),
                $T('Optimasi ukuran aplikasi', null, 'task', 'low', 3, 'Backlog', ['sp' => 3, 'lab' => ['Android']]),
                $T('Pengumuman perusahaan', null, 'story', 'low', 5, 'Backlog', ['lab' => ['UX']]),
                $T('Bahasa Inggris (i18n)', null, 'story', 'low', 8, 'Backlog', []),
                $T('Widget absen di layar utama', null, 'story', 'low', 5, 'Backlog', ['lab' => ['Android']]),
                $T('Audit keamanan penyimpanan lokal', null, 'task', 'high', 5, 'Backlog', ['lab' => ['API'], 'due' => 20]),
            ],
            'retros' => [[0, 'good', 'Rilis internal pertama tepat waktu'], [0, 'improve', 'Estimasi biometrik terlalu rendah'], [0, 'action', 'Pairing untuk fitur yang melibatkan SDK pihak ketiga'], [1, 'good', 'Geofence stabil sejak minggu pertama'], [1, 'improve', 'Terlalu banyak bug lokasi di akhir sprint'], [1, 'action', 'Tambah uji lapangan sebelum sprint berakhir']],
            'standups' => ['fajar' => ['Slip gaji PDF', 'Perbaiki header PDF', null], 'gita' => ['Daftar slip gaji selesai', 'Ikon & splash', null], 'budi' => ['Autentikasi ulang', 'Lanjutkan autentikasi ulang & APNs', 'Sertifikat APNs belum diberikan infra'], 'dewi' => ['Uji slip gaji', 'Uji regresi absensi', null]],
        ];
    }

    private function bugs(): array
    {
        $B = fn (string $t, ?string $who, string $pri, string $col, array $o = []) => ['t' => $t, 'who' => $who, 'type' => 'bug', 'pri' => $pri, 'pts' => null, 'col' => $col] + $o;

        return [
            'key' => 'BUG', 'name' => 'Bug & Insiden Produksi', 'description' => 'Pelacakan bug dan insiden produksi dengan alur triase.', 'template' => 'bug', 'method' => 'kanban', 'basis' => 'count',
            'color' => '#dc2626', 'start' => -45, 'due' => null, 'owner' => 'andi',
            'members' => ['andi' => 'owner', 'admin' => 'lead', 'budi' => 'dev', 'eko' => 'dev', 'fajar' => 'dev', 'dewi' => 'qa', 'hendra' => 'viewer'],
            'labels' => [['Produksi', '#dc2626'], ['Keamanan', '#7c3aed'], ['UI', '#ea580c'], ['Performa', '#0891b2']],
            'epics' => [], 'sprints' => [], 'fields' => [['Dampak pengguna', 'select', 'Rendah,Sedang,Tinggi']],
            'automations' => [['Diblokir → beri tahu Lead', 'blocked', null, 'notify_lead', null], ['Terlambat → prioritas tinggi', 'overdue', null, 'set_priority', 'high']],
            'tasks' => [
                $B('Login gagal untuk email dengan huruf kapital', 'budi', 'urgent', 'Fixing', ['lab' => ['Produksi'], 'age' => 3, 'due' => 0]),
                $B('Total keranjang salah saat kupon + diskon', 'eko', 'high', 'Fixing', ['lab' => ['Produksi'], 'age' => 6, 'due' => -2]),
                $B('XSS pada kolom catatan pesanan', 'fajar', 'urgent', 'Fixing', ['lab' => ['Keamanan'], 'age' => 2, 'due' => 1]),
                $B('Halaman laporan lambat (>12 dtk)', 'budi', 'medium', 'Fixing', ['lab' => ['Performa'], 'age' => 10, 'due' => 4, 'blk' => 'Menunggu replika database dari tim infrastruktur']),
                $B('Tombol simpan tertutup keyboard di iOS', 'eko', 'medium', 'Verify', ['lab' => ['UI'], 'age' => 9, 'chk' => 1]),
                $B('Email reset sandi masuk spam', 'fajar', 'high', 'Verify', ['lab' => ['Produksi'], 'age' => 8, 'chk' => 1]),
                $B('Export Excel memotong karakter unicode', 'budi', 'low', 'Triage', ['lab' => ['UI'], 'age' => 5]),
                $B('Sesi berakhir saat unggah berkas besar', null, 'high', 'Triage', ['lab' => ['Produksi'], 'age' => 4, 'due' => -1]),
                $B('Rate limit API terlalu ketat', null, 'medium', 'Reported', ['lab' => ['Performa'], 'age' => 1]),
                $B('Salah ejaan pada email tagihan', null, 'low', 'Reported', ['lab' => ['UI'], 'age' => 1]),
                $B('Kebocoran memori pada worker antrean', null, 'high', 'Reported', ['lab' => ['Performa', 'Produksi'], 'age' => 0]),
                $B('Dropdown kota tidak terurut', 'eko', 'low', 'Closed', ['lab' => ['UI'], 'age' => 34, 'done_ago' => 28]),
                $B('Pagination daftar pelanggan lompat halaman', 'budi', 'medium', 'Closed', ['lab' => ['Produksi'], 'age' => 30, 'done_ago' => 24]),
                $B('SQL error saat filter tanggal kosong', 'fajar', 'urgent', 'Closed', ['lab' => ['Produksi'], 'age' => 25, 'done_ago' => 22, 'log' => 300]),
                $B('Logo buram pada PDF', 'eko', 'low', 'Closed', ['lab' => ['UI'], 'age' => 21, 'done_ago' => 17]),
                $B('CSRF token kedaluwarsa pada form panjang', 'budi', 'high', 'Closed', ['lab' => ['Keamanan'], 'age' => 18, 'done_ago' => 12, 'log' => 200]),
                $B('Notifikasi ganda saat refresh', 'fajar', 'medium', 'Closed', ['lab' => ['Produksi'], 'age' => 14, 'done_ago' => 8]),
                $B('Cache tidak dibersihkan setelah update harga', 'eko', 'high', 'Closed', ['lab' => ['Produksi'], 'age' => 9, 'done_ago' => 3, 'log' => 150]),
            ],
            'standups' => ['budi' => ['Login kapital', 'Lanjut hotfix & laporan lambat', 'Replika DB'], 'fajar' => ['Reset sandi', 'Perbaiki XSS', null]],
        ];
    }

    private function release(): array
    {
        $R = fn (string $t, ?string $who, string $type, string $pri, float $h, string $col, array $o = []) => ['t' => $t, 'who' => $who, 'type' => $type, 'pri' => $pri, 'pts' => null, 'h' => $h, 'col' => $col] + $o;

        return [
            'key' => 'REL', 'name' => 'Rilis v2.0 & QA', 'description' => 'Persiapan rilis besar: fitur, uji, staging, lalu produksi. Progres dihitung dari jam.', 'template' => 'release', 'method' => 'hybrid', 'basis' => 'hours',
            'color' => '#7c3aed', 'start' => -30, 'due' => 21, 'owner' => 'indah',
            'members' => ['indah' => 'owner', 'admin' => 'lead', 'citra' => 'dev', 'eko' => 'dev', 'gita' => 'dev', 'dewi' => 'qa', 'hendra' => 'viewer'],
            'labels' => [['Wajib rilis', '#dc2626'], ['Dokumentasi', '#64748b'], ['Migrasi data', '#ea580c']],
            'epics' => [['Fitur inti v2', 12], ['Kesiapan rilis', 21]],
            'sprints' => [['Hardening', 'Stabilisasi sebelum rilis', 'active', -10, 4]],
            'automations' => [['Masuk QA → beri tahu assignee', 'moved_to', 'QA', 'notify_assignee', null]],
            'fields' => [['Lingkungan uji', 'select', 'Dev,Staging,Produksi']],
            'tasks' => [
                $R('Modul laporan baru', 'citra', 'story', 'high', 40, 'Released', ['epic' => 0, 'sp' => 0, 'lab' => ['Wajib rilis'], 'done_ago' => 9, 'chk' => 1, 'log' => 1500, 'age' => 28]),
                $R('Pencarian global', 'eko', 'story', 'high', 24, 'Staging', ['epic' => 0, 'sp' => 0, 'lab' => ['Wajib rilis'], 'chk' => 1, 'log' => 1100, 'age' => 25, 'due' => 3]),
                $R('Dashboard eksekutif', 'gita', 'story', 'medium', 32, 'QA', ['epic' => 0, 'sp' => 0, 'chk' => 1, 'log' => 1300, 'age' => 22, 'due' => 2]),
                $R('Pengaturan notifikasi lanjutan', 'citra', 'story', 'medium', 16, 'QA', ['epic' => 0, 'sp' => 0, 'chk' => 1, 'log' => 600, 'age' => 20, 'due' => -2]),
                $R('Impor data pelanggan lama', 'eko', 'task', 'urgent', 20, 'Development', ['epic' => 1, 'sp' => 0, 'lab' => ['Migrasi data', 'Wajib rilis'], 'log' => 700, 'age' => 15, 'due' => 5, 'sub' => ['Skrip pemetaan', 'Uji 10.000 baris', 'Rencana rollback']]),
                $R('Migrasi skema database', 'gita', 'task', 'urgent', 12, 'Development', ['epic' => 1, 'sp' => 0, 'lab' => ['Migrasi data'], 'blk' => 'Menunggu jendela perawatan dari tim infrastruktur', 'age' => 14, 'due' => 6]),
                $R('Panduan pengguna v2', 'dewi', 'task', 'low', 16, 'Planned', ['epic' => 1, 'lab' => ['Dokumentasi'], 'age' => 12, 'due' => 14]),
                $R('Uji beban 500 pengguna', 'dewi', 'task', 'high', 12, 'Planned', ['epic' => 1, 'sp' => 0, 'age' => 10, 'due' => 9]),
                $R('Catatan rilis & changelog', null, 'task', 'low', 4, 'Planned', ['epic' => 1, 'lab' => ['Dokumentasi'], 'age' => 6]),
                $R('Bug: filter tanggal tidak tersimpan', 'citra', 'bug', 'high', 4, 'QA', ['sp' => 0, 'age' => 7, 'chk' => 1, 'due' => 1]),
                $R('Pelatihan tim dukungan', null, 'task', 'medium', 8, 'Planned', ['epic' => 1, 'age' => 5, 'due' => 18]),
                $R('Pemantauan pasca rilis', 'eko', 'task', 'medium', 8, 'Planned', ['epic' => 1, 'age' => 3, 'due' => 22]),
            ],
            'retros' => [],
            'standups' => ['citra' => ['Modul laporan rilis', 'Bug filter tanggal', null], 'eko' => ['Impor data', 'Uji 10.000 baris', null]],
        ];
    }

    private function ops(): array
    {
        $O = fn (string $t, ?string $who, string $type, string $pri, float $h, string $col, array $o = []) => ['t' => $t, 'who' => $who, 'type' => $type, 'pri' => $pri, 'pts' => null, 'h' => $h, 'col' => $col] + $o;

        return [
            'key' => 'OPS', 'name' => 'Infrastruktur & DevOps', 'description' => 'Migrasi server, pemantauan, dan otomasi deploy. Kanban berkelanjutan dengan estimasi jam.', 'template' => 'kanban', 'method' => 'kanban', 'basis' => 'hours',
            'color' => '#16a34a', 'start' => -60, 'due' => 75, 'owner' => 'andi', 'status' => 'on_hold',
            'members' => ['andi' => 'owner', 'admin' => 'lead', 'eko' => 'dev', 'fajar' => 'dev', 'hendra' => 'viewer'],
            'labels' => [['Server', '#16a34a'], ['Keamanan', '#7c3aed'], ['Biaya', '#ca8a04']],
            'epics' => [['Migrasi cloud', 70], ['Pemantauan & alert', 45]],
            'sprints' => [], 'fields' => [],
            'automations' => [['Masuk Review → beri tahu Lead', 'moved_to', 'Review', 'notify_lead', null]],
            'tasks' => [
                $O('Inventaris server lama', 'eko', 'task', 'medium', 16, 'Done', ['epic' => 0, 'lab' => ['Server'], 'age' => 55, 'done_ago' => 40, 'chk' => 1, 'log' => 900, 'start' => -58, 'due' => -42]),
                $O('Rancang topologi jaringan cloud', 'fajar', 'story', 'high', 24, 'Done', ['epic' => 0, 'lab' => ['Server'], 'age' => 50, 'done_ago' => 30, 'chk' => 1, 'log' => 1300, 'start' => -48, 'due' => -32]),
                $O('Pindahkan database staging', 'eko', 'task', 'high', 20, 'Review', ['epic' => 0, 'lab' => ['Server'], 'age' => 30, 'chk' => 1, 'log' => 800, 'start' => -25, 'due' => -4]),
                $O('Pindahkan aplikasi web (blue-green)', 'fajar', 'story', 'urgent', 40, 'In Progress', ['epic' => 0, 'lab' => ['Server'], 'age' => 20, 'log' => 1000, 'start' => -15, 'due' => 14, 'sub' => ['Siapkan image', 'Uji failover', 'Cutover DNS']]),
                $O('Perkuat aturan firewall', 'eko', 'task', 'high', 12, 'In Progress', ['lab' => ['Keamanan'], 'age' => 12, 'start' => -7, 'due' => 6, 'blk' => 'Menunggu persetujuan tim keamanan']),
                $O('Pasang Prometheus & Grafana', 'fajar', 'story', 'medium', 24, 'To Do', ['epic' => 1, 'age' => 8, 'start' => 2, 'due' => 25]),
                $O('Alert Telegram untuk disk penuh', null, 'task', 'medium', 6, 'To Do', ['epic' => 1, 'age' => 6, 'due' => 30]),
                $O('Rotasi kunci & rahasia', 'eko', 'task', 'high', 8, 'To Do', ['lab' => ['Keamanan'], 'age' => 4, 'due' => 12]),
                $O('Tinjau biaya langganan cloud', null, 'task', 'low', 6, 'To Do', ['lab' => ['Biaya'], 'age' => 3]),
                $O('Backup otomatis terenkripsi', 'fajar', 'story', 'urgent', 16, 'Review', ['lab' => ['Keamanan'], 'age' => 18, 'chk' => 1, 'log' => 600, 'start' => -14, 'due' => -1]),
            ],
            'retros' => [], 'standups' => ['eko' => ['Staging dipindah', 'Firewall', 'Persetujuan keamanan']],
        ];
    }

    private function archive(): array
    {
        return [
            'key' => 'ARC', 'name' => 'Prototipe Lama (arsip)', 'description' => 'Contoh proyek yang sudah selesai dan diarsipkan.', 'template' => 'custom', 'method' => 'kanban', 'basis' => 'count',
            'color' => '#64748b', 'start' => -150, 'due' => -90, 'owner' => 'andi', 'status' => 'archived',
            'members' => ['andi' => 'owner', 'admin' => 'lead', 'budi' => 'dev'], 'labels' => [], 'epics' => [], 'sprints' => [], 'fields' => [], 'automations' => [],
            'tasks' => [
                ['t' => 'Prototipe layar utama', 'who' => 'budi', 'type' => 'task', 'pri' => 'medium', 'pts' => null, 'col' => 'Selesai', 'age' => 140, 'done_ago' => 120],
                ['t' => 'Uji coba dengan 5 pengguna', 'who' => 'budi', 'type' => 'task', 'pri' => 'medium', 'pts' => null, 'col' => 'Selesai', 'age' => 130, 'done_ago' => 100],
                ['t' => 'Laporan hasil prototipe', 'who' => 'admin', 'type' => 'task', 'pri' => 'low', 'pts' => null, 'col' => 'Selesai', 'age' => 120, 'done_ago' => 95],
            ],
            'retros' => [], 'standups' => [],
        ];
    }

    // ------------------------------------------------------------------------------------------------------ pembangun

    private function build(array $s): Project
    {
        $owner = $this->u[$s['owner']];
        $tpl = config('devflow.templates.'.$s['template']);
        $p = Project::create(['key' => $s['key'], 'name' => $s['name'], 'description' => $s['description'], 'method' => $s['method'], 'progress_basis' => $s['basis'], 'status' => 'active', 'color' => $s['color'],
            'start_date' => today()->addDays($s['start'])->toDateString(), 'due_date' => $s['due'] !== null ? today()->addDays($s['due'])->toDateString() : null, 'owner_id' => $owner->id]);
        foreach ($s['members'] as $k => $role) {
            ProjectMember::create(['project_id' => $p->id, 'user_id' => $this->u[$k]->id, 'role' => $role]);
        }
        foreach ($tpl[3] as $i => [$name, $cat, $pct, $color, $wip]) {
            WorkflowColumn::create(['project_id' => $p->id, 'name' => $name, 'position' => $i, 'category' => $cat, 'progress' => $pct, 'color' => $color, 'wip_limit' => $wip]);
        }
        $col = fn (string $n) => $p->columns()->where('name', $n)->firstOrFail();
        $labels = [];
        foreach ($s['labels'] as [$n, $c]) {
            $labels[$n] = $p->labels()->create(['name' => $n, 'color' => $c])->id;
        }
        foreach ($s['automations'] as [$name, $trigger, $tv, $action, $av]) {
            $p->automations()->create(['name' => $name, 'trigger' => $trigger, 'trigger_value' => $tv ? (string) $col($tv)->id : null, 'action' => $action,
                'action_value' => $av === null ? null : (in_array($action, ['move_to'], true) ? (string) $col($av)->id : $av)]);
        }
        foreach ($s['fields'] as $i => [$n, $type, $opts]) {
            CustomField::create(['project_id' => $p->id, 'name' => $n, 'type' => $type, 'options' => $opts ? array_map('trim', explode(',', $opts)) : null, 'position' => $i]);
        }
        $sprints = [];
        foreach ($s['sprints'] as [$n, $goal, $state, $a, $b]) {
            $sprints[] = $p->sprints()->create(['name' => $n, 'goal' => $goal, 'status' => 'planned', 'start_date' => today()->addDays($a)->toDateString(), 'end_date' => today()->addDays($b)->toDateString()]);
        }
        $epics = [];
        foreach ($s['epics'] as [$title, $due]) {
            $epics[] = $this->tasks->create($p, $this->tasks->validate($p, ['title' => $title, 'type' => 'epic', 'due_date' => today()->addDays($due)->toDateString()], false), $owner);
        }

        // 1) buat tugas, 2) checklist/subtask/komentar/waktu, 3) pindah kolom, 4) blokir, 5) isi ulang tanggal historis
        $made = [];
        foreach ($s['tasks'] as $r) {
            $d = ['title' => $r['t'], 'type' => $r['type'], 'priority' => $r['pri']];
            foreach (['pts' => 'story_points', 'h' => 'estimate_hours'] as $from => $to) {
                if (! empty($r[$from])) {
                    $d[$to] = $r[$from];
                }
            }
            if (! empty($r['who'])) {
                $d['assignee_id'] = $this->u[$r['who']]->id;
            }
            if (isset($r['sp'])) {
                $d['sprint_id'] = $sprints[$r['sp']]->id;
            }
            if (isset($r['epic'])) {
                $d['epic_id'] = $epics[$r['epic']]->id;
            }
            if (isset($r['due'])) {
                $d['due_date'] = today()->addDays($r['due'])->toDateString();
            }
            if (isset($r['start'])) {
                $d['start_date'] = today()->addDays($r['start'])->toDateString();
            }
            if (! empty($r['lab'])) {
                $d['labels'] = array_map(fn ($l) => $labels[$l], $r['lab']);
            }
            $reporter = $this->u[array_key_first($s['members'])];
            try { $t = $this->tasks->create($p, $this->tasks->validate($p, $d, false), $reporter); } catch (\Illuminate\Validation\ValidationException $e) { throw new \RuntimeException($s["key"].": ".$r["t"].": ".json_encode($e->errors())); }
            $made[] = [$t, $r];
        }
        foreach ($made as [$t, $r]) {
            $who = ! empty($r['who']) ? $this->u[$r['who']] : $owner;
            if (! empty($r['chk'])) {
                $done = $r['col'] === $this->lastColumn($p);
                $t->checklist()->createMany([['body' => 'Implementasi', 'done' => $done || in_array($r['col'], ['Testing', 'QA', 'Verify', 'Staging', 'Review'], true), 'position' => 1], ['body' => 'Uji & review', 'done' => $done, 'position' => 2], ['body' => 'Dokumentasi singkat', 'done' => $done, 'position' => 3]]);
            }
            foreach ($r['sub'] ?? [] as $i => $st) {
                $this->tasks->create($p, $this->tasks->validate($p, ['title' => $st, 'parent_id' => $t->id, 'assignee_id' => $who->id], false), $who);
            }
            if (! empty($r['log'])) {
                $left = $r['log'];
                for ($i = 0; $left > 0 && $i < 6; $i++) {
                    $m = min($left, (int) (mt_rand(60, 240) / 15) * 15);
                    $t->timeLogs()->create(['user_id' => $who->id, 'work_date' => today()->subDays(mt_rand(0, 13))->toDateString(), 'minutes' => $m, 'note' => ['Implementasi', 'Review kode', 'Diskusi dengan tim', 'Perbaikan bug kecil', null][mt_rand(0, 4)]]);
                    $left -= $m;
                }
            }
        }
        foreach ($made as [$t, $r]) {
            if ($r['col'] !== $p->columns()->orderBy('position')->first()->name) {
                try {
                    $this->flow->move($t->fresh(['column', 'project']), $col($r['col']), null);
                } catch (\Throwable $e) {
                    $this->cmd->warn("  {$s['key']} {$r['t']}: ".$e->getMessage());
                }
            }
            if (! empty($r['blk'])) {
                $t->update(['blocked' => true, 'blocked_reason' => $r['blk']]);
            }
        }
        $this->backdate($p, $made);
        $this->sprintLifecycle($p, $sprints, $s);
        $this->conversations($p, $made, $s);
        $this->history($p, $s, $sprints);
        foreach ($s['retros'] ?? [] as [$si, $kind, $body]) {
            Retrospective::create(['sprint_id' => $sprints[$si]->id, 'user_id' => $owner->id, 'kind' => $kind, 'body' => $body]);
        }
        foreach ($s['standups'] ?? [] as $who => [$y, $t, $b]) {
            DailyUpdate::create(['project_id' => $p->id, 'user_id' => $this->u[$who]->id, 'update_date' => today()->toDateString(), 'yesterday' => $y, 'today' => $t, 'blockers' => $b]);
            DailyUpdate::create(['project_id' => $p->id, 'user_id' => $this->u[$who]->id, 'update_date' => today()->subDay()->toDateString(), 'yesterday' => 'Lanjutan tugas minggu lalu', 'today' => $y, 'blockers' => null]);
        }
        // Aturan kolom dipasang SETELAH data masuk agar pemindahan awal tidak terhalang.
        match ($s['key']) {
            'MOB' => [$col('In Progress')->update(['require_assignee' => true, 'wip_limit' => 6]), $col('Done')->update(['require_checklist' => true])],
            'BUG' => $col('Fixing')->update(['wip_limit' => 4, 'require_assignee' => true]),
            'REL' => $col('Released')->update(['lead_only' => true]),
            'OPS' => $col('In Progress')->update(['wip_limit' => 3]),
            default => null,
        };
        if (($s['status'] ?? 'active') !== 'active') {
            $p->update(['status' => $s['status']]);
        }
        ActivityLog::create(['project_id' => $p->id, 'user_id' => $owner->id, 'action' => 'project', 'detail' => 'Proyek contoh dibuat']);
        $this->snaps->take($p);

        return $p;
    }

    private function lastColumn(Project $p): string
    {
        return $p->columns()->orderByDesc('position')->first()->name;
    }

    /** Isi ulang tanggal supaya cycle/lead time, throughput, dan "waktu per kolom" bermakna. */
    private function backdate(Project $p, array $made): void
    {
        foreach ($made as [$t, $r]) {
            $age = $r['age'] ?? (isset($r['done_ago']) ? $r['done_ago'] + 8 : 12);
            $created = now()->subDays($age)->subHours(mt_rand(0, 20));
            $up = ['created_at' => $created];
            $doing = ! in_array($r['col'], [$p->columns()->orderBy('position')->first()->name], true);
            if (isset($r['done_ago'])) {
                $completed = now()->subDays($r['done_ago'])->subHours(mt_rand(0, 8));
                $started = $completed->copy()->subDays(mt_rand(2, 7));
                $up += ['completed_at' => $completed, 'started_at' => $started, 'column_entered_at' => $completed];
            } elseif ($doing) {
                $up += ['started_at' => now()->subDays(mt_rand(1, min(9, max(1, $age)))), 'column_entered_at' => now()->subDays(mt_rand(0, 4))];
            }
            DB::table('tasks')->where('id', $t->id)->update($up);
            // Bangun ulang riwayat kolom: tugas "berjalan" melewati tiap kolom dari awal sampai kolom sekarang (untuk grafik waktu per kolom).
            TaskStatusHistory::where('task_id', $t->id)->delete();
            $cols = $p->columns()->orderBy('position')->get();
            $target = $cols->search(fn ($c) => $c->name === $r['col']);
            if ($target > 0) {
                $end = $up['completed_at'] ?? now();
                $start = $created->copy()->addHours(mt_rand(1, 12));
                $span = max(7200, (int) abs($end->diffInSeconds($start, true)));
                $weights = $cols->take($target)->map(fn ($c) => $c->category === 'todo' ? 1 : mt_rand(2, 5))->all();
                $sum = array_sum($weights);
                $at = $start->copy();
                foreach ($weights as $i => $w) {
                    $secs = (int) ($span * $w / $sum);
                    $at = $at->copy()->addSeconds($secs);
                    DB::table('task_status_history')->insert(['task_id' => $t->id, 'project_id' => $p->id, 'from_column_id' => $cols[$i]->id, 'to_column_id' => $cols[$i + 1]->id,
                        'user_id' => $this->u[$r['who'] ?? 'admin']->id ?? null, 'seconds_in_from' => $secs, 'moved_at' => $at]);
                }
            }
        }
    }

    private function sprintLifecycle(Project $p, array $sprints, array $s): void
    {
        $owner = $this->u[$s['owner']];
        foreach ($s['sprints'] as $i => [$n, $goal, $state, $a, $b]) {
            if ($state === 'planned') {
                continue;
            }
            $sp = $sprints[$i]->fresh();
            $this->sprints->start($sp, $owner);
            $sp->update(['start_date' => today()->addDays($a)->toDateString(), 'end_date' => today()->addDays($b)->toDateString(), 'started_at' => now()->addDays($a)]);
            if ($state === 'closed') {
                $this->sprints->close($sp->fresh(), 'backlog', $owner);
                $sp->refresh()->update(['closed_at' => now()->addDays($b)]);
            }
        }
    }

    private function conversations(Project $p, array $made, array $s): void
    {
        $pick = fn () => collect($made)->filter(fn ($m) => ! empty($m[1]['who']) && $m[1]['col'] !== $this->lastColumn($p))->values();
        $open = $pick();
        $texts = ['Sudah saya cek, sepertinya terkait konfigurasi. Saya lanjutkan.', 'Perlu keputusan produk dulu sebelum dikerjakan.', 'Sudah naik ke staging, mohon dites.', 'Estimasi saya naik karena ada ketergantungan baru.', 'Terima kasih, sudah sesuai harapan.'];
        $members = array_keys($s['members']);
        foreach ($open->take(8) as $i => [$t, $r]) {
            $author = $this->u[$members[$i % max(1, count($members) - 1)]];
            $mention = $r['who'];
            Comment::create(['task_id' => $t->id, 'user_id' => $author->id, 'body' => "@{$mention} ".$texts[$i % count($texts)], 'created_at' => now()->subHours(mt_rand(2, 90))]);
            if ($i % 2 === 0) {
                Comment::create(['task_id' => $t->id, 'user_id' => $this->u[$r['who']]->id, 'body' => $texts[($i + 2) % count($texts)], 'created_at' => now()->subHours(mt_rand(1, 40))]);
            }
        }
        // Delegasi: dua tugas yang masih berjalan dilimpahkan.
        $d = $open->filter(fn ($m) => $m[1]['col'] !== $p->columns()->orderBy('position')->first()->name)->take(2)->values();
        foreach ($d as $i => [$t, $r]) {
            $to = collect($s['members'])->except([$r['who'], 'hendra'])->keys()->reject(fn ($k) => $k === 'hendra' || ($s['members'][$k] ?? '') === 'viewer')->values();
            if ($to->isNotEmpty()) {
                try {
                    $this->tasks->delegate($t->fresh('project'), $this->u[$to[$i % $to->count()]]->id, ['Tolong ambil alih, saya fokus ke rilis.', 'Anda lebih paham modul ini, mohon lanjutkan.'][$i % 2], $this->u[$r['who']]);
                } catch (\Throwable $e) {
                    $this->cmd->warn('  delegasi: '.$e->getMessage());
                }
            }
        }
    }

    /** Riwayat progres 28 hari (sintetis) agar burndown, tren, dan CFD punya bentuk; hari ini dihitung nyata oleh take(). */
    private function history(Project $p, array $s, array $sprints): void
    {
        $map = app(ProgressService::class)->forProject($p);
        $now = $map->project();
        $activeIdx = collect($s['sprints'])->search(fn ($x) => $x[2] === 'active');
        $days = 28;
        $elapsed = $activeIdx !== false ? max(1, abs($s['sprints'][$activeIdx][3])) : 0;
        $commit = $cur = 0;
        if ($activeIdx !== false) {
            $sp = $sprints[$activeIdx]->fresh();
            $commit = (float) ($sp->committed_points ?? $map->sprint($sp->id)['total']);
            $cur = (float) $map->sprint($sp->id)['remaining'];
        }
        for ($i = $days; $i >= 1; $i--) {
            $f = 1 - $i / ($days + 2);
            $grow = 0.8 + 0.2 * (1 - $i / $days);
            $perCol = $map->columns->mapWithKeys(fn ($c) => [$c->id => (int) round($map->workItems()->where('column_id', $c->id)->count() * ($c->category === 'done' ? $f : (1 - 0.3 * $f)))])->all();
            $inSprint = $activeIdx !== false && $i <= $elapsed;
            $remain = null;
            if ($inSprint) {
                $d = $elapsed - $i;                                  // hari ke-berapa sejak sprint mulai
                $remain = round(max(0, $commit + ($cur - $commit) * ($d / $elapsed) + ($d > 0 ? mt_rand(-2, 2) : 0)), 1);
            }
            ProgressSnapshot::updateOrCreate(['project_id' => $p->id, 'snap_date' => today()->subDays($i)->toDateString()], [
                'total_points' => round($now['total'] * $grow, 1), 'done_points' => round($now['done'] * $f, 1), 'total_tasks' => max(1, (int) round($now['count'] * $grow)),
                'done_tasks' => (int) round($now['done_count'] * $f), 'sprint_remaining' => $remain, 'sprint_id' => $inSprint ? $sprints[$activeIdx]->id : null, 'per_column' => $perCol]);
        }
    }

    /** Hal lintas proyek: notifikasi, filter tersimpan, aktivitas. */
    private function extras(): void
    {
        $admin = $this->u['admin'];
        $first = fn (string $k) => Task::whereHas('project', fn ($q) => $q->where('key', $k))->where('type', '!=', 'epic')->orderBy('id');
        foreach ([
            ['mention', 'Fajar menyebut Anda di MOB', 'Mohon cek PR autentikasi ulang', 'MOB', 'unread'],
            ['assigned', 'Andi mendelegasikan tugas kepada Anda', 'Pesan: Tolong cek sebelum demo klien', 'BUG', 'unread'],
            ['blocked', 'Tugas diblokir: Notifikasi push status cuti', 'Menunggu sertifikat APNs dari tim infrastruktur', 'MOB', 'unread'],
            ['automation', 'Terlambat → ingatkan assignee', 'Autentikasi ulang sebelum lihat gaji melewati due date', 'MOB', 'read'],
            ['comment', 'Budi berkomentar di BUG', 'Replika DB sudah diminta ke infrastruktur', 'BUG', 'read'],
        ] as [$type, $title, $body, $key, $state]) {
            $t = $first($key)->first();
            Notification::create(['user_id' => $admin->id, 'type' => $type, 'title' => $title, 'body' => $body, 'url' => $t ? route('tasks.show', $t) : null, 'read_at' => $state === 'read' ? now()->subHours(5) : null, 'created_at' => now()->subHours(mt_rand(1, 30))]);
        }
        foreach ([['MOB', 'Tugas saya yang terlambat', 'mine=1&overdue=1'], ['MOB', 'Bug yang masih terbuka', 'type=bug'], ['BUG', 'Prioritas mendesak', 'priority=urgent'], ['REL', 'Sedang diblokir', 'blocked=1']] as [$k, $n, $q]) {
            $p = Project::where('key', $k)->first();
            if ($p) {
                SavedFilter::updateOrCreate(['user_id' => $admin->id, 'project_id' => $p->id, 'name' => $n], ['query' => $q]);
            }
        }
        // Nilai field kustom pada beberapa tugas.
        foreach ([['MOB', 'Versi rilis', 'v1.0', 6], ['MOB', 'Link desain', 'https://figma.example/mob-absensi', 3], ['REL', 'Lingkungan uji', 'Staging', 4], ['BUG', 'Dampak pengguna', 'Tinggi', 5]] as [$k, $fn, $val, $n]) {
            $p = Project::where('key', $k)->first();
            $f = $p ? CustomField::where('project_id', $p->id)->where('name', $fn)->first() : null;
            if ($f) {
                foreach (Task::where('project_id', $p->id)->where('type', '!=', 'epic')->orderBy('id')->limit($n)->get() as $t) {
                    DB::table('custom_field_values')->updateOrInsert(['task_id' => $t->id, 'custom_field_id' => $f->id], ['value' => $val]);
                }
            }
        }
    }
}
