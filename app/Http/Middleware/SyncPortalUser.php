<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\CurrentUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Menyalin identitas pengguna Portal ke tabel users lokal (untuk assignee, anggota, notifikasi), lalu menyimpannya untuk permintaan ini. */
class SyncPortalUser
{
    public function __construct(private CurrentUser $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $p = portal_user();
        abort_unless($p, 403, 'Sesi Portal tidak ditemukan.');

        $role = $p->is_admin ? 'admin' : (in_array($p->role, ['admin', 'manager', 'member', 'viewer'], true) ? $p->role : 'viewer');
        $user = User::firstOrNew(['portal_id' => (string) $p->id]);
        $dirty = ! $user->exists || $user->name !== $p->name || $user->email !== $p->email || $user->role !== $role || $user->employee_no !== $p->employee_no;
        $user->fill(['name' => $p->name, 'email' => $p->email, 'employee_no' => $p->employee_no, 'role' => $role]);
        // Hindari tulis database di setiap permintaan: hanya bila data berubah atau sudah lewat 10 menit.
        if ($dirty || ! $user->last_seen_at || $user->last_seen_at->lt(now()->subMinutes(10))) {
            $user->last_seen_at = now();
            $user->save();
        }
        $this->current->set($user);

        return $next($request);
    }
}
