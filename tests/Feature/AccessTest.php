<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_member_cannot_see_or_touch_project_and_gets_404(): void
    {
        $owner = $this->makeUser('Owner Satu', 'manager');
        $p = $this->makeProject($owner);
        $t = $this->rawTask($p, 'Rahasia');

        $this->actingAsRole('member', '77', 'Orang Luar');
        foreach ([route('projects.show', $p), route('projects.board', $p), route('projects.list', $p), route('projects.settings', $p), route('tasks.show', $t), route('projects.standup', $p)] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->ajax('put', route('tasks.update', $t), ['title' => 'Diretas'])->assertNotFound();
        $this->ajax('post', route('tasks.move', $t), ['column_id' => $this->col($p, 'Done')->id])->assertNotFound();
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'x'])->assertNotFound();
        $this->ajax('delete', route('tasks.destroy', $t))->assertNotFound();
        $this->get(route('projects.index'))->assertOk()->assertDontSee('Web Baru');
        $this->assertSame('Rahasia', $t->fresh()->title);
        $this->get(route('search', ['q' => 'Rahasia']))->assertOk()->assertJsonCount(0, 'tasks');
    }

    public function test_viewer_role_can_read_but_not_write(): void
    {
        $owner = $this->makeUser('Owner Dua', 'manager');
        $p = $this->makeProject($owner);
        $t = $this->rawTask($p, 'Baca saja');
        $v = $this->actingAsRole('member', '78', 'Pengamat Proyek');
        $this->join($p, $v, 'viewer');

        $this->get(route('projects.board', $p))->assertOk();
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'x'])->assertForbidden();
        $this->ajax('put', route('tasks.update', $t), ['title' => 'x'])->assertForbidden();
        $this->ajax('post', route('tasks.comment', $t), ['body' => 'x'])->assertForbidden();
        $this->ajax('post', route('columns.store', $p), ['name' => 'X', 'category' => 'doing', 'progress' => 10, 'color' => '#111111'])->assertForbidden();
    }

    public function test_portal_viewer_cannot_write_even_as_project_lead_and_dev_cannot_manage(): void
    {
        $owner = $this->makeUser('Owner Tiga', 'manager');
        $p = $this->makeProject($owner);
        $pv = $this->actingAsRole('viewer', '79', 'Viewer Portal');
        $this->join($p, $pv, 'lead');
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'x'])->assertForbidden();

        $dev = $this->actingAsRole('member', '80', 'Dev Biasa');
        $this->join($p, $dev, 'dev');
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'Boleh'])->assertOk();
        $this->ajax('post', route('columns.store', $p), ['name' => 'X', 'category' => 'doing', 'progress' => 10, 'color' => '#111111'])->assertForbidden();
        $this->ajax('post', route('members.store', $p), ['user_id' => $owner->id, 'role' => 'owner'])->assertForbidden();
        $this->ajax('post', route('sprints.store', $p), ['name' => 'S'])->assertForbidden();
        $this->post(route('projects.store'), ['name' => 'Baru', 'template' => 'kanban', 'progress_basis' => 'points'])->assertForbidden();
    }

    public function test_cross_project_references_are_rejected(): void
    {
        $me = $this->actingAsRole('admin');
        $a = $this->makeProject($me, ['key' => 'AAA']);
        $b = $this->makeProject($me, ['key' => 'BBB']);
        $outsider = $this->makeUser('Bukan Anggota');
        $this->ajax('post', route('tasks.quick', $a), ['text' => 'Di A']);
        $ta = Task::firstOrFail();

        // kolom, epic, assignee, sprint dari proyek lain
        $this->ajax('put', route('tasks.update', $ta), ['column_id' => $this->col($b, 'Done')->id])->assertStatus(422);
        $this->ajax('put', route('tasks.update', $ta), ['assignee_id' => $outsider->id])->assertStatus(422);
        $sb = $b->sprints()->create(['name' => 'SB', 'status' => 'planned']);
        $this->ajax('put', route('tasks.update', $ta), ['sprint_id' => $sb->id])->assertStatus(422);
        $this->ajax('post', route('tasks.move', $ta), ['column_id' => $this->col($b, 'Done')->id])->assertStatus(422);
        $this->ajax('post', route('sprints.assign', $a), ['task_ids' => [$ta->id], 'sprint_id' => $sb->id])->assertStatus(422);
        $this->assertSame($this->col($a, 'To Do')->id, $ta->fresh()->column_id);
        $this->assertNull($ta->fresh()->sprint_id);
        $this->assertNull($ta->fresh()->assignee_id);
    }

    public function test_attachment_upload_rules_and_private_download(): void
    {
        Storage::fake('local');
        $me = $this->actingAsRole('admin');
        $p = $this->makeProject($me);
        $this->ajax('post', route('tasks.quick', $p), ['text' => 'Lampir']);
        $t = Task::firstOrFail();

        $this->post(route('attachments.store', $t), ['file' => UploadedFile::fake()->create('shell.php', 5)], ['Accept' => 'application/json'])->assertStatus(422);
        $this->post(route('attachments.store', $t), ['file' => UploadedFile::fake()->create('spesifikasi.pdf', 20, 'application/pdf')], ['Accept' => 'application/json'])->assertOk();
        $a = $t->attachments()->firstOrFail();
        $this->assertStringNotContainsString('spesifikasi', $a->path);   // nama tersimpan diacak
        Storage::disk('local')->assertExists($a->path);
        $this->get(route('attachments.download', $a))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAsRole('member', '90', 'Orang Lain');
        $this->get(route('attachments.download', $a))->assertNotFound();
    }

    public function test_notification_open_is_owner_only_and_internal_redirect_only(): void
    {
        $me = $this->actingAsRole('admin');
        $other = $this->makeUser('Lain');
        $n = \App\Models\Notification::create(['user_id' => $other->id, 'type' => 'x', 'title' => 't', 'url' => 'https://evil.example/phish']);
        $this->get(route('notifications.open', $n))->assertNotFound();
        $mine = \App\Models\Notification::create(['user_id' => $me->id, 'type' => 'x', 'title' => 't', 'url' => 'https://evil.example/phish']);
        $this->get(route('notifications.open', $mine))->assertRedirect(route('notifications.index'));
        $ok = \App\Models\Notification::create(['user_id' => $me->id, 'type' => 'x', 'title' => 't', 'url' => '/proyek']);
        $this->get(route('notifications.open', $ok))->assertRedirect('/proyek');
        $this->assertNotNull($ok->fresh()->read_at);
    }

    public function test_xss_in_titles_is_escaped_everywhere(): void
    {
        $me = $this->actingAsRole('admin');
        $p = $this->makeProject($me, ['name' => 'Proyek <script>alert(1)</script>']);
        $this->ajax('post', route('tasks.quick', $p), ['text' => '<img src=x onerror=alert(1)>']);
        $t = Task::firstOrFail();
        $this->ajax('post', route('tasks.comment', $t), ['body' => '<script>alert(2)</script> @admin']);
        foreach ([route('projects.board', $p), route('projects.list', $p), route('tasks.show', $t), route('projects.show', $p), route('dashboard.index')] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('<script>alert', $html, $url);
            $this->assertStringNotContainsString('<img src=x', $html, $url);
        }
    }
}
