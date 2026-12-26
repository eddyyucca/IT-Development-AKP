{{-- Form tugas lengkap. $project, $users, $labels, $epics, $columns, $sprints --}}
<div class="modal fade" id="newTaskModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable"><form class="modal-content" method="POST" action="{{ route('tasks.store', $project) }}" data-ajax data-after="created" style="border-radius:16px">
        @csrf
        <div class="modal-header"><h5 class="modal-title">Tugas baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><div class="row g-3">
            <div class="col-12"><label class="form-label req">Judul</label><input name="title" class="form-control" maxlength="200" required></div>
            <div class="col-md-4"><label class="form-label">Tipe</label><select name="type" class="form-select">@foreach (config('devflow.types') as $k => $m)@if ($k !== 'subtask')<option value="{{ $k }}" @selected($k === 'task')>{{ $m[0] }}</option>@endif @endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Prioritas</label><select name="priority" class="form-select">@foreach (config('devflow.priorities') as $k => $m)<option value="{{ $k }}" @selected($k === 'medium')>{{ $m[0] }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label">Kolom</label><select name="column_id" class="form-select">@foreach ($columns as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Assignee</label><select name="assignee_id" class="form-select"><option value="">Belum ditugaskan</option>@foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label">Epic</label><select name="epic_id" class="form-select"><option value="">Tanpa epic</option>@foreach ($epics as $e)<option value="{{ $e->id }}">{{ $e->title }}</option>@endforeach</select></div>
            @if ($project->usesSprints())<div class="col-md-6"><label class="form-label">Sprint</label><select name="sprint_id" class="form-select"><option value="">Backlog</option>@foreach ($sprints as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>@endif
            <div class="col-md-3"><label class="form-label">Story point</label><input type="number" step="0.5" min="0" name="story_points" class="form-control"></div>
            <div class="col-md-3"><label class="form-label">Estimasi (jam)</label><input type="number" step="0.5" min="0" name="estimate_hours" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Tanggal mulai</label><input type="date" name="start_date" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Due date</label><input type="date" name="due_date" class="form-control"></div>
            @if ($labels->isNotEmpty())<div class="col-12"><label class="form-label">Label</label><div class="d-flex flex-wrap gap-2">@foreach ($labels as $l)<label class="tag tag-check" style="--c:{{ $l->color }}"><input type="checkbox" name="labels[]" value="{{ $l->id }}" class="d-none"><span>{{ $l->name }}</span></label>@endforeach</div></div>@endif
            <div class="col-12"><label class="form-label">Deskripsi</label><textarea name="description" rows="4" class="form-control" maxlength="20000" placeholder="Apa yang perlu dikerjakan, kriteria selesai, tautan terkait…"></textarea></div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary btn-primary-rounded"><i class="bi bi-check2 me-1"></i>Buat tugas</button></div>
    </form></div>
</div>
