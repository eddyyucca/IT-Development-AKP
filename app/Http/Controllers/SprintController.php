<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Retrospective;
use App\Models\Sprint;
use App\Models\Task;
use App\Services\ActivityService;
use App\Services\ProgressService;
use App\Services\RuleViolation;
use App\Services\SprintService;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SprintController extends Controller
{
    public function __construct(private SprintService $sprints) {}

    private function rules(): array
    {
        return ['name' => ['required', 'string', 'max:80'], 'goal' => ['nullable', 'string', 'max:1000'], 'start_date' => ['nullable', 'date'], 'end_date' => ['nullable', 'date', 'after_or_equal:start_date']];
    }

    public function store(Request $request, Project $project)
    {
        $this->authManage($project);
        if (! $project->usesSprints()) {
            return $this->fail($request, 'Proyek Kanban tidak memakai sprint. Ubah metode proyek di Pengaturan.');
        }
        $d = $request->validate($this->rules());
        $s = $project->sprints()->create($d + ['status' => 'planned']);
        ActivityService::log($project->id, null, $this->user()->id, 'sprint', "Sprint \"{$s->name}\" dibuat");

        return $this->done($request, "Sprint {$s->name} dibuat.");
    }

    public function update(Request $request, Sprint $sprint)
    {
        $this->authManage($sprint->project);
        abort_if($sprint->status === 'closed', 403, 'Sprint yang sudah ditutup tidak bisa diubah.');
        $sprint->update($request->validate($this->rules()));

        return $this->done($request, 'Sprint diperbarui.');
    }

    public function start(Request $request, Sprint $sprint)
    {
        $this->authManage($sprint->project);
        $d = $request->validate(['start_date' => ['nullable', 'date'], 'end_date' => ['nullable', 'date', 'after_or_equal:start_date']]);
        $sprint->fill(array_filter($d));
        try {
            $this->sprints->start($sprint, $this->user());
        } catch (RuleViolation $e) {
            return $this->fail($request, $e->getMessage());
        }

        return $this->done($request, "Sprint {$sprint->name} dimulai.", [], route('projects.board', $sprint->project));
    }

    public function close(Request $request, Sprint $sprint)
    {
        $this->authManage($sprint->project);
        $d = $request->validate(['leftover' => ['required', Rule::in(['backlog', 'next'])]]);
        try {
            $this->sprints->close($sprint, $d['leftover'], $this->user());
        } catch (RuleViolation $e) {
            return $this->fail($request, $e->getMessage());
        }

        return $this->done($request, "Sprint {$sprint->name} ditutup.", [], route('sprints.show', $sprint));
    }

    public function destroy(Request $request, Sprint $sprint)
    {
        $this->authManage($sprint->project);
        abort_if($sprint->status === 'active', 403, 'Sprint yang sedang berjalan harus ditutup dulu.');
        $sprint->delete();   // tugasnya kembali ke backlog (FK nullOnDelete)

        return $this->done($request, 'Sprint dihapus; tugasnya kembali ke backlog.', [], route('projects.backlog', $sprint->project_id));
    }

    public function show(Sprint $sprint, ProgressService $progress)
    {
        $project = $sprint->project;
        $this->authView($project);
        $map = $progress->forProject($project);
        $items = $map->workItems($map->tasks->where('sprint_id', $sprint->id));
        $users = \App\Models\User::whereIn('id', $items->pluck('assignee_id')->filter())->get()->keyBy('id');

        return view('sprints.show', [
            'sprint' => $sprint, 'project' => $project, 'sum' => $map->sprint($sprint->id), 'items' => $items, 'map' => $map, 'users' => $users, 'burndown' => $this->sprints->burndown($sprint),
            'velocity' => $this->sprints->velocity($project), 'retros' => $sprint->retros()->with('user:id,name')->get()->groupBy('kind'), 'canEdit' => Access::canEdit($this->user(), $project), 'canManage' => Access::canManage($this->user(), $project),
        ]);
    }

    public function retro(Request $request, Sprint $sprint)
    {
        $this->authEdit($sprint->project);
        $d = $request->validate(['kind' => ['required', Rule::in(['good', 'improve', 'action'])], 'body' => ['required', 'string', 'max:500']]);
        Retrospective::create($d + ['sprint_id' => $sprint->id, 'user_id' => $this->user()->id]);

        return $this->done($request, 'Catatan retrospektif ditambahkan.');
    }

    public function deleteRetro(Request $request, Retrospective $retro)
    {
        $sprint = Sprint::findOrFail($retro->sprint_id);
        $this->authEdit($sprint->project);
        abort_unless($retro->user_id === me()->id || Access::canManage(me(), $sprint->project), 403);
        $retro->delete();

        return $this->done($request, 'Catatan dihapus.');
    }

    /** Memindahkan tugas ke sprint (atau ke backlog bila sprint_id kosong). Hanya tugas kerja milik proyek ini. */
    public function assign(Request $request, Project $project)
    {
        $this->authEdit($project);
        $d = $request->validate(['task_ids' => ['required', 'array', 'min:1', 'max:200'], 'task_ids.*' => ['integer'], 'sprint_id' => ['nullable', 'integer']]);
        $target = null;
        if (! empty($d['sprint_id'])) {
            $target = Sprint::where('project_id', $project->id)->where('status', '!=', 'closed')->find($d['sprint_id']);
            if (! $target) {
                return $this->fail($request, 'Sprint tujuan tidak valid.');
            }
        }
        $n = Task::where('project_id', $project->id)->whereIn('id', $d['task_ids'])->whereNull('parent_id')->where('type', '!=', 'epic')->update(['sprint_id' => $target?->id]);
        ActivityService::log($project->id, null, $this->user()->id, 'sprint', "{$n} tugas dipindah ke ".($target?->name ?? 'Backlog'));

        return $this->done($request, "{$n} tugas dipindah ke ".($target?->name ?? 'Backlog').'.');
    }
}
