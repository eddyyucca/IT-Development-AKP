<?php

namespace App\Services;

use App\Mail\NotificationMail;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    /** @param iterable<User> $users */
    public function send(iterable $users, string $type, string $title, ?string $body = null, ?string $url = null, ?User $except = null): void
    {
        $seen = [];
        foreach ($users as $u) {
            if (! $u || isset($seen[$u->id]) || ($except && $u->id === $except->id) || $u->notify_mode === 'off') {
                continue;
            }
            $seen[$u->id] = true;
            $n = Notification::create(['user_id' => $u->id, 'type' => $type, 'title' => mb_substr($title, 0, 250), 'body' => $body ? mb_substr($body, 0, 480) : null, 'url' => $url]);
            if ($u->notify_mode === 'instant' && $u->email) {
                $this->email($u, [$n]) && $n->update(['emailed_at' => now()]);
            }
        }
    }

    /** Kirim email berisi beberapa notifikasi; kegagalan email tidak boleh menggagalkan aksi pengguna. */
    public function email(User $u, array $items): bool
    {
        try {
            Mail::to($u->email)->send(new NotificationMail($u, $items));

            return true;
        } catch (\Throwable $e) {
            Log::warning('Email notifikasi gagal: '.$e->getMessage());

            return false;
        }
    }

    /** Ringkasan harian untuk pengguna bermode "daily": notifikasi yang belum dikirim lewat email. */
    public function digest(): int
    {
        $sent = 0;
        User::where('notify_mode', 'daily')->whereNotNull('email')->each(function (User $u) use (&$sent) {
            $items = Notification::where('user_id', $u->id)->whereNull('emailed_at')->orderBy('id')->limit(50)->get();
            if ($items->isNotEmpty() && $this->email($u, $items->all())) {
                Notification::whereIn('id', $items->pluck('id'))->update(['emailed_at' => now()]);
                $sent++;
            }
        });

        return $sent;
    }
}
