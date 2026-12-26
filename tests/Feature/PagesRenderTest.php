<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Setiap halaman utama tampil (200) pada data yang lengkap, memuat tombol Kembali dan layar memuat, dan semua laporan bisa diunduh. */
class PagesRenderTest extends TestCase
{
    use RefreshDatabase;

    private function seedRich(): array
    {
        $me = $this->actingAsRole('admin');
        $p = $this->makeProject($me, ['start_date' => today()->subDays(5), 'due_date' => today()->addDays(40)]);
        $dewi = $this->makeUser('Dewi Dev');
        $this->join($p, $dewi);
        $p->labels()->create(['name' => 'Backend', 'color' => '#7c3aed']);
        $p->customFields()->create(['name' => 'Ukuran', 'type' => 'select', 'options' => ['S', 'M', 'L'], 'position' => 1]);
        $s = $p->sprints()->create(['name' => 'Sprint 1', 'goal' => 'Rilis awal', 'status' => 'planned', 'end_date' => today()->addDays(10)]);
        $p->sprints()->create(['name' => 'Sprint 2', 'status' => 'planned']);

        $q = fn (string $text, array $extra = []) => $this->ajax('post', route('tasks.quick', $p), ['text' => $text] + $extra)->assertOk();
        $q('Epic Login #epic');
        $epic = Task::where('type', 'epic')->firstOrFail();
        $q('Buat form @dewi !tinggi #backend 5sp', ['sprint_id' => $s->id, 'epic_id' => $epic->id]);
        $q('Perbaiki bug #bug besok 2sp', ['sprint_id' => $s->id]);
        $q('Backlog item 3sp');
        $task = Task::where('title', 'Buat form')->firstOrFail();
        $task->update(['due_date' => today()->subDays(2), 'start_date' => today()->subDays(6)]);
        $q('Subtask satu', ['parent_id' => $task->id]);
        $this->ajax('post', route('checklist.store', $task), ['body' => "a\nb"])->assertOk();
        $this->ajax('post', route('tasks.comment', $task), ['body' => 'Halo @dewi tolong cek'])->assertOk();
        $this->ajax('post', route('time.store', $task), ['duration' => '1j30m', 'note' => 'coding'])->assertOk();
        $this->ajax('put', route('tasks.update', $task), ['fields' => [$p->customFields()->first()->id => 'M']])->assertOk();
        $this->ajax('post', route('tasks.move', $task), ['column_id' => $this->col($p, 'In Progress')->id])->assertOk();
        $this->ajax('post', route('sprints.start', $s), [])->assertOk();
        $this->ajax('post', route('projects.standup.save', $p), ['yesterday' => 'a', 'today' => 'b', 'blockers' => 'c'])->assertOk();
        $this->ajax('post', route('retros.store', $s), ['kind' => 'good', 'body' => 'Kolaborasi bagus'])->assertOk();
        $p->automations()->create(['name' => 'Aturan', 'trigger' => 'overdue', 'action' => 'notify_lead']);
        $this->artisan('devflow:daily')->assertSuccessful();

        return [$me, $p->fresh(), $s->fresh(), $task->fresh(), $epic];
    }

    public function test_all_pages_render_with_back_button_and_loading_overlay(): void
    {
        [$me, $p, $s, $task] = $this->seedRich();
        $urls = [
            route('dashboard.index'), route('projects.index'), route('projects.index', ['status' => 'all', 'q' => 'Web']), route('projects.create'), route('projects.show', $p), route('projects.settings', $p),
            route('projects.board', $p), route('projects.board', [$p, 'lane' => 'assignee']), route('projects.board', [$p, 'lane' => 'epic', 'semua' => 1]), route('projects.board', [$p, 'sprint' => 'all', 'mine' => 1, 'overdue' => 1, 'blocked' => 1, 'q' => 'form', 'priority' => 'high', 'type' => 'task']),
            route('projects.list', $p), route('projects.list', [$p, 'sort' => 'priority', 'dir' => 'asc']), route('projects.list', [$p, 'sort' => 'assignee']), route('projects.list', [$p, 'sort' => 'status', 'assignee' => 'none']),
            route('projects.backlog', $p), route('projects.timeline', $p), route('projects.calendar', $p), route('projects.calendar', [$p, 'bulan' => '2027-02']), route('projects.standup', $p),
            route('sprints.show', $s), route('reports.index'), route('notifications.index'), route('tasks.show', $task),
        ];
        foreach ($urls as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('pageLoading', $html, $url);
            if ($url !== route('dashboard.index')) {
                $this->assertStringContainsString('data-back', $html, $url);
            }
        }
        $this->get(route('projects.board', $p))->assertSee('Buat form')->assertSee('Sprint 1');
        $this->get(route('tasks.show', $task), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('Halo')->assertSee('1j 30m')->assertSee('data-update-url', false);
        $this->get(route('search', ['q' => $p->key.'-2']))->assertOk()->assertJsonCount(1, 'tasks');
        $this->get(route('search'))->assertOk()->assertJsonCount(1, 'projects');
    }

    public function test_every_report_downloads_as_excel_and_pdf(): void
    {
        [$me, $p, $s] = $this->seedRich();
        $params = ['portofolio' => [], 'proyek' => ['project' => $p->id], 'sprint' => ['sprint' => $s->id], 'produktivitas' => ['project' => $p->id], 'terlambat' => [], 'timesheet' => ['from' => today()->subDays(7)->toDateString(), 'to' => today()->toDateString()], 'bug' => []];
        foreach ($params as $name => $q) {
            $x = $this->get(route('reports.download', [$name, 'xlsx'] + $q))->assertOk();
            $this->assertStringContainsString('spreadsheetml', $x->headers->get('Content-Type'), $name);
            $this->assertStringStartsWith('PK', $x->getContent(), $name);
            $f = $this->get(route('reports.download', [$name, 'pdf'] + $q))->assertOk();
            $this->assertSame('application/pdf', $f->headers->get('Content-Type'), $name);
        }
        $this->get(route('reports.download', ['proyek', 'pdf']))->assertStatus(422);    // proyek wajib dipilih
        $this->get(route('reports.download', ['rahasia', 'pdf']))->assertNotFound();
    }

    public function test_reports_are_scoped_to_visible_projects(): void
    {
        [$me, $p] = $this->seedRich();
        $this->actingAsRole('member', '55', 'Orang Luar');
        $this->get(route('reports.download', ['proyek', 'pdf', 'project' => $p->id]))->assertNotFound();
        $this->get(route('reports.download', ['sprint', 'xlsx', 'sprint' => $p->sprints()->first()->id]))->assertNotFound();
        $this->get(route('reports.download', ['terlambat', 'xlsx']))->assertOk();   // kosong, tetapi tidak membocorkan proyek lain
    }

    public function test_import_csv_creates_valid_rows_and_reports_bad_ones(): void
    {
        $me = $this->actingAsRole('admin');
        $p = $this->makeProject($me);
        $csv = "judul,tipe,prioritas,assignee,kolom,poin,jam,due\nSatu,story,high,,To Do,5,8,2026-12-31\nDua,bug,ngawur,,,,,\n,task,low,,,,,\nTiga,task,low,orang@tidak.ada,,,,\n";
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('t.csv', $csv);
        $r = $this->post(route('import.store', $p), ['file' => $file], ['Accept' => 'application/json'])->assertOk();
        $this->assertSame(1, Task::count());
        $this->assertCount(3, $r->json('errors'));
        $this->get(route('import.template'))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
