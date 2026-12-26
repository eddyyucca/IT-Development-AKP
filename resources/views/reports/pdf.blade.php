@php
    use App\Reports\Report;
    $logo = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('assets/images/akp.png')));
    $land = $r->orientation === 'landscape';
@endphp
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>{{ $r->title }}</title>
<style>
    @page { margin: 28px 30px 46px 30px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: {{ $land ? '8' : '8.5' }}px; color: #1f2937; }
    table { width: 100%; border-collapse: collapse; }
    .head td { vertical-align: middle; padding: 0 0 8px 0; }
    .rule { height: 3px; background: #28a8e0; margin-bottom: 12px; }
    h1 { font-size: 17px; color: #203868; margin: 0 0 2px 0; }
    .sub { color: #6b7280; font-size: 9px; }
    .printed { text-align: right; color: #6b7280; font-size: 7.5px; line-height: 1.5; }
    .meta td { padding: 2px 0; vertical-align: top; }
    .meta .k { width: 130px; color: #4b5563; font-weight: bold; }
    h2 { font-size: 11px; color: #203868; margin: 16px 0 5px 0; padding-bottom: 3px; border-bottom: 1px solid #dde3ee; }
    .kpi { margin-top: 12px; }
    .kpi td { background: #f1f4fa; padding: 7px 9px; border-right: 4px solid #fff; vertical-align: top; }
    .kpi .l { color: #6b7280; font-size: 7.5px; }
    .kpi .v { color: #203868; font-size: 12px; font-weight: bold; margin-top: 2px; }
    .grid th { background: #203868; color: #fff; padding: 5px 6px; font-size: {{ $land ? '7.5' : '8' }}px; text-align: left; border: 1px solid #203868; }
    .grid td { padding: 4px 6px; border: 1px solid #dde3ee; vertical-align: middle; }
    .grid tr.z td { background: #f6f8fc; }
    .grid tr.t td { background: #e4eaf5; font-weight: bold; border-top: 1px solid #203868; }
    .r { text-align: right; } .c { text-align: center; } .b { font-weight: bold; }
    .empty { color: #6b7280; font-style: italic; padding: 8px 0; }
    .note { color: #4b5563; font-style: italic; margin-top: 6px; line-height: 1.5; }
    .sign td { width: 33%; text-align: center; padding-top: 6px; }
    .sign .line { height: 54px; }
    .footer { position: fixed; bottom: -30px; left: 0; right: 0; border-top: 1px solid #dde3ee; padding-top: 5px; color: #6b7280; font-size: 7.5px; }
    .footer .pn:after { content: counter(page); }
</style></head>
<body>
<div class="footer"><table><tr><td>DevFlow &middot; {{ $r->title }}</td><td class="r">Halaman <span class="pn"></span></td></tr></table></div>

<table class="head"><tr>
    <td style="width:{{ $land ? '30%' : '34%' }}"><img src="{{ $logo }}" style="height:46px"></td>
    <td class="printed">Dicetak {{ now()->format('d/m/Y H:i') }}<br>oleh {{ $by }}</td>
</tr></table>
<div class="rule"></div>
<h1>{{ $r->title }}</h1>
@if ($r->subtitle)<div class="sub">{{ $r->subtitle }}</div>@endif

@if ($r->meta)
    <table class="meta" style="margin-top:10px">
        @foreach ($r->meta as $k => $v)<tr><td class="k">{{ $k }}</td><td>{{ Report::text($v) }}</td></tr>@endforeach
    </table>
@endif

@foreach ($r->sections as $s)
    @if ($s['type'] === 'kpi')
        @php($items = array_slice($s['items'], 0, 6))
        <table class="kpi"><tr>
            @foreach ($items as [$label, $value])<td style="width:{{ floor(100 / count($items)) }}%"><div class="l">{{ $label }}</div><div class="v">{{ Report::text($value) }}</div></td>@endforeach
        </tr></table>
    @elseif ($s['type'] === 'table')
        @if (($s['title'] ?? '') !== '')<h2>{{ $s['title'] }}</h2>@endif
        @php($align = $s['align'] ?? [])
        <table class="grid">
            <thead><tr>@foreach ($s['headers'] as $i => $h)@php($a = $align[$i] ?? (Report::isNumeric($s['rows'][0][$i] ?? null) ? 'r' : 'l'))<th class="{{ $a === 'r' ? 'r' : ($a === 'c' ? 'c' : '') }}">{{ $h }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($s['rows'] as $k => $row)
                <tr class="{{ $k % 2 ? 'z' : '' }}">@foreach (array_values($row) as $i => $cell)@php($a = $align[$i] ?? (Report::isNumeric($cell) ? 'r' : 'l'))<td class="{{ $a === 'r' ? 'r' : ($a === 'c' ? 'c' : '') }} {{ is_array($cell) && ! empty($cell['b']) ? 'b' : '' }}">{{ Report::text($cell) }}</td>@endforeach</tr>
            @endforeach
            @if (isset($s['total']))
                <tr class="t">@foreach (array_values($s['total']) as $i => $cell)@php($a = $align[$i] ?? (Report::isNumeric($cell) ? 'r' : 'l'))<td class="{{ $a === 'r' ? 'r' : ($a === 'c' ? 'c' : '') }}">{{ $cell === '' || $cell === null ? '' : Report::text($cell) }}</td>@endforeach</tr>
            @endif
            </tbody>
        </table>
        @if (empty($s['rows']))<div class="empty">Tidak ada data.</div>@endif
    @elseif ($s['type'] === 'note')
        @if ($s['title'] !== '')<h2>{{ $s['title'] }}</h2>@endif
        <div class="note">{{ $s['text'] }}</div>
    @elseif ($s['type'] === 'sign')
        <table class="sign" style="margin-top:22px; page-break-inside: avoid"><tr>@foreach ($s['labels'] as $l)<td>{{ $l }}<div class="line"></div>( ____________________ )</td>@endforeach</tr></table>
    @endif
@endforeach
</body></html>
