<?php

namespace Tests\Feature;

use App\Models\ChecklistItem;
use App\Models\Comment;
use App\Models\Label;
use App\Models\ProjectMember;
use App\Models\Sprint;
use App\Models\TimeLog;
use App\Models\AutomationRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pengguna yang bukan anggota tidak boleh menyentuh objek turunan proyek lain lewat ID-nya. */
class IdorTest extends TestCase
{
    use RefreshDatabase;

    public function test_child_objects_of_other_projects_are_unreachable(): void
    {
        $owner = $this->makeUser('Pemilik', 'manager');
        $p = $this->makeProject($owner);
        $t = $this->rawTask($p, 'Tugas privat');
        $c = Comment::create(['task_id' => $t->id, 'user_id' => $owner->id, 'body' => 'rahasia']);
        $ci = ChecklistItem::create(['task_id' => $t->id, 'body' => 'cek', 'position' => 0]);
        $tl = TimeLog::create(['task_id' => $t->id, 'user_id' => $owner->id, 'minutes' => 30, 'work_date' => now()->toDateString()]);
        $lb = Label::create(['project_id' => $p->id, 'name' => 'x', 'color' => '#111111']);
        $sp = Sprint::create(['project_id' => $p->id, 'name' => 'S1', 'status' => 'planned']);
        $member = ProjectMember::where('project_id', $p->id)->firstOrFail();
        $col = $this->col($p, 'To Do');
        $rule = AutomationRule::create(['project_id' => $p->id, 'name' => 'r', 'trigger' => 'moved_to', 'action' => 'notify_lead', 'active' => true]);

        $this->actingAsRole('member', '78', 'Penyusup');

        $this->ajax('delete', route('comments.destroy', $c))->assertNotFound();
        $this->ajax('put', route('checklist.update', $ci))->assertNotFound();
        $this->ajax('delete', route('checklist.destroy', $ci))->assertNotFound();
        $this->ajax('delete', route('time.destroy', $tl))->assertNotFound();
        $this->ajax('delete', route('labels.destroy', $lb))->assertNotFound();
        $this->ajax('put', route('columns.update', $col), ['name' => 'Diretas'])->assertNotFound();
        $this->ajax('delete', route('columns.destroy', $col))->assertNotFound();
        $this->ajax('put', route('members.update', $member), ['role' => 'viewer'])->assertNotFound();
        $this->ajax('delete', route('members.destroy', $member))->assertNotFound();
        $this->ajax('delete', route('automations.destroy', $rule))->assertNotFound();
        $this->ajax('put', route('sprints.update', $sp), ['name' => 'Diretas'])->assertNotFound();
        $this->ajax('post', route('sprints.start', $sp))->assertNotFound();
        $this->ajax('delete', route('sprints.destroy', $sp))->assertNotFound();
        $this->get(route('sprints.show', $sp))->assertNotFound();
        $this->ajax('post', route('tasks.comment', $t), ['body' => 'x'])->assertNotFound();
        $this->ajax('post', route('checklist.store', $t), ['body' => 'x'])->assertNotFound();
        $this->ajax('post', route('time.store', $t), ['minutes' => 5, 'work_date' => now()->toDateString()])->assertNotFound();

        $this->assertSame('Pemilik', $member->fresh()->user->name);
        $this->assertSame('To Do', $col->fresh()->name);
        $this->assertDatabaseHas('comments', ['id' => $c->id]);
        $this->assertDatabaseHas('sprints', ['id' => $sp->id, 'name' => 'S1']);

        foreach (['portofolio', 'proyek', 'sprint', 'terlambat', 'timesheet', 'bug'] as $r) {
            $res = $this->get(route('reports.download', [$r, 'xlsx', 'project' => $p->id, 'sprint' => $sp->id]));
            $this->assertContains($res->getStatusCode(), [200, 403, 404, 422], "laporan $r");
            $this->assertStringNotContainsString('Tugas privat', $res->getContent(), "laporan $r membocorkan tugas proyek lain");
        }
    }

    public function test_notification_redirect_rejects_lookalike_host(): void
    {
        $u = $this->actingAsRole('member', '79', 'Penerima');
        $n = \App\Models\Notification::create(['user_id' => $u->id, 'type' => 'x', 'title' => 't', 'url' => url('/').'.evil.example/x']);
        $this->get(route('notifications.open', $n))->assertRedirect(route('notifications.index'));
    }
}
