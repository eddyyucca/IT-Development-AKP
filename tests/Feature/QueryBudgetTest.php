<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Menjaga jumlah query halaman utama tetap tetap (tidak tumbuh seiring jumlah tugas): cegah N+1. */
class QueryBudgetTest extends TestCase
{
    use RefreshDatabase;

    private function queries(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($url)->assertOk();
        $n = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $n;
    }

    public function test_main_pages_do_not_grow_with_task_count(): void
    {
        $admin = $this->actingAsRole('admin', '90', 'Admin Uji');
        $p = $this->makeProject($admin);
        $this->join($p, $this->makeUser('Dev Satu'), 'dev');
        for ($i = 0; $i < 3; $i++) {
            $this->rawTask($p, "Awal $i");
        }
        $pages = [route('projects.board', $p), route('projects.list', $p), route('projects.backlog', $p), route('projects.timeline', $p), route('projects.calendar', $p), route('projects.show', $p), '/'];
        $before = array_map(fn ($u) => $this->queries($u), $pages);

        for ($i = 0; $i < 40; $i++) {
            $t = $this->rawTask($p, "Tambahan $i");
            $t->update(['assignee_id' => $admin->id, 'story_points' => 3, 'due_date' => now()->addDays($i)->toDateString()]);
            \App\Models\Comment::create(['task_id' => $t->id, 'user_id' => $admin->id, 'body' => 'c']);
        }
        foreach ($pages as $k => $u) {
            $after = $this->queries($u);
            $this->assertLessThanOrEqual($before[$k] + 6, $after, "$u: query naik dari {$before[$k]} ke $after setelah 40 tugas (kemungkinan N+1)");
        }
    }
}
