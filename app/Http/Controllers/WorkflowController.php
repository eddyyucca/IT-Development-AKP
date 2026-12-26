<?php

namespace App\Http\Controllers;

use App\Models\AutomationRule;
use App\Models\CustomField;
use App\Models\Label;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\SavedFilter;
use App\Models\Task;
use App\Models\WorkflowColumn;
use App\Services\ActivityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Pengaturan alur kerja proyek yang bisa diubah kapan saja: kolom, aturan, otomasi, label, field kustom, filter tersimpan. */
class WorkflowController extends Controller
{
    private function colRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'], 'category' => ['required', Rule::in(array_keys(config('devflow.categories')))], 'progress' => ['required', 'integer', 'min:0', 'max:100'],
            'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'wip_limit' => ['nullable', 'integer', 'min:1', 'max:999'],
            'require_assignee' => ['nullable', 'boolean'], 'require_checklist' => ['nullable', 'boolean'], 'lead_only' => ['nullable', 'boolean'],
        ];
    }

    private function normalizeCol(array $d): array
    {
        foreach (['require_assignee', 'require_checklist', 'lead_only'] as $k) {
            $d[$k] = ! empty($d[$k]);
        }
        $d['progress'] = $d['category'] === 'done' ? 100 : ($d['category'] === 'todo' ? min((int) $d['progress'], 20) : min((int) $d['progress'], 99));

        return $d;
    }

    public function addColumn(Request $request, Project $project)
    {
        $this->authManage($project);
        $d = $this->normalizeCol($request->validate($this->colRules()));
        $col = $project->columns()->create($d + ['position' => (int) $project->columns()->max('position') + 1]);
        $this->keepDoneLast($project, $col);
        ActivityService::log($project->id, null, $this->user()->id, 'project', "Kolom \"{$col->name}\" ditambahkan");

        return $this->done($request, "Kolom {$col->name} ditambahkan.");
    }

    /** Kolom baru berkategori selain done ditempatkan sebelum kolom done pertama agar urutan alur tetap masuk akal. */
    private function keepDoneLast(Project $project, WorkflowColumn $new): void
    {
        if ($new->category === 'done') {
            return;
        }
        $firstDone = $project->columns()->where('category', 'done')->where('id', '!=', $new->id)->orderBy('position')->first();
        if ($firstDone && $firstDone->position < $new->position) {
            $ids = $project->columns()->where('id', '!=', $new->id)->orderBy('position')->pluck('id')->all();
            array_splice($ids, array_search($firstDone->id, $ids), 0, [$new->id]);
            foreach ($ids as $i => $id) {
                WorkflowColumn::where('id', $id)->update(['position' => $i]);
            }
        }
    }

    public function updateColumn(Request $request, WorkflowColumn $column)
    {
        $project = $column->project;
        $this->authManage($project);
        $d = $this->normalizeCol($request->validate($this->colRules()));
        if ($column->category === 'done' && $d['category'] !== 'done' && ! $project->columns()->where('category', 'done')->where('id', '!=', $column->id)->exists()) {
            return $this->fail($request, 'Proyek harus punya minimal satu kolom berkategori Selesai.');
        }
        DB::transaction(function () use ($column, $d) {
            $wasDone = $column->category === 'done';
            $column->update($d);
            if ($wasDone !== ($d['category'] === 'done')) {
                // Kategori berubah: tanggal selesai tugas di kolom ini ikut disesuaikan.
                Task::where('column_id', $column->id)->update(['completed_at' => $d['category'] === 'done' ? now() : null]);
            }
        });

        return $this->done($request, 'Kolom diperbarui.');
    }

    public function deleteColumn(Request $request, WorkflowColumn $column)
    {
        $project = $column->project;
        $this->authManage($project);
        if ($project->columns()->count() <= 2) {
            return $this->fail($request, 'Proyek butuh minimal dua kolom.');
        }
        if ($column->category === 'done' && ! $project->columns()->where('category', 'done')->where('id', '!=', $column->id)->exists()) {
            return $this->fail($request, 'Kolom Selesai terakhir tidak bisa dihapus.');
        }
        $d = $request->validate(['move_to' => ['nullable', 'integer']]);
        $count = Task::where('column_id', $column->id)->count();
        $dest = null;
        if ($count > 0) {
            $dest = WorkflowColumn::where('project_id', $project->id)->where('id', '!=', $column->id)->find($d['move_to'] ?? 0);
            if (! $dest) {
                return $this->fail($request, "Kolom masih berisi {$count} tugas. Pilih kolom tujuan untuk memindahkannya.");
            }
        }
        DB::transaction(function () use ($column, $dest, $project) {
            if ($dest) {
                $max = (int) Task::where('column_id', $dest->id)->max('position');
                foreach (Task::where('column_id', $column->id)->orderBy('position')->get() as $i => $t) {
                    $t->update(['column_id' => $dest->id, 'position' => $max + 1 + $i, 'column_entered_at' => now(), 'completed_at' => $dest->category === 'done' ? ($t->completed_at ?? now()) : null]);
                }
            }
            AutomationRule::where('project_id', $project->id)->where(fn ($q) => $q->where(fn ($w) => $w->where('trigger', 'moved_to')->where('trigger_value', (string) $column->id))->orWhere(fn ($w) => $w->where('action', 'move_to')->where('action_value', (string) $column->id)))->delete();
            ActivityService::log($project->id, null, $this->user()->id, 'project', "Kolom \"{$column->name}\" dihapus");
            $column->delete();
            foreach ($project->columns()->get() as $i => $c) {
                $c->update(['position' => $i]);
            }
        });

        return $this->done($request, 'Kolom dihapus.');
    }

    public function reorderColumns(Request $request, Project $project)
    {
        $this->authManage($project);
        $d = $request->validate(['order' => ['required', 'array', 'min:2'], 'order.*' => ['integer']]);
        $own = $project->columns()->pluck('id')->all();
        $ids = array_values(array_intersect($d['order'], $own));
        $ids = array_merge($ids, array_diff($own, $ids));
        foreach ($ids as $i => $id) {
            WorkflowColumn::where('id', $id)->update(['position' => $i]);
        }

        return $this->done($request, 'Urutan kolom disimpan.');
    }

    // ---- Otomasi -------------------------------------------------------------------------------------------------

    public function addAutomation(Request $request, Project $project)
    {
        $this->authManage($project);
        $d = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'trigger' => ['required', Rule::in(array_keys(config('devflow.triggers')))], 'trigger_value' => ['nullable', 'string', 'max:20'],
            'action' => ['required', Rule::in(array_keys(config('devflow.actions')))], 'action_value' => ['nullable', 'string', 'max:20'],
        ]);
        $cols = $project->columns()->pluck('id')->map(fn ($i) => (string) $i)->all();
        if ($d['trigger'] === 'moved_to' && ! in_array((string) ($d['trigger_value'] ?? ''), $cols, true)) {
            return $this->fail($request, 'Pilih kolom untuk pemicu.');
        }
        if ($d['trigger'] !== 'moved_to') {
            $d['trigger_value'] = null;
        }
        $ok = match ($d['action']) {
            'move_to' => in_array((string) ($d['action_value'] ?? ''), $cols, true),
            'set_priority' => isset(config('devflow.priorities')[$d['action_value'] ?? '']),
            'add_label' => Label::where('project_id', $project->id)->whereKey((int) ($d['action_value'] ?? 0))->exists(),
            'assign' => ProjectMember::where('project_id', $project->id)->where('user_id', (int) ($d['action_value'] ?? 0))->exists(),
            default => true,
        };
        if (! $ok) {
            return $this->fail($request, 'Nilai aksi belum dipilih atau tidak valid untuk proyek ini.');
        }
        if (in_array($d['action'], ['notify_lead', 'notify_assignee'], true)) {
            $d['action_value'] = null;
        }
        $project->automations()->create($d + ['active' => true]);

        return $this->done($request, 'Aturan otomasi ditambahkan.');
    }

    public function toggleAutomation(Request $request, AutomationRule $rule)
    {
        $this->authManage(Project::findOrFail($rule->project_id));
        $rule->update(['active' => ! $rule->active]);

        return $this->done($request, $rule->active ? 'Aturan diaktifkan.' : 'Aturan dinonaktifkan.');
    }

    public function deleteAutomation(Request $request, AutomationRule $rule)
    {
        $this->authManage(Project::findOrFail($rule->project_id));
        $rule->delete();

        return $this->done($request, 'Aturan dihapus.');
    }

    // ---- Label, field, filter ------------------------------------------------------------------------------------

    public function addLabel(Request $request, Project $project)
    {
        $this->authManage($project);
        $d = $request->validate(['name' => ['required', 'string', 'max:40', Rule::unique('labels', 'name')->where('project_id', $project->id)], 'color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/']]);
        $project->labels()->create($d);

        return $this->done($request, 'Label ditambahkan.');
    }

    public function deleteLabel(Request $request, Label $label)
    {
        $this->authManage(Project::findOrFail($label->project_id));
        $label->delete();

        return $this->done($request, 'Label dihapus.');
    }

    public function addField(Request $request, Project $project)
    {
        $this->authManage($project);
        $d = $request->validate(['name' => ['required', 'string', 'max:60'], 'type' => ['required', Rule::in(['text', 'number', 'date', 'select'])], 'options' => ['nullable', 'string', 'max:500']]);
        $opts = $d['type'] === 'select' ? array_values(array_unique(array_filter(array_map('trim', explode(',', (string) ($d['options'] ?? '')))))) : null;
        if ($d['type'] === 'select' && count($opts) < 2) {
            return $this->fail($request, 'Field pilihan butuh minimal dua opsi, pisahkan dengan koma.');
        }
        $project->customFields()->create(['name' => $d['name'], 'type' => $d['type'], 'options' => $opts, 'position' => (int) $project->customFields()->max('position') + 1]);

        return $this->done($request, 'Field kustom ditambahkan.');
    }

    public function deleteField(Request $request, CustomField $field)
    {
        $this->authManage(Project::findOrFail($field->project_id));
        $field->delete();

        return $this->done($request, 'Field dihapus.');
    }

    public function saveFilter(Request $request, Project $project)
    {
        $this->authView($project);
        $d = $request->validate(['name' => ['required', 'string', 'max:60'], 'query' => ['nullable', 'string', 'max:500']]);
        // Hanya parameter filter yang dikenal yang disimpan.
        parse_str((string) ($d['query'] ?? ''), $q);
        $q = array_intersect_key($q, array_flip(['q', 'assignee', 'label', 'priority', 'type', 'sprint', 'epic', 'blocked', 'overdue', 'mine', 'lane']));
        $q = array_filter($q, 'is_scalar');
        SavedFilter::create(['user_id' => $this->user()->id, 'project_id' => $project->id, 'name' => $d['name'], 'query' => http_build_query($q)]);

        return $this->done($request, 'Filter disimpan.');
    }

    public function deleteFilter(Request $request, SavedFilter $filter)
    {
        abort_unless($filter->user_id === $this->user()->id, 404);
        $filter->delete();

        return $this->done($request, 'Filter dihapus.');
    }
}
