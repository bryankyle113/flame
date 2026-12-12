<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#b91c1c">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'FLAME') — Gaffud Fire &amp; Rescue</title>

    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="flame-body">
@auth
    <div class="flame-shell">
        @php($unreadNotificationCount = \App\Models\InAppNotification::where('user_id', auth()->id())->whereNull('read_at')->count())

        {{-- Desktop Sidebar --}}
        <aside class="flame-sidebar d-none d-lg-flex">
            @include('layouts.partials.sidebar-nav')
        </aside>

        {{-- Mobile Offcanvas Sidebar --}}
        <div class="offcanvas offcanvas-start flame-mobile-sidebar" tabindex="-1" id="mobileSidebar" aria-labelledby="mobileSidebarLabel">
            <div class="offcanvas-header border-bottom">
                <span class="fw-bold text-danger d-flex align-items-center gap-2" id="mobileSidebarLabel">
                    <i class="bi bi-fire"></i> FLAME
                </span>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>
            <div class="offcanvas-body d-flex flex-column p-3">
                @include('layouts.partials.sidebar-nav')
            </div>
        </div>

        {{-- Main Content Area --}}
        <div class="flex-grow-1 d-flex flex-column min-w-0">
            <header class="flame-topbar px-3 px-lg-4 d-flex align-items-center justify-content-between gap-2 gap-lg-3">
                <div class="flame-header-actions d-flex align-items-center gap-2 flex-grow-1 d-lg-none">
                    <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-controls="mobileSidebar" aria-label="Open menu">
                        <i class="bi bi-list fs-5"></i>
                    </button>
                    <button
                        class="btn btn-outline-secondary btn-sm flame-search-toggle"
                        type="button"
                        aria-controls="flameGlobalSearch"
                        aria-expanded="{{ request()->routeIs('search.index') ? 'true' : 'false' }}"
                        aria-label="{{ request()->routeIs('search.index') ? 'Close search' : 'Open search' }}"
                    >
                        <i class="bi {{ request()->routeIs('search.index') ? 'bi-x-lg' : 'bi-search' }}" aria-hidden="true"></i>
                        <span>{{ request()->routeIs('search.index') ? 'Close search' : 'Search' }}</span>
                    </button>
                </div>

                <form id="flameGlobalSearch" method="GET" action="{{ route('search.index') }}" role="search" class="flame-header-search flex-grow-1{{ request()->routeIs('search.index') ? ' is-open' : '' }}">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input type="search" name="q" class="form-control bg-light border-start-0" placeholder="Search FLAME..." aria-label="Search all FLAME records" value="{{ request()->routeIs('search.index') ? request('q') : '' }}">
                        <button type="submit" class="btn btn-flame" aria-label="Search all FLAME records">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <span class="visually-hidden">Search</span>
                        </button>
                    </div>
                </form>

                <div class="flame-header-end d-flex align-items-center gap-2">
                    <a href="{{ route('notifications.index') }}" class="btn btn-outline-secondary btn-sm flame-notifications-link" aria-label="Notifications, {{ $unreadNotificationCount }} unread">
                        <i class="bi bi-bell" aria-hidden="true"></i>
                        <span class="d-none d-lg-inline">Notifications</span>
                        @if($unreadNotificationCount > 0)
                            <span class="badge rounded-pill bg-danger">{{ $unreadNotificationCount > 99 ? '99+' : $unreadNotificationCount }}</span>
                        @endif
                    </a>

                    <div class="flame-header-profile d-flex align-items-center gap-3">
                        <div class="d-flex align-items-center gap-2">
                            <div class="flame-profile-avatar rounded-circle bg-danger-subtle text-danger fw-semibold d-flex align-items-center justify-content-center" role="img" aria-label="Signed in as {{ auth()->user()->displayName() }}">
                                {{ strtoupper(substr(auth()->user()->displayName(), 0, 2)) }}
                            </div>
                            <div class="d-none d-lg-block lh-sm">
                                <div class="fw-semibold small">{{ auth()->user()->displayName() }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ auth()->user()->role->label ?? 'User' }}</div>
                                @if(auth()->user()->isPersonnel())
                                    <div class="text-muted" style="font-size: 0.68rem;">Field operations: supplies &amp; inspections</div>
                                @else
                                    <div class="text-muted" style="font-size: 0.68rem;">Administration &amp; approvals</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flame-main flex-grow-1">
                @if(session('status'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('status') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <div class="fw-semibold mb-1">Please check the following:</div>
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>

            <footer class="flame-footer bg-white border-top py-2 px-4 text-muted small d-flex justify-content-between">
                <span>FLAME &mdash; Gaffud Fire and Rescue Volunteer Brigade</span>
                <span>v1.0</span>
            </footer>
        </div>
    </div>
@else
    <main class="container py-4 min-vh-100 d-flex flex-column justify-content-center flame-auth-content">
        @if(session('status'))
            <div class="alert alert-success alert-dismissible fade show mx-auto" style="max-width: 420px; width: 100%;" role="alert">
                {{ session('status') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger mx-auto" style="max-width: 420px; width: 100%;" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
@endauth
</body>
</html>
