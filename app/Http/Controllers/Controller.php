<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Support\Access;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

abstract class Controller
{
    protected function user(): User
    {
        return me() ?? abort(403, 'Sesi tidak valid.');
    }

    /** Proyek yang tidak boleh dilihat dijawab 404 agar keberadaannya tidak bocor. */
    protected function authView(Project $p): void
    {
        abort_unless(Access::canView(me(), $p), 404);
    }

    protected function authEdit(Project $p): void
    {
        $this->authView($p);
        abort_unless(Access::canEdit(me(), $p), 403, 'Anda hanya boleh melihat proyek ini.');
    }

    protected function authManage(Project $p): void
    {
        $this->authView($p);
        abort_unless(Access::canManage(me(), $p), 403, 'Hanya Owner/Lead proyek (atau Manajer) yang boleh mengubah ini.');
    }

    /** Balasan seragam: JSON untuk fetch, redirect + pesan untuk form biasa. */
    protected function done(Request $r, string $message, array $json = [], ?string $to = null, string $kind = 'success'): JsonResponse|RedirectResponse
    {
        if ($r->expectsJson()) {
            return response()->json(['ok' => true, 'message' => $message, 'redirect' => $to] + $json);
        }

        return ($to ? redirect($to) : back())->with($kind, $message);
    }

    protected function fail(Request $r, string $message, int $status = 422): JsonResponse|RedirectResponse
    {
        if ($r->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], $status);
        }

        return back()->withInput()->with('error', $message);
    }
}
