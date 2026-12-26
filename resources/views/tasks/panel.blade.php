{{-- Detail tugas. Dipakai sebagai panel geser (di papan) dan sebagai isi halaman penuh. Semua kolom bisa diubah di tempat (data-field). --}}
@php
    $type = $task->typeMeta(); $pri = $task->priorityMeta(); $code = $project->key.'-'.$task->number; $disabled = $canEdit ? '' : 'disabled';
    $doneChecks = $task->checklist->where('done', true)->count();
@endphp
<div class="tp" data-task="{{ $task->id }}" data-update-url="{{ route('tasks.update', $task) }}" data-move-url="{{ route('tasks.move', $task) }}" data-show-url="{{ route('tasks.show', $task) }}" data-code="{{ $code }}">
    <div class="tp-head">
        <div class="d-flex align-items-center gap-2 mb-1 small text-muted">
            <i class="bi {{ $type[1] }}" style="color:{{ $type[2] }}"></i><b>{{ $code }}</b>
            @if ($task->parent)<span>· subtask dari <a href="{{ route('tasks.show', $task->parent->id) }}" data-task-link="{{ route('tasks.show', $task->parent->id) }}">{{ $project->key }}-{{ $task->parent->number }}</a></span>@endif
            <span class="ms-auto">{{ rel($task->updated_at) }}</span>
        </div>
        <input class="tp-title form-control form-control-lg border-0 px-0 fw-bold" data-field="title" value="{{ $task->title }}" maxlength="200" {{ $disabled }} aria-label="Judul">
        <div class="d-flex flex-wrap gap-2 align-items-center mt-2">
            <select class="form-select form-select-sm w-auto fw-semibold" data-field="column_id" style="border-color:{{ $task->column->color }};color:{{ $task->column->color }}" {{ $disabled }} aria-label="Status">
                @foreach ($columns as $c)<option value="{{ $c->id }}" @selected($c->id === $task->column_id)>{{ $c->name }}</option>@endforeach
            </select>
            @if ($task->blocked)<span class="badge badge-soft-danger"><i class="bi bi-slash-circle me-1"></i>Blocked</span>@endif
            @if ($task->isOverdue())<span class="badge badge-soft-danger"><i class="bi bi-alarm me-1"></i>Terlambat {{ (int) $task->due_date->diffInDays(today()) }} hari</span>@endif
            <span class="small text-muted" title="Waktu di kolom ini"><i class="bi bi-hourglass-split"></i> {{ $task->daysInColumn() }} hari di kolom ini</span>
            @if ($canEdit)
                <div class="ms-auto dropdown"><button class="btn btn-light btn-sm" data-bs-toggle="dropdown" aria-label="Aksi"><i class="bi bi-three-dots"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><button type="button" class="dropdown-item" data-bs-toggle="collapse" data-bs-target="#tp-delegate-{{ $task->id }}"><i class="bi bi-arrow-left-right me-2"></i>Delegasikan…</button></li>
                        <li><form method="POST" action="{{ route('tasks.destroy', $task) }}" data-ajax data-after="deleted" data-confirm="Hapus {{ $code }}? Anda bisa membatalkannya sesaat setelah dihapus." data-confirm-ok="Ya, hapus">@csrf @method('DELETE')<button class="dropdown-item text-danger"><i class="bi bi-trash me-2"></i>Hapus tugas</button></form></li>
                    </ul></div>
            @endif
        </div>
        @if ($task->delegated_by_id && $task->delegated_at && $task->assignee_id)
            <div class="small mt-2 px-2 py-1 rounded" style="background:#eff6ff;color:#1e40af"><i class="bi bi-arrow-left-right me-1"></i>Didelegasikan oleh <b>{{ $task->delegator?->name ?? 'pengguna terhapus' }}</b> kepada <b>{{ $task->assignee?->name }}</b> · {{ rel($task->delegated_at) }}@if ($task->delegation_note) <span class="d-block text-muted fst-italic">“{{ $task->delegation_note }}”</span>@endif</div>
        @endif
        @if ($canEdit)
            <div class="collapse mt-2" id="tp-delegate-{{ $task->id }}">
                <form method="POST" action="{{ route('tasks.delegate', $task) }}" data-ajax data-after="refresh" class="border rounded p-2 bg-light">@csrf
                    <div class="small fw-semibold mb-1">Delegasikan ke</div>
                    <select name="assignee_id" class="form-select form-select-sm mb-2" required aria-label="Penerima">
                        <option value="">Pilih anggota…</option>
                        @foreach ($delegates as $u)@if ($u->id !== $task->assignee_id)<option value="{{ $u->id }}">{{ $u->name }}</option>@endif @endforeach
                    </select>
                    <input name="note" class="form-control form-control-sm mb-2" maxlength="300" placeholder="Pesan singkat (opsional): apa yang perlu dikerjakan / konteksnya">
                    <button class="btn btn-primary btn-sm btn-primary-rounded"><i class="bi bi-send me-1"></i>Delegasikan</button>
                </form>
            </div>
        @endif
        <div class="mt-3">
            <div class="d-flex justify-content-between small mb-1"><span class="text-muted">Progres{{ $task->children->isNotEmpty() ? ' (dari subtask)' : ($task->checklist->isNotEmpty() ? ' (kolom + checklist)' : ' (dari kolom)') }}</span><b data-progress-text>{{ num($epicSum['percent'] ?? $progress, 0) }}%</b></div>
            <div class="progress progress-modern" style="height:8px"><div class="progress-bar" data-progress-bar style="width:{{ $epicSum['percent'] ?? $progress }}%"></div></div>
            @if ($epicSum)<div class="small text-muted mt-1">{{ $epicSum['done_count'] }} dari {{ $epicSum['count'] }} tugas dalam epic ini selesai</div>@endif
        </div>
    </div>

    <ul class="nav nav-tabs px-3" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tp-detail-{{ $task->id }}" type="button">Detail</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tp-comments-{{ $task->id }}" type="button">Komentar <span class="badge badge-soft-secondary">{{ $task->comments->count() }}</span></button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tp-time-{{ $task->id }}" type="button">Waktu <span class="badge badge-soft-secondary">{{ hm($minutes) }}</span></button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tp-history-{{ $task->id }}" type="button">Riwayat</button></li>
    </ul>

    <div class="tab-content p-3">
        <div class="tab-pane fade show active" id="tp-detail-{{ $task->id }}">
            <div class="row g-3 mb-3">
                <div class="col-6"><label class="form-label small text-muted mb-1">Assignee</label>
                    <select class="form-select form-select-sm" data-field="assignee_id" {{ $disabled }}><option value="">Belum ditugaskan</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected($task->assignee_id === $u->id)>{{ $u->name }}</option>@endforeach</select></div>
                <div class="col-6"><label class="form-label small text-muted mb-1">Prioritas</label>
                    <select class="form-select form-select-sm" data-field="priority" {{ $disabled }}>@foreach (config('devflow.priorities') as $k => $m)<option value="{{ $k }}" @selected($task->priority === $k)>{{ $m[0] }}</option>@endforeach</select></div>
                <div class="col-6"><label class="form-label small text-muted mb-1">Tipe</label>
                    <select class="form-select form-select-sm" data-field="type" {{ $disabled || $task->parent_id ? 'disabled' : '' }}>@foreach (config('devflow.types') as $k => $m)@if ($k !== 'subtask' || $task->parent_id)<option value="{{ $k }}" @selected($task->type === $k)>{{ $m[0] }}</option>@endif @endforeach</select></div>
                <div class="col-6"><label class="form-label small text-muted mb-1">Epic</label>
                    <select class="form-select form-select-sm" data-field="epic_id" {{ $disabled || $task->type === 'epic' || $task->parent_id ? 'disabled' : '' }}><option value="">Tanpa epic</option>@foreach ($epics as $e)<option value="{{ $e->id }}" @selected($task->epic_id === $e->id)>{{ $e->title }}</option>@endforeach</select></div>
                @if ($project->usesSprints() && $task->type !== 'epic' && ! $task->parent_id)
                    <div class="col-6"><label class="form-label small text-muted mb-1">Sprint</label>
                        <select class="form-select form-select-sm" data-field="sprint_id" {{ $disabled }}><option value="">Backlog</option>@foreach ($sprints as $s)<option value="{{ $s->id }}" @selected($task->sprint_id === $s->id)>{{ $s->name }}{{ $s->status === 'active' ? ' (aktif)' : '' }}</option>@endforeach</select></div>
                @endif
                <div class="col-3"><label class="form-label small text-muted mb-1">Story point</label><input type="number" step="0.5" min="0" class="form-control form-control-sm" data-field="story_points" value="{{ $task->story_points }}" {{ $disabled }}></div>
                <div class="col-3"><label class="form-label small text-muted mb-1">Estimasi (jam)</label><input type="number" step="0.5" min="0" class="form-control form-control-sm" data-field="estimate_hours" value="{{ $task->estimate_hours }}" {{ $disabled }}></div>
                <div class="col-6"><label class="form-label small text-muted mb-1">Mulai</label><input type="date" class="form-control form-control-sm" data-field="start_date" value="{{ $task->start_date?->format('Y-m-d') }}" {{ $disabled }}></div>
                <div class="col-6"><label class="form-label small text-muted mb-1">Due date</label><input type="date" class="form-control form-control-sm" data-field="due_date" value="{{ $task->due_date?->format('Y-m-d') }}" {{ $disabled }}></div>
            </div>

            @if ($labels->isNotEmpty())
                <div class="mb-3"><label class="form-label small text-muted mb-1">Label</label>
                    <div class="d-flex flex-wrap gap-2" data-labels>
                        @foreach ($labels as $l)<label class="tag tag-check" style="--c:{{ $l->color }}"><input type="checkbox" value="{{ $l->id }}" class="d-none" @checked($task->labels->contains($l->id)) {{ $disabled }}><span>{{ $l->name }}</span></label>@endforeach
                    </div></div>
            @endif

            @if ($fields->isNotEmpty())
                <div class="row g-3 mb-3">
                    @foreach ($fields as $f)
                        <div class="col-6"><label class="form-label small text-muted mb-1">{{ $f->name }}</label>
                            @if ($f->type === 'select')<select class="form-select form-select-sm" data-custom="{{ $f->id }}" {{ $disabled }}><option value=""></option>@foreach ($f->options ?? [] as $o)<option @selected(($values[$f->id] ?? '') === $o)>{{ $o }}</option>@endforeach</select>
                            @else<input type="{{ ['number' => 'number', 'date' => 'date'][$f->type] ?? 'text' }}" class="form-control form-control-sm" data-custom="{{ $f->id }}" value="{{ $values[$f->id] ?? '' }}" maxlength="500" {{ $disabled }}>@endif</div>
                    @endforeach
                </div>
            @endif

            <div class="mb-3 p-2 rounded {{ $task->blocked ? 'bg-danger-subtle' : 'bg-light' }}">
                <div class="form-check form-switch mb-1"><input class="form-check-input" type="checkbox" id="blk{{ $task->id }}" data-blocked @checked($task->blocked) {{ $disabled }}><label class="form-check-label fw-semibold" for="blk{{ $task->id }}"><i class="bi bi-slash-circle me-1"></i>Blocked (terhambat)</label></div>
                <input class="form-control form-control-sm {{ $task->blocked ? '' : 'd-none' }}" data-field="blocked_reason" placeholder="Apa yang menghambat? (Lead akan diberi tahu)" value="{{ $task->blocked_reason }}" maxlength="250" {{ $disabled }}>
            </div>

            <div class="mb-3"><label class="form-label small text-muted mb-1">Deskripsi</label>
                <textarea class="form-control" rows="5" data-field="description" maxlength="20000" placeholder="Tambahkan deskripsi, kriteria selesai, atau tautan…" {{ $disabled }}>{{ $task->description }}</textarea></div>

            @if ($task->type !== 'epic' && ! $task->parent_id)
                <div class="mb-3">
                    <div class="d-flex align-items-center mb-1"><b>Subtask</b><span class="small text-muted ms-2">{{ $task->children->where('column.category', 'done')->count() }}/{{ $task->children->count() }}</span></div>
                    @foreach ($task->children as $c)
                        <a class="d-flex align-items-center gap-2 py-1 border-bottom text-reset" href="{{ route('tasks.show', $c->id) }}" data-task-link="{{ route('tasks.show', $c->id) }}">
                            <i class="bi {{ $c->column->category === 'done' ? 'bi-check-circle-fill text-success' : 'bi-circle text-muted' }}"></i>
                            <span class="flex-grow-1 {{ $c->column->category === 'done' ? 'text-decoration-line-through text-muted' : '' }}">{{ $c->title }}</span>
                            <span class="small text-muted">{{ $c->column->name }}</span>@if ($c->assignee)<span class="avatar" style="background:{{ $c->assignee->color() }}">{{ $c->assignee->initials() }}</span>@endif
                        </a>
                    @endforeach
                    @if ($canEdit)<input class="form-control form-control-sm mt-2" data-quick-sub="{{ route('tasks.quick', $project) }}" data-parent="{{ $task->id }}" placeholder="+ Tambah subtask (Enter)" maxlength="300">@endif
                </div>
            @endif

            <div class="mb-3">
                <div class="d-flex align-items-center mb-1"><b>Checklist</b><span class="small text-muted ms-2">{{ $doneChecks }}/{{ $task->checklist->count() }}</span></div>
                @foreach ($task->checklist as $item)
                    <div class="d-flex align-items-center gap-2 py-1">
                        <form method="POST" action="{{ route('checklist.update', $item) }}" data-ajax data-after="refresh" class="d-flex align-items-center gap-2 flex-grow-1">@csrf @method('PUT')
                            <input type="hidden" name="done" value="0"><input type="checkbox" class="form-check-input mt-0" name="done" value="1" data-submit-on-change @checked($item->done) {{ $disabled }}>
                            <span class="{{ $item->done ? 'text-decoration-line-through text-muted' : '' }}">{{ $item->body }}</span></form>
                        @if ($canEdit)<form method="POST" action="{{ route('checklist.destroy', $item) }}" data-ajax data-after="refresh">@csrf @method('DELETE')<button class="btn btn-sm text-muted p-0" aria-label="Hapus item"><i class="bi bi-x-lg"></i></button></form>@endif
                    </div>
                @endforeach
                @if ($canEdit)<form method="POST" action="{{ route('checklist.store', $task) }}" data-ajax data-after="refresh" class="mt-1">@csrf<input name="body" class="form-control form-control-sm" placeholder="+ Tambah item (Enter; tempel beberapa baris sekaligus)" maxlength="250"></form>@endif
            </div>

            <div class="mb-1">
                <div class="d-flex align-items-center mb-1"><b>Lampiran</b></div>
                @foreach ($task->attachments as $a)
                    <div class="d-flex align-items-center gap-2 py-1 border-bottom"><i class="bi bi-paperclip"></i>
                        <a href="{{ route('attachments.download', $a) }}" data-no-loading class="flex-grow-1 text-truncate">{{ $a->name }}</a><span class="small text-muted">{{ $a->sizeLabel() }}</span>
                        @if ($canEdit && ($a->user_id === me()->id || $canManage))<form method="POST" action="{{ route('attachments.destroy', $a) }}" data-ajax data-after="refresh" data-confirm="Hapus lampiran {{ $a->name }}?">@csrf @method('DELETE')<button class="btn btn-sm text-muted p-0"><i class="bi bi-x-lg"></i></button></form>@endif</div>
                @endforeach
                @if ($canEdit)<form method="POST" action="{{ route('attachments.store', $task) }}" enctype="multipart/form-data" data-ajax data-after="refresh" class="mt-2"><input type="file" name="file" class="form-control form-control-sm" data-submit-on-change required></form>@endif
            </div>
        </div>

        <div class="tab-pane fade" id="tp-comments-{{ $task->id }}">
            @forelse ($task->comments as $c)
                <div class="d-flex gap-2 mb-3"><span class="avatar avatar-lg" style="background:{{ $c->user?->color() ?? '#94a3b8' }}">{{ $c->user?->initials() ?? '?' }}</span>
                    <div class="flex-grow-1"><div class="small"><b>{{ $c->user?->name ?? 'Pengguna dihapus' }}</b> <span class="text-muted">· {{ rel($c->created_at) }}</span>
                        @if ($canEdit && ($c->user_id === me()->id || $canManage))<form class="d-inline" method="POST" action="{{ route('comments.destroy', $c) }}" data-ajax data-after="refresh" data-confirm="Hapus komentar ini?">@csrf @method('DELETE')<button class="btn btn-sm p-0 text-muted ms-1"><i class="bi bi-trash"></i></button></form>@endif</div>
                        <div class="comment-body">{!! preg_replace('/@([\pL\d_.-]+)/u', '<span class="mention">@$1</span>', nl2br(e($c->body))) !!}</div></div></div>
            @empty<div class="text-muted small mb-3">Belum ada komentar.</div>@endforelse
            @if ($canEdit)
                <form method="POST" action="{{ route('tasks.comment', $task) }}" data-ajax data-after="refresh">@csrf
                    <textarea name="body" rows="3" class="form-control mb-2" maxlength="5000" placeholder="Tulis komentar… gunakan @nama untuk menyebut anggota" required></textarea>
                    <button class="btn btn-primary btn-primary-rounded btn-sm"><i class="bi bi-send me-1"></i>Kirim</button></form>
            @endif
        </div>

        <div class="tab-pane fade" id="tp-time-{{ $task->id }}">
            <div class="d-flex justify-content-between mb-2"><b>Total {{ hm($minutes) }}</b>@if ($task->estimate_hours)<span class="small text-muted">estimasi {{ num($task->estimate_hours) }} jam · {{ num($minutes / 60 / max($task->estimate_hours, 0.01) * 100, 0) }}%</span>@endif</div>
            @forelse ($task->timeLogs as $l)
                <div class="d-flex align-items-center gap-2 py-1 border-bottom"><span class="small text-muted" style="width:90px">{{ tgl($l->work_date) }}</span><b style="width:64px">{{ hm($l->minutes) }}</b><span class="flex-grow-1 small">{{ $l->user?->name }}{{ $l->note ? ' — '.$l->note : '' }}</span>
                    @if ($canEdit && ($l->user_id === me()->id || $canManage))<form method="POST" action="{{ route('time.destroy', $l) }}" data-ajax data-after="refresh" data-confirm="Hapus catatan waktu ini?">@csrf @method('DELETE')<button class="btn btn-sm p-0 text-muted"><i class="bi bi-x-lg"></i></button></form>@endif</div>
            @empty<div class="text-muted small">Belum ada waktu tercatat.</div>@endforelse
            @if ($canEdit)
                <form method="POST" action="{{ route('time.store', $task) }}" data-ajax data-after="refresh" class="row g-2 mt-3">@csrf
                    <div class="col-4"><input name="duration" class="form-control form-control-sm" placeholder="1j30m / 1.5j / 90" required maxlength="20"></div>
                    <div class="col-4"><input type="date" name="work_date" class="form-control form-control-sm" max="{{ today()->format('Y-m-d') }}" value="{{ today()->format('Y-m-d') }}"></div>
                    <div class="col-4"><button class="btn btn-primary btn-primary-rounded btn-sm w-100">Catat</button></div>
                    <div class="col-12"><input name="note" class="form-control form-control-sm" placeholder="Catatan (opsional)" maxlength="250"></div></form>
            @endif
        </div>

        <div class="tab-pane fade" id="tp-history-{{ $task->id }}">
            @if ($task->history->isNotEmpty())
                <div class="small fw-semibold mb-1">Perjalanan status</div>
                @foreach ($task->history as $h)<div class="small py-1 border-bottom">{{ $h->from?->name ?? '—' }} → <b>{{ $h->to?->name ?? '—' }}</b> <span class="text-muted">· {{ $h->user?->name ?? 'otomasi' }} · {{ tgl($h->moved_at, true) }}@if ($h->seconds_in_from !== null) · {{ $h->seconds_in_from >= 86400 ? round($h->seconds_in_from / 86400, 1).' hari' : hm((int) round($h->seconds_in_from / 60)) }} di {{ $h->from?->name }}@endif</span></div>@endforeach
            @endif
            <div class="small fw-semibold mt-3 mb-1">Aktivitas</div>
            @forelse ($task->activities->take(40) as $a)<div class="small py-1 border-bottom"><b>{{ $a->user?->name ?? 'Sistem' }}</b> {{ \App\Services\ActivityService::label($a->action) }}@if ($a->detail) <span class="text-muted">— {{ $a->detail }}</span>@endif <span class="text-muted">· {{ rel($a->created_at) }}</span></div>@empty<div class="text-muted small">Belum ada aktivitas.</div>@endforelse
        </div>
    </div>
</div>
