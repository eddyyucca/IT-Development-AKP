<?php

namespace App\Support;

use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Filter tugas dari query string (papan, daftar, backlog). Nilai tak dikenal diabaikan, bukan menjadi kesalahan. */
class TaskFilter
{
    public array $v;

    public function __construct(Request $r, private Project $project)
    {
        $s = fn (string $k) => is_string($r->query($k)) ? trim($r->query($k)) : '';
        $this->v = [
            'q' => mb_substr($s('q'), 0, 100), 'assignee' => $s('assignee'), 'label' => $s('label'), 'priority' => $s('priority'), 'type' => $s('type'),
            'sprint' => $s('sprint'), 'epic' => $s('epic'), 'blocked' => $s('blocked') === '1' ? '1' : '', 'overdue' => $s('overdue') === '1' ? '1' : '', 'mine' => $s('mine') === '1' ? '1' : '',
        ];
    }

    public function active(): bool
    {
        return (bool) array_filter(array_diff_key($this->v, ['sprint' => 1])) || ! in_array($this->v['sprint'], ['', 'all'], true);
    }

    public function query(): array
    {
        return array_filter($this->v, fn ($x) => $x !== '');
    }

    public function apply($q)
    {
        $v = $this->v;
        if ($v['q'] !== '') {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $v['q']).'%';
            $q->where(function ($w) use ($like, $v) {
                $w->where('title', 'like', $like);
                if (preg_match('/^'.preg_quote($this->project->key, '/').'-(\d+)$/i', $v['q'], $m)) {
                    $w->orWhere('number', (int) $m[1]);
                }
            });
        }
        if ($v['mine'] === '1' && me()) {
            $q->where('assignee_id', me()->id);
        } elseif ($v['assignee'] === 'none') {
            $q->whereNull('assignee_id');
        } elseif (ctype_digit($v['assignee'])) {
            $q->where('assignee_id', (int) $v['assignee']);
        }
        if (ctype_digit($v['label'])) {
            $q->whereHas('labels', fn ($l) => $l->where('labels.id', (int) $v['label']));
        }
        if (isset(config('devflow.priorities')[$v['priority']])) {
            $q->where('priority', $v['priority']);
        }
        if (isset(config('devflow.types')[$v['type']])) {
            $q->where('type', $v['type']);
        }
        if (ctype_digit($v['epic'])) {
            $q->where('epic_id', (int) $v['epic']);
        }
        if ($v['sprint'] === 'backlog') {
            $q->whereNull('sprint_id');
        } elseif ($v['sprint'] === 'active') {
            $q->whereIn('sprint_id', $this->project->sprints()->where('status', 'active')->pluck('id'));
        } elseif (ctype_digit($v['sprint'])) {
            $q->where('sprint_id', (int) $v['sprint']);
        }
        if ($v['blocked'] === '1') {
            $q->where('blocked', true);
        }
        if ($v['overdue'] === '1') {
            $q->whereNotNull('due_date')->where('due_date', '<', today()->toDateString())->whereHas('column', fn ($c) => $c->where('category', '!=', 'done'));
        }

        return $q;
    }
}
