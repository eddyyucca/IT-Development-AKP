<?php

namespace Tests\Feature;

use App\Models\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DelegationTest extends TestCase
{
    use RefreshDatabase;

    public function test_delegate_changes_assignee_records_who_and_notifies(): void
    {
        $admin = $this->actingAsRole('admin', '60', 'Pemberi');
        $p = $this->makeProject($admin);
        $dev = $this->makeUser('Penerima Dev');
        $old = $this->makeUser('Pemegang Lama');
        $this->join($p, $dev, 'dev');
        $this->join($p, $old, 'dev');
        $t = $this->rawTask($p, 'Perbaiki login');
        $t->update(['assignee_id' => $old->id]);

        $this->ajax('post', route('tasks.delegate', $t), ['assignee_id' => $dev->id, 'note' => 'Tolong selesaikan sebelum rilis'])->assertOk();

        $t->refresh();
        $this->assertSame($dev->id, $t->assignee_id);
        $this->assertSame($admin->id, $t->delegated_by_id);
        $this->assertSame('Tolong selesaikan sebelum rilis', $t->delegation_note);
        $this->assertDatabaseHas('activity_logs', ['task_id' => $t->id, 'action' => 'delegated']);
        $n = Notification::where('user_id', $dev->id)->first();
        $this->assertStringContainsString('Pesan: Tolong selesaikan', $n->body);
        $this->assertSame(1, Notification::where('user_id', $old->id)->count(), 'pemegang lama diberi tahu');
        $this->get(route('tasks.show', $t))->assertOk()->assertSee('Didelegasikan oleh')->assertSee('Pemberi');
    }

    public function test_cannot_delegate_to_viewer_non_member_or_same_person_or_without_edit_rights(): void
    {
        $admin = $this->actingAsRole('admin', '61', 'Pemberi');
        $p = $this->makeProject($admin);
        $viewer = $this->makeUser('Viewer');
        $outsider = $this->makeUser('Orang Luar');
        $this->join($p, $viewer, 'viewer');
        $t = $this->rawTask($p, 'X');
        $t->update(['assignee_id' => $admin->id]);

        $this->ajax('post', route('tasks.delegate', $t), ['assignee_id' => $viewer->id])->assertStatus(422);
        $this->ajax('post', route('tasks.delegate', $t), ['assignee_id' => $outsider->id])->assertStatus(422);
        $this->ajax('post', route('tasks.delegate', $t), ['assignee_id' => $admin->id])->assertStatus(422);
        $this->assertSame($admin->id, $t->fresh()->assignee_id);

        // Pengguna tanpa hak ubah (viewer proyek) ditolak.
        $this->actingAsRole('member', '62', 'Pengamat');
        $me = \App\Models\User::where('portal_id', '62')->first();
        $this->join($p, $me, 'viewer');
        $dev = $this->makeUser('Dev');
        $this->join($p, $dev, 'dev');
        $this->ajax('post', route('tasks.delegate', $t), ['assignee_id' => $dev->id])->assertForbidden();
    }

    public function test_normal_reassignment_clears_delegation_banner(): void
    {
        $admin = $this->actingAsRole('admin', '63', 'Pemberi');
        $p = $this->makeProject($admin);
        $a = $this->makeUser('Dev A');
        $b = $this->makeUser('Dev B');
        $this->join($p, $a, 'dev');
        $this->join($p, $b, 'dev');
        $t = $this->rawTask($p, 'Y');
        $this->ajax('post', route('tasks.delegate', $t), ['assignee_id' => $a->id])->assertOk();
        $this->ajax('put', route('tasks.update', $t), ['assignee_id' => $b->id])->assertOk();

        $t->refresh();
        $this->assertSame($b->id, $t->assignee_id);
        $this->assertNull($t->delegated_by_id);
        $this->get(route('tasks.show', $t))->assertDontSee('Didelegasikan oleh');
    }
}
