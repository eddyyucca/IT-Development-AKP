<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function index()
    {
        $me = $this->user();

        return view('notifications.index', ['items' => Notification::where('user_id', $me->id)->orderByDesc('id')->paginate(30), 'mode' => $me->notify_mode]);
    }

    /** Tandai satu notifikasi dibaca lalu buka tujuannya (hanya alamat internal). */
    public function open(Request $request, Notification $notification)
    {
        abort_unless($notification->user_id === $this->user()->id, 404);
        $notification->update(['read_at' => $notification->read_at ?? now()]);
        $url = (string) $notification->url;
        $root = rtrim(url('/'), '/');
        $internal = $url === $root || str_starts_with($url, $root.'/') || (str_starts_with($url, '/') && ! str_starts_with($url, '//') && ! str_contains($url, '\\'));

        return redirect($internal ? $url : route('notifications.index'));
    }

    public function readAll(Request $request)
    {
        Notification::where('user_id', $this->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return $this->done($request, 'Semua notifikasi ditandai dibaca.');
    }

    public function settings(Request $request)
    {
        $d = $request->validate(['notify_mode' => ['required', Rule::in(['instant', 'daily', 'off'])]]);
        $this->user()->update($d);

        return $this->done($request, 'Pengaturan notifikasi disimpan.');
    }
}
