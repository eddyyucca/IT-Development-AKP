<?php

namespace Tests\Feature;

use App\Models\AutomationRule;
use App\Services\AutomationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutomationIdempotentTest extends TestCase
{
    use RefreshDatabase;

    public function test_overdue_rule_with_notification_fires_once_per_task(): void
    {
        $owner = $this->makeUser('Pemilik', 'manager');
        $p = $this->makeProject($owner);
        $t = $this->rawTask($p, 'Telat');
        $t->update(['due_date' => now()->subDays(3)->toDateString()]);
        AutomationRule::create(['project_id' => $p->id, 'name' => 'Ingatkan lead', 'trigger' => 'overdue', 'action' => 'notify_lead', 'active' => true]);

        $svc = app(AutomationService::class);
        $this->assertSame(1, $svc->runOverdue());
        $this->assertSame(0, $svc->runOverdue(), 'aturan notifikasi tidak boleh terkirim ulang');
        $this->assertSame(1, \App\Models\Notification::where('user_id', $owner->id)->count());
    }
}
