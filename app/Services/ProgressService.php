<?php

namespace App\Services;

use App\Models\Project;

class ProgressService
{
    public function forProject(Project $p): ProgressMap
    {
        $columns = $p->columns()->get()->keyBy('id');
        $tasks = $p->tasks()
            ->withCount(['checklist as check_total', 'checklist as check_done' => fn ($q) => $q->where('done', true)])
            ->get()->keyBy('id');
        // Isi relasi kolom dari peta yang sudah dimuat: Task::isDone()/isOverdue() tidak lagi memicu query per tugas.
        foreach ($tasks as $t) {
            if (isset($columns[$t->column_id])) {
                $t->setRelation('column', $columns[$t->column_id]);
            }
        }

        return new ProgressMap($tasks, $columns, $p->progress_basis);
    }
}
