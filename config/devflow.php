<?php

return [
    // Metode kerja proyek.
    'methods' => ['kanban' => 'Kanban', 'scrum' => 'Scrum (sprint)', 'hybrid' => 'Hybrid'],

    // Dasar perhitungan progres proyek/epic/sprint.
    'bases' => ['points' => 'Story point', 'count' => 'Jumlah tugas', 'hours' => 'Jam estimasi'],

    // Tipe tugas: kode => [nama, ikon bootstrap-icons, warna]
    'types' => [
        'epic' => ['Epic', 'bi-lightning-charge-fill', '#7c3aed'],
        'story' => ['Story', 'bi-bookmark-fill', '#16a34a'],
        'task' => ['Task', 'bi-check2-square', '#2563eb'],
        'bug' => ['Bug', 'bi-bug-fill', '#dc2626'],
        'subtask' => ['Subtask', 'bi-diagram-2-fill', '#64748b'],
    ],

    // Prioritas: kode => [nama, warna, bobot urutan]
    'priorities' => [
        'urgent' => ['Mendesak', '#dc2626', 4],
        'high' => ['Tinggi', '#ea580c', 3],
        'medium' => ['Sedang', '#ca8a04', 2],
        'low' => ['Rendah', '#64748b', 1],
    ],

    // Peran di dalam proyek (terpisah dari level Portal).
    'project_roles' => ['owner' => 'Owner', 'lead' => 'Lead', 'dev' => 'Developer', 'qa' => 'QA', 'viewer' => 'Pengamat'],

    // Status proyek.
    'project_statuses' => ['active' => 'Aktif', 'on_hold' => 'Ditahan', 'completed' => 'Selesai', 'archived' => 'Arsip'],

    // Kategori kolom alur kerja: todo = belum mulai, doing = berjalan, done = dianggap selesai.
    'categories' => ['todo' => 'Belum mulai', 'doing' => 'Berjalan', 'done' => 'Selesai'],

    // Template alur kerja: kode => [nama, deskripsi, metode bawaan, kolom [nama, kategori, progres%, warna, wip]]
    'templates' => [
        'kanban' => ['Kanban sederhana', 'To Do → In Progress → Review → Done. Cocok untuk pekerjaan berkelanjutan.', 'kanban', [
            ['To Do', 'todo', 0, '#64748b', null], ['In Progress', 'doing', 30, '#2563eb', null], ['Review', 'doing', 80, '#ca8a04', null], ['Done', 'done', 100, '#16a34a', null],
        ]],
        'scrum' => ['Scrum', 'Backlog dan sprint dengan kolom Ready, Dev, Testing. Cocok untuk rilis berkala.', 'scrum', [
            ['Backlog', 'todo', 0, '#64748b', null], ['Ready', 'todo', 5, '#0891b2', null], ['In Progress', 'doing', 35, '#2563eb', 5], ['Testing', 'doing', 75, '#ca8a04', null], ['Done', 'done', 100, '#16a34a', null],
        ]],
        'bug' => ['Bug triage', 'Alur penanganan bug: Reported → Triage → Fixing → Verify → Closed.', 'kanban', [
            ['Reported', 'todo', 0, '#dc2626', null], ['Triage', 'todo', 10, '#ea580c', null], ['Fixing', 'doing', 40, '#2563eb', 4], ['Verify', 'doing', 80, '#ca8a04', null], ['Closed', 'done', 100, '#16a34a', null],
        ]],
        'release' => ['Release / QA', 'Alur rilis: Planned → Development → QA → Staging → Released.', 'hybrid', [
            ['Planned', 'todo', 0, '#64748b', null], ['Development', 'doing', 30, '#2563eb', null], ['QA', 'doing', 60, '#ca8a04', null], ['Staging', 'doing', 85, '#7c3aed', null], ['Released', 'done', 100, '#16a34a', null],
        ]],
        'custom' => ['Kosong (atur sendiri)', 'Mulai dengan dua kolom, tambah sesuai kebutuhan tim.', 'kanban', [
            ['Antrian', 'todo', 0, '#64748b', null], ['Selesai', 'done', 100, '#16a34a', null],
        ]],
    ],

    // Otomasi "Jika ... maka ...".
    'triggers' => [
        'moved_to' => 'Tugas dipindah ke kolom',
        'subtasks_done' => 'Semua subtask selesai',
        'overdue' => 'Tugas melewati due date',
        'blocked' => 'Tugas ditandai blocked',
    ],
    'actions' => [
        'move_to' => 'Pindahkan tugas ke kolom',
        'set_priority' => 'Ubah prioritas jadi',
        'add_label' => 'Tambahkan label',
        'assign' => 'Tugaskan ke anggota',
        'notify_lead' => 'Beri tahu Owner/Lead proyek',
        'notify_assignee' => 'Beri tahu assignee',
    ],

    'units' => ['points' => 'poin', 'count' => 'tugas', 'hours' => 'jam'],

    // Batas ukuran lampiran (KB) dan ekstensi yang boleh diunggah.
    'max_upload_kb' => 10240,
    'upload_ext' => ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'txt', 'csv', 'md', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'log', 'json'],

    // Jumlah hari tugas yang berada di satu kolom sebelum dianggap "mandek".
    'stale_days' => 5,
];
