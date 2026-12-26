<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Project extends Model
{
    protected $guarded = ['id', 'task_seq'];

    protected $casts = ['start_date' => 'date:Y-m-d', 'due_date' => 'date:Y-m-d'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function columns(): HasMany
    {
        return $this->hasMany(WorkflowColumn::class)->orderBy('position');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function sprints(): HasMany
    {
        return $this->hasMany(Sprint::class)->orderByDesc('id');
    }

    public function labels(): HasMany
    {
        return $this->hasMany(Label::class)->orderBy('name');
    }

    public function automations(): HasMany
    {
        return $this->hasMany(AutomationRule::class);
    }

    public function customFields(): HasMany
    {
        return $this->hasMany(CustomField::class)->orderBy('position');
    }

    public function activeSprint(): ?Sprint
    {
        return $this->sprints()->where('status', 'active')->first();
    }

    public function usesSprints(): bool
    {
        return $this->method !== 'kanban';
    }

    public function memberRole(?User $user): ?string
    {
        return $user ? $this->members->firstWhere('user_id', $user->id)?->role : null;
    }

    /** Nomor tugas berikutnya (KEY-n); aman dari tabrakan karena baris proyek terkunci selama transaksi. */
    public function nextNumber(): int
    {
        return DB::transaction(function () {
            DB::table('projects')->where('id', $this->id)->increment('task_seq');

            return (int) DB::table('projects')->where('id', $this->id)->value('task_seq');
        });
    }

    public function statusLabel(): string
    {
        return config('devflow.project_statuses.'.$this->status, $this->status);
    }

    public function methodLabel(): string
    {
        return config('devflow.methods.'.$this->method, $this->method);
    }
}
