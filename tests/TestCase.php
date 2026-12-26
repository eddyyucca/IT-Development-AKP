<?php

namespace Tests;

use Akp\PortalSso\Testing\ActsAsPortalUser;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Models\WorkflowColumn;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use ActsAsPortalUser;

    /** Masuk sebagai pengguna Portal dengan level tertentu; mengembalikan pengguna lokalnya (dibuat oleh SyncPortalUser). */
    protected function actingAsRole(string $role = 'admin', string $portalId = '1', string $name = 'Penguji'): User
    {
        $this->loginPortal(['id' => $portalId, 'name' => $name, 'email' => strtolower($name).'@example.test', 'role' => $role, 'level' => $role === 'admin' ? 100 : 50]);
        $this->get('/')->assertOk();   // memicu SyncPortalUser

        return User::where('portal_id', $portalId)->firstOrFail();
    }

    /** Pengguna lokal tanpa login (untuk anggota proyek). */
    protected function makeUser(string $name, string $role = 'member'): User
    {
        static $n = 100;

        return User::create(['portal_id' => 'u'.(++$n), 'name' => $name, 'email' => strtolower(str_replace(' ', '.', $name)).'@example.test', 'role' => $role]);
    }

    /** Proyek dengan alur Kanban standar (To Do, In Progress, Review, Done). */
    protected function makeProject(User $owner, array $attrs = []): Project
    {
        $p = Project::create($attrs + ['key' => 'WEB'.random_int(10, 99), 'name' => 'Web Baru', 'method' => 'scrum', 'progress_basis' => 'points', 'owner_id' => $owner->id]);
        ProjectMember::create(['project_id' => $p->id, 'user_id' => $owner->id, 'role' => 'owner']);
        foreach ([['To Do', 'todo', 0], ['In Progress', 'doing', 30], ['Review', 'doing', 80], ['Done', 'done', 100]] as $i => [$name, $cat, $pct]) {
            WorkflowColumn::create(['project_id' => $p->id, 'name' => $name, 'position' => $i, 'category' => $cat, 'progress' => $pct, 'color' => '#2563eb']);
        }

        return $p->fresh();
    }

    protected function rawTask(Project $p, string $title): \App\Models\Task
    {
        $t = new \App\Models\Task(['title' => $title, 'column_id' => $this->col($p, 'To Do')->id, 'type' => 'task', 'priority' => 'medium']);
        $t->forceFill(['project_id' => $p->id, 'number' => $p->nextNumber()])->save();

        return $t;
    }

    protected function col(Project $p, string $name): WorkflowColumn
    {
        return $p->columns()->where('name', $name)->firstOrFail();
    }

    protected function join(Project $p, User $u, string $role = 'dev'): void
    {
        ProjectMember::updateOrCreate(['project_id' => $p->id, 'user_id' => $u->id], ['role' => $role]);
    }

    protected function ajax(string $method, string $url, array $data = [])
    {
        return $this->{$method.'Json'}($url, $data, ['X-Requested-With' => 'XMLHttpRequest']);
    }
}
