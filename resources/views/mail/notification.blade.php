<!DOCTYPE html>
<html lang="id"><body style="font-family:Arial,sans-serif;color:#1f2937;background:#f4f6fb;padding:20px">
<div style="max-width:560px;margin:auto;background:#fff;border-radius:12px;padding:24px">
    <h2 style="margin:0 0 12px;color:#203868">{{ config('app.name') }}</h2>
    <p>Halo {{ $user->name }}, ada pembaruan untuk Anda:</p>
    @foreach ($items as $n)
        <div style="border-left:4px solid #28a8e0;padding:6px 12px;margin:10px 0;background:#f8fafc">
            <strong>{{ $n->title }}</strong>
            @if ($n->body)<div style="color:#4b5563;font-size:14px">{{ $n->body }}</div>@endif
            @if ($n->url)<div style="margin-top:4px"><a href="{{ url($n->url) }}" style="color:#203868">Buka di {{ config('app.name') }}</a></div>@endif
        </div>
    @endforeach
    <p style="color:#6b7280;font-size:12px">Atur frekuensi email di menu Notifikasi.</p>
</div></body></html>
