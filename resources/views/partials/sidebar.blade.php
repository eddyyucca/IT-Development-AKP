@php
    $unread = me() ? \App\Models\Notification::where('user_id', me()->id)->whereNull('read_at')->count() : 0;
    $items = [
        ['Beranda', 'bi bi-house-door', route('dashboard.index'), request()->routeIs('dashboard.*'), null],
        ['Proyek', 'bi bi-kanban', route('projects.index'), request()->routeIs('projects.index', 'projects.create'), null],
        ['Laporan', 'bi bi-file-earmark-bar-graph', route('reports.index'), request()->routeIs('reports.*'), null],
        ['Dokumentasi', 'bi bi-journal-code', route('docs'), request()->routeIs('docs'), null],
        ['Notifikasi', 'bi bi-bell', route('notifications.index'), request()->routeIs('notifications.*'), $unread ?: null],
    ];
    $nav = $project ?? null;
@endphp
<div class="sidebar-section">
    @foreach ($items as [$title, $icon, $href, $active, $badge])
        <a href="{{ $href }}" class="sidebar-link {{ $active ? 'active' : '' }}">
            <span class="sidebar-link-icon"><i class="{{ $icon }}"></i></span>
            <span class="sidebar-link-text">{{ $title }}</span>
            @if ($badge)<span class="badge rounded-pill badge-soft-warning ms-auto">{{ $badge }}</span>@endif
        </a>
    @endforeach
</div>
@if ($nav instanceof \App\Models\Project)
    <div class="sidebar-section">
        <div class="sidebar-section-title" title="{{ $nav->name }}"><span class="dot-proj" style="background:{{ $nav->color }}"></span>{{ \Illuminate\Support\Str::limit($nav->name, 22) }}</div>
        @foreach ([
            ['Ikhtisar', 'bi bi-speedometer2', route('projects.show', $nav), request()->routeIs('projects.show'), true],
            ['Papan', 'bi bi-kanban', route('projects.board', $nav), request()->routeIs('projects.board'), true],
            ['Daftar', 'bi bi-list-task', route('projects.list', $nav), request()->routeIs('projects.list'), true],
            ['Backlog & Sprint', 'bi bi-layers', route('projects.backlog', $nav), request()->routeIs('projects.backlog', 'sprints.*'), $nav->usesSprints()],
            ['Timeline', 'bi bi-bar-chart-steps', route('projects.timeline', $nav), request()->routeIs('projects.timeline'), true],
            ['Kalender', 'bi bi-calendar3', route('projects.calendar', $nav), request()->routeIs('projects.calendar'), true],
            ['Standup', 'bi bi-chat-square-text', route('projects.standup', $nav), request()->routeIs('projects.standup'), true],
            ['Pengaturan', 'bi bi-gear', route('projects.settings', $nav), request()->routeIs('projects.settings'), true],
        ] as [$title, $icon, $href, $active, $show])
            @if ($show)
                <a href="{{ $href }}" class="sidebar-link {{ $active ? 'active' : '' }}">
                    <span class="sidebar-link-icon"><i class="{{ $icon }}"></i></span><span class="sidebar-link-text">{{ $title }}</span>
                </a>
            @endif
        @endforeach
    </div>
@endif
