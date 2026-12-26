<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Services\AutomationService;
use App\Services\NotificationService;
use App\Services\SnapshotService;
use Illuminate\Console\Command;

class DevflowSnapshot extends Command
{
    protected $signature = 'devflow:daily';

    protected $description = 'Snapshot progres harian, otomasi "melewati due date", dan ringkasan email harian';

    public function handle(SnapshotService $snapshots, AutomationService $automation, NotificationService $notes): int
    {
        $n = 0;
        Project::where('status', '!=', 'archived')->each(function (Project $p) use ($snapshots, &$n) {
            $snapshots->take($p);
            $n++;
        });
        $fired = $automation->runOverdue();
        $sent = $notes->digest();
        $this->info("Snapshot {$n} proyek, {$fired} otomasi terlambat dijalankan, {$sent} ringkasan email terkirim.");

        return self::SUCCESS;
    }
}
