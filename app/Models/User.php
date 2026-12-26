<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Cermin pengguna Portal. Dibuat/diperbarui otomatis oleh SyncPortalUser; kata sandi tidak disimpan di sini. */
class User extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['last_seen_at' => 'datetime'];

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_members')->withPivot('role');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /** Admin atau Manajer: boleh melihat semua proyek. */
    public function isManager(): bool
    {
        return in_array($this->role, ['admin', 'manager'], true);
    }

    public function isViewer(): bool
    {
        return $this->role === 'viewer';
    }

    public function initials(): string
    {
        return strtoupper(mb_substr(preg_replace('/[^\pL\pN ]+/u', '', $this->name) ?: '?', 0, 2));
    }

    /** Warna avatar stabil dari nama. */
    public function color(): string
    {
        $palette = ['#2563eb', '#7c3aed', '#db2777', '#ea580c', '#16a34a', '#0891b2', '#ca8a04', '#475569'];

        return $palette[crc32($this->name) % count($palette)];
    }

    /** Kata pertama nama untuk @mention, mis. "Budi Santoso" -> "budi". */
    public function handle(): string
    {
        return Str::lower(Str::before(Str::ascii(trim($this->name)), ' '));
    }
}
