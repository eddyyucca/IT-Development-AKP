<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ config('app.name') }}</title>
    @include('partials.head')
    @stack('styles')
    <script>
        if (localStorage.getItem('sidebarCollapsed') === 'true') document.documentElement.classList.add('sidebar-collapsed-init');
    </script>
</head>

<body style="background:var(--app-bg);">
<div class="app-shell" id="appShell">

    <aside class="sidebar-desktop" id="desktopSidebar">
        @include('partials.brand')
        @include('partials.sidebar')
    </aside>

    <div class="offcanvas offcanvas-start sidebar-offcanvas" tabindex="-1" id="mobileSidebar">
        <div class="offcanvas-header">
            @include('partials.brand', ['compact' => true])
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-0">
            @include('partials.sidebar')
        </div>
    </div>

    <div class="main-shell">
        @include('partials.header')

        <main class="content-shell">
            @include('partials.alerts')
            @yield('content')
        </main>

        @include('partials.footer')
    </div>
</div>

@include('partials.overlays')
@include('partials.loading')
@include('partials.scripts')
</body>
</html>
