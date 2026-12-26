<?php

namespace App\Support;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Aturan hak akses. Dua lapis:
 *  1. Level Portal (admin / manager / member / viewer): hak global.
 *  2. Peran di proyek (owner / lead / dev / qa / viewer): hak di proyek tertentu.
 * Admin dan Manajer melihat semua proyek; Anggota/Pengamat hanya proyek tempat mereka terdaftar.
 */
class Access
{
    public static function canCreateProject(?User $u): bool
    {
        return (bool) $u?->isManager();
    }

    public static function canView(?User $u, Project $p): bool
    {
        return $u && ($u->isManager() || self::role($u, $p) !== null);
    }

    /** Boleh membuat dan mengubah tugas, memindahkan kartu, berkomentar, mencatat jam. */
    public static function canEdit(?User $u, Project $p): bool
    {
        if (! $u || $u->isViewer()) {
            return false;
        }

        return $u->isManager() || in_array(self::role($u, $p), ['owner', 'lead', 'dev', 'qa'], true);
    }

    /** Boleh mengubah pengaturan proyek: alur kerja, anggota, otomasi, sprint. */
    public static function canManage(?User $u, Project $p): bool
    {
        if (! $u || $u->isViewer()) {
            return false;
        }

        return $u->isManager() || in_array(self::role($u, $p), ['owner', 'lead'], true);
    }

    public static function isLead(?User $u, Project $p): bool
    {
        return self::canManage($u, $p);
    }

    public static function role(?User $u, Project $p): ?string
    {
        if (! $u) {
            return null;
        }
        $members = $p->relationLoaded('members') ? $p->members : $p->members()->get();

        return $members->firstWhere('user_id', $u->id)?->role;
    }

    /** Proyek yang boleh dilihat pengguna ini. */
    public static function visible(User $u): Builder
    {
        $q = Project::query();

        return $u->isManager() ? $q : $q->whereIn('id', $u->projects()->pluck('projects.id'));
    }
}
