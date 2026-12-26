<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Services\ProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_quick_add_parses_and_creates_task(): void
    {
        $me = $this->actingAsRole('admin');
        $p = $this->makeProject($me);
        $budi = $this->makeUser('Budi Santoso');
        $this->join($p, $budi);
        $p->labels()->create(['name' => 'Frontend', 'color' => '#2563eb']);

        $r = $this->ajax('post', route('tasks.quick', $p), ['text' => 'Perbaiki login @budi !tinggi #bug #frontend besok 3sp'])->assertOk()->assertJsonPath('ok', true);
        $t = Task::firstOrFail();
        $this->assertSame('Perbaiki login', $t->title);
        $this->assertSame($budi->id, $t->assignee_id);
        $this->assertSame('high', $t->priority);
        $this->assertSame('bug', $t->type);
        $this->assertSame(3.0, $t->story_points);
        $this->assertSame(today()->addDay()->toDateString(), $t->due_date->toDateString());
        $this->assertCount(1, $t->labels);
        $this->assertSame(1, $t->number);
        $this->assertStringContainsString('Perbaiki login', $r->json('card'));
        $this->assertSame($this->col($p, 'To Do')->id, $t->column_id);
    }

    public function test_move_updates_history_progress_and_completion(): void
    {
        $me = $this->actingAsRole('admin');
        $p = $this->makeProject($me);
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'A 5sp']);
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'B 5sp']);
        [$a, $b] = [Task::where('number', 1)->first(), Task::where('number', 2)->first()];

        $this->ajax('post', route('tasks.move', $a), ['column_id' => $this->col($p, 'In Progress')->id])->assertOk();
        $a->refresh();
        $this->assertNotNull($a->started_at);
        $this->assertNull($a->completed_at);
        $this->assertSame(1, $a->history()->count());
        $this->assertEquals(15.0, round(app(ProgressService::class)->forProject($p)->project()['percent'], 1));   // (30*5 + 0*5) / 10

        $this->ajax('post', route('tasks.move', $a), ['column_id' => $this->col($p, 'Done')->id])->assertOk();
        $this->assertNotNull($a->fresh()->completed_at);
        $sum = app(ProgressService::class)->forProject($p)->project();
        $this->assertEquals(50.0, $sum['percent']);
        $this->assertSame(1, $sum['done_count']);
        $this->assertSame('points', $sum['basis']);
    }

    public function test_column_rules_block_invalid_moves_with_clear_message(): void
    {
        $me = $this->actingAsRole('admin');
        $p = $this->makeProject($me);
        $this->col($p, 'Review')->update(['require_assignee' => true]);
        $this->col($p, 'Done')->update(['require_checklist' => true]);
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'Tanpa orang']);
        $t = Task::firstOrFail();

        $this->ajax('post', route('tasks.move', $t), ['column_id' => $this->col($p, 'Review')->id])->assertStatus(422)->assertJsonPath('ok', false)->assertJsonFragment(['message' => 'Tugas harus punya assignee sebelum masuk "Review".']);
        $this->assertSame($this->col($p, 'To Do')->id, $t->fresh()->column_id);

        $this->ajax('put', route('tasks.update', $t), ['assignee_id' => $me->id])->assertOk();
        $t->checklist()->create(['body' => 'Uji', 'done' => false]);
        $this->ajax('post', route('tasks.move', $t), ['column_id' => $this->col($p, 'Done')->id])->assertStatus(422);
        $t->checklist()->update(['done' => true]);
        $this->ajax('post', route('tasks.move', $t), ['column_id' => $this->col($p, 'Done')->id])->assertOk();
    }

    public function test_cannot_finish_parent_with_open_subtasks_or_when_blocked(): void
    {
        $me = $this->actingAsRole('admin');
        $p = $this->makeProject($me);
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'Induk']);
        $parent = Task::firstOrFail();
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'Anak', 'parent_id' => $parent->id])->assertOk();
        $child = Task::where('parent_id', $parent->id)->firstOrFail();
        $this->assertSame('subtask', $child->type);

        $this->ajax('post', route('tasks.move', $parent), ['column_id' => $this->col($p, 'Done')->id])->assertStatus(422);
        $this->ajax('post', route('tasks.move', $child), ['column_id' => $this->col($p, 'Done')->id])->assertOk();
        $this->ajax('put', route('tasks.update', $parent), ['blocked' => true, 'blocked_reason' => 'Menunggu API'])->assertOk();
        $this->ajax('post', route('tasks.move', $parent), ['column_id' => $this->col($p, 'Done')->id])->assertStatus(422);
        $this->ajax('put', route('tasks.update', $parent), ['blocked' => false])->assertOk();
        $this->assertNull($parent->fresh()->blocked_reason);
        $this->ajax('post', route('tasks.move', $parent), ['column_id' => $this->col($p, 'Done')->id])->assertOk();
    }

    public function test_progress_uses_subtasks_and_checklist(): void
    {
        $me = $this->actingAsRole('admin');
        $p = $this->makeProject($me, ['progress_basis' => 'count']);
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'Induk']);
        $parent = Task::firstOrFail();
        foreach (['x', 'y'] as $title) {
            $this->ajax('post', route('tasks.quick', $p), ['text' => $title, 'parent_id' => $parent->id]);
        }
        $kid = Task::where('parent_id', $parent->id)->first();
        $this->ajax('post', route('tasks.move', $kid), ['column_id' => $this->col($p, 'Done')->id])->assertOk();
        $map = app(ProgressService::class)->forProject($p);
        $this->assertEquals(50.0, $map->progress($map->tasks[$parent->id]));      // 1 dari 2 subtask selesai
        $this->assertSame(1, $map->project()['count']);                            // subtask tidak dihitung terpisah
        $this->assertEquals(50.0, $map->project()['percent']);

        $this->ajax('post', route('tasks.quick', $p), ['text' => 'Solo'])->assertOk();
        $solo = Task::where('title', 'Solo')->first();
        $this->ajax('post', route('tasks.move', $solo), ['column_id' => $this->col($p, 'In Progress')->id]);
        $this->ajax('post', route('checklist.store', $solo), ['body' => "a\nb\nc\nd"])->assertOk();
        $solo->checklist()->limit(3)->update(['done' => true]);
        $this->assertEquals(71.3, round(app(ProgressService::class)->forProject($p)->progress(Task::find($solo->id)->loadCount(['checklist as check_total', 'checklist as check_done' => fn ($q) => $q->where('done', true)])), 1));   // 3/4 × 95 = 71,25 > 30
    }

    public function test_automation_moves_parent_when_subtasks_done_and_notifies(): void
    {
        $me = $this->actingAsRole('admin');
        $p = $this->makeProject($me);
        $p->automations()->create(['name' => 'Subtask beres → Review', 'trigger' => 'subtasks_done', 'action' => 'move_to', 'action_value' => (string) $this->col($p, 'Review')->id]);
        $p->automations()->create(['name' => 'Masuk Review → prioritas tinggi', 'trigger' => 'moved_to', 'trigger_value' => (string) $this->col($p, 'Review')->id, 'action' => 'set_priority', 'action_value' => 'high']);
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'Induk']);
        $parent = Task::firstOrFail();
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'Anak', 'parent_id' => $parent->id]);
        $kid = Task::where('parent_id', $parent->id)->firstOrFail();

        $this->ajax('post', route('tasks.move', $kid), ['column_id' => $this->col($p, 'Done')->id])->assertOk();
        $parent->refresh();
        $this->assertSame($this->col($p, 'Review')->id, $parent->column_id);
        $this->assertSame('high', $parent->priority);   // otomasi berantai
    }

    public function test_blocked_notifies_leads_and_assignment_notifies_assignee(): void
    {
        $me = $this->actingAsRole('admin');
        $p = $this->makeProject($me);
        $dev = $this->makeUser('Dewi Dev');
        $this->join($p, $dev);
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'Fitur @dewi']);
        $t = Task::firstOrFail();
        $this->assertSame($dev->id, $t->assignee_id);
        $this->assertDatabaseHas('notifications', ['user_id' => $dev->id, 'type' => 'assigned']);

        $lead = $this->makeUser('Lina Lead');
        $this->join($p, $lead, 'lead');
        $this->ajax('put', route('tasks.update', $t), ['blocked' => true, 'blocked_reason' => 'Server down'])->assertOk();
        $this->assertDatabaseHas('notifications', ['user_id' => $lead->id, 'type' => 'blocked']);
        $this->assertDatabaseMissing('notifications', ['user_id' => $me->id, 'type' => 'blocked']);   // pelaku tidak diberi tahu
    }

    public function test_sprint_lifecycle_burndown_velocity(): void
    {
        $me = $this->actingAsRole('admin');
        $p = $this->makeProject($me);
        $this->ajax('post', route('sprints.store', $p), ['name' => 'Sprint 1', 'end_date' => today()->addDays(13)->toDateString()])->assertOk();
        $s = $p->sprints()->first();
        foreach (['A 5sp', 'B 3sp'] as $txt) {
            $this->ajax('post', route('tasks.quick', $p), ['text' => $txt, 'sprint_id' => $s->id]);
        }
        $this->ajax('post', route('sprints.start', $s), [])->assertOk();
        $s->refresh();
        $this->assertSame('active', $s->status);
        $this->assertEquals(8.0, $s->committed_points);
        $this->ajax('post', route('sprints.start', $s), [])->assertStatus(422);

        $a = Task::where('number', 1)->first();
        $this->ajax('post', route('tasks.move', $a), ['column_id' => $this->col($p, 'Done')->id])->assertOk();
        $b = app(\App\Services\SprintService::class)->burndown($s);
        $this->assertSame(8.0, $b['ideal'][0]);
        $this->assertEquals(3.0, collect($b['actual'])->filter(fn ($x) => $x !== null)->last());

        $this->ajax('post', route('sprints.close', $s), ['leftover' => 'next'])->assertOk();
        $s->refresh();
        $this->assertSame('closed', $s->status);
        $this->assertEquals(5.0, $s->completed_points);
        $next = $p->sprints()->where('status', 'planned')->first();
        $this->assertNotNull($next);
        $this->assertSame($next->id, Task::where('number', 2)->first()->sprint_id);   // sisa pindah ke sprint berikutnya
        $this->assertSame([5.0], app(\App\Services\SprintService::class)->velocity($p)['completed']);
    }

    public function test_deleting_column_requires_destination_and_keeps_a_done_column(): void
    {
        $me = $this->actingAsRole('admin');
        $p = $this->makeProject($me);
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'Z']);
        $review = $this->col($p, 'To Do');
        $this->ajax('delete', route('columns.destroy', $review))->assertStatus(422);
        $this->ajax('delete', route('columns.destroy', $review), ['move_to' => $this->col($p, 'In Progress')->id])->assertOk();
        $this->assertSame($this->col($p, 'In Progress')->id, Task::first()->column_id);
        $this->ajax('delete', route('columns.destroy', $this->col($p, 'Done')))->assertStatus(422);   // satu-satunya kolom selesai
    }

    public function test_task_delete_and_restore(): void
    {
        $me = $this->actingAsRole('admin');
        $p = $this->makeProject($me);
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'Hapus aku']);
        $t = Task::firstOrFail();
        $res = $this->ajax('delete', route('tasks.destroy', $t))->assertOk();
        $this->assertSoftDeleted($t);
        $this->ajax('post', $res->json('undo'))->assertOk();
        $this->assertNotSoftDeleted($t);
    }
}
