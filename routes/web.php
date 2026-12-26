<?php

use App\Http\Controllers\BoardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SprintController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\WorkflowController;
use Illuminate\Support\Facades\Route;

/*
 * Semua pengguna login lewat Portal (SSO) otomatis untuk seluruh route (lihat config/sso.php).
 * Hak akses dua lapis: level Portal (admin/manager/member/viewer) dan peran di proyek; diperiksa di tiap controller (App\Support\Access).
 * Route anak (kolom, label, tugas, ...) memakai id sendiri; proyeknya dibaca dari data itu, lalu diperiksa hak aksesnya.
 */
Route::middleware('devflow.user')->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('dashboard.index');
    Route::get('cari', SearchController::class)->name('search');

    // Proyek
    Route::get('proyek', [ProjectController::class, 'index'])->name('projects.index');
    Route::get('proyek/baru', [ProjectController::class, 'create'])->name('projects.create');
    Route::post('proyek', [ProjectController::class, 'store'])->name('projects.store');
    Route::get('proyek/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::get('proyek/{project}/pengaturan', [ProjectController::class, 'settings'])->name('projects.settings');
    Route::put('proyek/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::delete('proyek/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    Route::post('proyek/{project}/salin', [ProjectController::class, 'duplicate'])->name('projects.duplicate');
    Route::post('proyek/{project}/anggota', [ProjectController::class, 'addMember'])->name('members.store');
    Route::put('anggota/{member}', [ProjectController::class, 'updateMember'])->name('members.update');
    Route::delete('anggota/{member}', [ProjectController::class, 'removeMember'])->name('members.destroy');

    // Tampilan data
    Route::get('proyek/{project}/papan', [BoardController::class, 'board'])->name('projects.board');
    Route::get('proyek/{project}/daftar', [BoardController::class, 'list'])->name('projects.list');
    Route::get('proyek/{project}/backlog', [BoardController::class, 'backlog'])->name('projects.backlog');
    Route::get('proyek/{project}/timeline', [BoardController::class, 'timeline'])->name('projects.timeline');
    Route::get('proyek/{project}/kalender', [BoardController::class, 'calendar'])->name('projects.calendar');
    Route::get('proyek/{project}/standup', [BoardController::class, 'standup'])->name('projects.standup');
    Route::post('proyek/{project}/standup', [BoardController::class, 'saveStandup'])->name('projects.standup.save');

    // Tugas
    Route::post('proyek/{project}/tugas', [TaskController::class, 'store'])->name('tasks.store');
    Route::post('proyek/{project}/tugas/cepat', [TaskController::class, 'quick'])->name('tasks.quick');
    Route::get('tugas/{task}', [TaskController::class, 'show'])->name('tasks.show');
    Route::put('tugas/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::post('tugas/{task}/delegasi', [TaskController::class, 'delegate'])->name('tasks.delegate');
    Route::post('tugas/{task}/pindah', [TaskController::class, 'move'])->name('tasks.move');
    Route::delete('tugas/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');
    Route::post('tugas/{id}/pulihkan', [TaskController::class, 'restore'])->whereNumber('id')->name('tasks.restore');
    Route::post('tugas/{task}/komentar', [TaskController::class, 'comment'])->name('tasks.comment');
    Route::delete('komentar/{comment}', [TaskController::class, 'deleteComment'])->name('comments.destroy');
    Route::post('tugas/{task}/checklist', [TaskController::class, 'addChecklist'])->name('checklist.store');
    Route::put('checklist/{item}', [TaskController::class, 'toggleChecklist'])->name('checklist.update');
    Route::delete('checklist/{item}', [TaskController::class, 'deleteChecklist'])->name('checklist.destroy');
    Route::post('tugas/{task}/waktu', [TaskController::class, 'logTime'])->name('time.store');
    Route::delete('waktu/{log}', [TaskController::class, 'deleteTime'])->name('time.destroy');
    Route::post('tugas/{task}/lampiran', [TaskController::class, 'attach'])->name('attachments.store');
    Route::get('lampiran/{attachment}', [TaskController::class, 'download'])->name('attachments.download');
    Route::delete('lampiran/{attachment}', [TaskController::class, 'deleteAttachment'])->name('attachments.destroy');
    Route::get('impor/template.csv', [ImportController::class, 'template'])->name('import.template');
    Route::post('proyek/{project}/impor', [ImportController::class, 'import'])->name('import.store');

    // Sprint
    Route::post('proyek/{project}/sprint', [SprintController::class, 'store'])->name('sprints.store');
    Route::post('proyek/{project}/sprint/pindah', [SprintController::class, 'assign'])->name('sprints.assign');
    Route::get('sprint/{sprint}', [SprintController::class, 'show'])->name('sprints.show');
    Route::put('sprint/{sprint}', [SprintController::class, 'update'])->name('sprints.update');
    Route::delete('sprint/{sprint}', [SprintController::class, 'destroy'])->name('sprints.destroy');
    Route::post('sprint/{sprint}/mulai', [SprintController::class, 'start'])->name('sprints.start');
    Route::post('sprint/{sprint}/tutup', [SprintController::class, 'close'])->name('sprints.close');
    Route::post('sprint/{sprint}/retro', [SprintController::class, 'retro'])->name('retros.store');
    Route::delete('retro/{retro}', [SprintController::class, 'deleteRetro'])->name('retros.destroy');

    // Alur kerja dan pengaturan proyek
    Route::post('proyek/{project}/kolom', [WorkflowController::class, 'addColumn'])->name('columns.store');
    Route::post('proyek/{project}/kolom/urut', [WorkflowController::class, 'reorderColumns'])->name('columns.reorder');
    Route::put('kolom/{column}', [WorkflowController::class, 'updateColumn'])->name('columns.update');
    Route::delete('kolom/{column}', [WorkflowController::class, 'deleteColumn'])->name('columns.destroy');
    Route::post('proyek/{project}/otomasi', [WorkflowController::class, 'addAutomation'])->name('automations.store');
    Route::put('otomasi/{rule}', [WorkflowController::class, 'toggleAutomation'])->name('automations.toggle');
    Route::delete('otomasi/{rule}', [WorkflowController::class, 'deleteAutomation'])->name('automations.destroy');
    Route::post('proyek/{project}/label', [WorkflowController::class, 'addLabel'])->name('labels.store');
    Route::delete('label/{label}', [WorkflowController::class, 'deleteLabel'])->name('labels.destroy');
    Route::post('proyek/{project}/bidang', [WorkflowController::class, 'addField'])->name('fields.store');
    Route::delete('bidang/{field}', [WorkflowController::class, 'deleteField'])->name('fields.destroy');
    Route::post('proyek/{project}/filter', [WorkflowController::class, 'saveFilter'])->name('filters.store');
    Route::delete('filter/{filter}', [WorkflowController::class, 'deleteFilter'])->name('filters.destroy');

    // Laporan
    Route::get('dokumentasi', [\App\Http\Controllers\DocsController::class, 'index'])->name('docs');
    Route::get('laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('laporan/{report}.{format}', [ReportController::class, 'download'])->whereIn('format', ['xlsx', 'pdf'])->name('reports.download');

    // Notifikasi
    Route::get('notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifikasi/{notification}/buka', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read');
    Route::put('notifikasi/pengaturan', [NotificationController::class, 'settings'])->name('notifications.settings');
});
