<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Task;

class ActivityService
{
    public static function log(int $projectId, ?Task $task, ?int $userId, string $action, ?string $detail = null): void
    {
        ActivityLog::create(['project_id' => $projectId, 'task_id' => $task?->id, 'user_id' => $userId, 'action' => $action, 'detail' => $detail ? mb_substr($detail, 0, 500) : null]);
    }

    /** Teks aktivitas yang mudah dibaca. */
    public static function label(string $action): string
    {
        return [
            'created' => 'membuat tugas', 'moved' => 'memindahkan', 'updated' => 'mengubah', 'commented' => 'berkomentar', 'assigned' => 'menugaskan', 'delegated' => 'mendelegasikan',
            'blocked' => 'menandai blocked', 'unblocked' => 'membuka blokir', 'deleted' => 'menghapus', 'time' => 'mencatat waktu', 'attached' => 'melampirkan berkas',
            'sprint' => 'mengatur sprint', 'automation' => 'otomasi', 'project' => 'mengatur proyek', 'checklist' => 'mengubah checklist',
        ][$action] ?? $action;
    }
}
