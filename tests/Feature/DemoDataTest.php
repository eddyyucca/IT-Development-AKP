<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

/** Data contoh lengkap harus idempoten dan setiap halaman/laporan harus tampil untuk SEMUA proyek contoh. */
class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_is_complete_idempotent_and_every_page_renders(): void
    {
        $this->assertSame(0, Artisan::call('devflow:demo'));
        $counts = [Project::count(), Task::count(), Sprint::count(), \App\Models\Comment::count(), \App\Models\TimeLog::count()];
        $this->assertSame(6, $counts[0]);
        $this->assertGreaterThan(70, $counts[1]);
        $this->assertGreaterThanOrEqual(6, $counts[2]);

        Artisan::call('devflow:demo');
        $this->assertSame($counts, [Project::count(), Task::count(), Sprint::count(), \App\Models\Comment::count(), \App\Models\TimeLog::count()], 'menjalankan ulang tidak boleh menggandakan data');

        // Fitur yang harus tercakup oleh data.
        $this->assertTrue(Sprint::where('status', 'closed')->whereNotNull('completed_points')->exists(), 'sprint selesai untuk velocity');
        $this->assertTrue(Task::where('blocked', true)->exists());
        $this->assertTrue(Task::whereNotNull('delegated_by_id')->exists());
        $this->assertTrue(Task::whereNotNull('parent_id')->exists());
        $this->assertTrue(Task::where('type', 'bug')->exists());
        $this->assertTrue(Project::where('status', 'archived')->exists());
        $this->assertTrue(Project::where('progress_basis', 'hours')->exists() && Project::where('method', 'kanban')->exists() && Project::where('method', 'scrum')->exists());
        $this->assertGreaterThan(0, \App\Models\Retrospective::count());
        $this->assertGreaterThan(0, \App\Models\DailyUpdate::count());
        $this->assertGreaterThan(0, \App\Models\SavedFilter::count());
        $this->assertGreaterThan(0, \Illuminate\Support\Facades\DB::table('custom_field_values')->count());

        $this->actingAsRole('admin', '1', 'Admin');
        foreach (['/', '/proyek', '/laporan', '/notifikasi', '/dokumentasi'] as $u) {
            $this->get($u)->assertOk();
        }
        foreach (Project::all() as $p) {
            foreach (['projects.show', 'projects.board', 'projects.list', 'projects.backlog', 'projects.timeline', 'projects.calendar', 'projects.standup', 'projects.settings'] as $r) {
                $this->get(route($r, $p))->assertOk();
            }
            foreach ($p->sprints as $s) {
                $this->get(route('sprints.show', $s))->assertOk();
            }
            foreach ($p->tasks()->limit(6)->get() as $t) {
                $this->get(route('tasks.show', $t))->assertOk();
            }
            $this->get(route('projects.board', [$p, 'lane' => 'assignee']))->assertOk();
            $this->get(route('projects.list', [$p, 'sort' => 'priority', 'dir' => 'asc', 'overdue' => 1]))->assertOk();
        }
        foreach (['portofolio', 'produktivitas', 'terlambat', 'timesheet', 'bug'] as $r) {
            foreach (['xlsx', 'pdf'] as $f) {
                $this->get(route('reports.download', [$r, $f]))->assertOk();
            }
        }
        $sprint = Sprint::where('status', 'closed')->first();
        foreach (['xlsx', 'pdf'] as $f) {
            $this->get(route('reports.download', ['proyek', $f, 'project' => $sprint->project_id]))->assertOk();
            $this->get(route('reports.download', ['sprint', $f, 'sprint' => $sprint->id]))->assertOk();
        }
    }
}
