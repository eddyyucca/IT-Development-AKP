<?php

/*
 * Level (peran) yang disediakan DevFlow. AKPSatu membaca daftar ini otomatis (Modul > Atur > Deteksi level).
 * Kode (kiri) dipakai di kode: ->middleware('portal.role:admin,manager'). Jangan diubah setelah ada pengguna yang memakainya.
 * Level Portal menentukan hak global; peran di dalam proyek (owner/lead/dev/qa/viewer) diatur di DevFlow sendiri.
 */
return [
    'except' => ['up'],

    'roles' => [
        'admin' => ['Administrator', 'Melihat dan mengelola semua proyek, anggota, dan laporan.'],
        'manager' => ['Manajer', 'Membuat proyek, melihat semua proyek dan dashboard lintas proyek, serta mengunduh laporan.'],
        'member' => ['Anggota tim', 'Bekerja di proyek tempat ia menjadi anggota.'],
        'viewer' => ['Hanya lihat', 'Melihat proyek tempat ia menjadi anggota tanpa bisa mengubah apa pun.'],
    ],
];
