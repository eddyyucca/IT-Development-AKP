<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Support\Access;
use Illuminate\Http\Request;

/** Pencarian untuk palet perintah (Ctrl/⌘+K): proyek dan tugas yang boleh dilihat. */
class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = trim(mb_substr((string) $request->query('q'), 0, 80));
        $projects = Access::visible($this->user())->where('status', '!=', 'archived');
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';

        $p = (clone $projects)->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('key', 'like', $like)))->orderBy('name')->limit(6)->get(['id', 'key', 'name']);
        $tasks = collect();
        if ($q !== '') {
            $ids = (clone $projects)->pluck('id');
            $query = Task::whereIn('project_id', $ids)->with('project:id,key')->orderByDesc('id')->limit(10);
            if (preg_match('/^([A-Za-z0-9]+)-(\d+)$/', $q, $m)) {
                $query->whereHas('project', fn ($x) => $x->where('key', strtoupper($m[1])))->where('number', (int) $m[2]);
            } else {
                $query->where('title', 'like', $like);
            }
            $tasks = $query->get();
        }

        return response()->json([
            'projects' => $p->map(fn ($x) => ['label' => $x->key.' · '.$x->name, 'url' => route('projects.board', $x->id), 'icon' => 'bi-kanban']),
            'tasks' => $tasks->map(fn ($t) => ['label' => $t->project->key.'-'.$t->number.' · '.$t->title, 'url' => route('tasks.show', $t->id), 'icon' => 'bi-check2-square']),
        ]);
    }
}
