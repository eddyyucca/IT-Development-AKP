<header class="topbar">
    <div class="container-fluid px-3 px-lg-4">
        <div class="topbar-inner d-flex align-items-center justify-content-between gap-2">

            <div class="d-flex align-items-center gap-2 gap-lg-3 min-w-0 topbar-left">
                {{-- Mobile: buka sidebar offcanvas --}}
                <button class="topbar-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                {{-- Desktop: collapse sidebar --}}
                <button class="topbar-btn d-none d-lg-flex" id="sidebarToggleBtn" title="{{ __('Toggle Sidebar') }}">
                    <i class="bi bi-layout-sidebar fs-5"></i>
                </button>

                {{-- Kembali: ke halaman induk bila halaman mendeklarasikan @section('back-url'), selain itu ke halaman sebelumnya (atau Beranda) --}}
                @unless (request()->routeIs('dashboard.index'))
                    @php($explicitBack = trim($__env->yieldContent('back-url')))
                    <a href="{{ $explicitBack ?: route('dashboard.index') }}" class="topbar-btn" data-back @if ($explicitBack) data-back-explicit @endif title="{{ __('Kembali') }}" aria-label="{{ __('Kembali') }}">
                        <i class="bi bi-arrow-left fs-5"></i>
                    </a>
                @endunless

                <div class="min-w-0">
                    <nav class="d-none d-lg-block" aria-label="{{ __('breadcrumb') }}">
                        <ol class="breadcrumb mb-0" style="font-size:.78rem;">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">{{ __('Beranda') }}</a></li>
                            @yield('breadcrumb')
                        </ol>
                    </nav>
                    <h1 class="page-title mb-0 text-truncate">
                        @hasSection('page-title') @yield('page-title') @else @yield('title', 'Dashboard') @endif
                    </h1>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-shrink-0 topbar-right">
                <div class="d-flex align-items-center gap-2 topbar-filters">
                @stack('topbar-actions')

                </div>

                <button type="button" class="topbar-btn" id="paletteBtn" title="Cari proyek atau tugas (Ctrl/⌘ + K)" aria-label="Cari"><i class="bi bi-search"></i></button>
                @php($unread = $user_unread ?? (me() ? \App\Models\Notification::where('user_id', me()->id)->whereNull('read_at')->count() : 0))
                <a href="{{ route('notifications.index') }}" class="topbar-btn position-relative" title="Notifikasi" aria-label="Notifikasi">
                    <i class="bi bi-bell"></i>
                    @if ($unread)<span class="badge rounded-pill bg-danger position-absolute" style="top:2px;right:0;font-size:.62rem;padding:.2em .45em">{{ $unread > 99 ? '99+' : $unread }}</span>@endif
                </a>

                {{-- $portalUser dibagikan oleh Modules\Portal\Http\Middleware\RequirePortalLogin (identitas dari Portal) --}}
                @php($user = $portalUser ?? null)
                {{-- Nama level untuk tampilan (config/sso.php), bukan kodenya: dept_admin -> Admin Departemen --}}
                @php($roleName = config('sso.roles.'.($user['role'] ?? '-').'.0') ?? ($user['role'] ?? ''))
                <div class="dropdown topbar-user">
                    <div class="user-pill" role="button" data-bs-toggle="dropdown" style="cursor:pointer;">
                        <div class="user-avatar">{{ strtoupper(substr($user['name'] ?? 'Guest', 0, 2)) }}</div>
                        <div class="d-none d-lg-block">
                            <div class="user-name">{{ $user['name'] ?? 'Guest' }}</div>
                            <div class="user-role">{{ $roleName }}</div>
                        </div>
                    </div>
                    <ul class="dropdown-menu dropdown-menu-end" style="border-radius:14px;min-width:200px;">
                        <li class="px-3 py-2 border-bottom">
                            <div class="fw-bold" style="font-size:.88rem;">{{ $user['name'] ?? 'Guest' }}</div>
                            <div class="text-muted" style="font-size:.76rem;">{{ $user['employee_no'] ?? $user['username'] ?? '' }} &middot; {{ $roleName }}</div>
                        </li>
                        <li><a class="dropdown-item" href="{{ portal_sso_url() }}"><i class="bi bi-grid-3x3-gap me-2"></i>{{ __('AKPSatu') }}</a></li>
                        <li><a class="dropdown-item" href="#" data-shortcuts><i class="bi bi-keyboard me-2"></i>Pintasan keyboard</a></li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <li>
                            <form action="{{ route('portal.logout') }}" method="POST">
                                @csrf
                                <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>{{ __('Keluar') }}</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>

        </div>
    </div>
</header>
