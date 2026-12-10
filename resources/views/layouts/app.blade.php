<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'BayanAlert') · BayanAlert</title>
    <link rel="stylesheet" href="{{ asset('css/bayanalert.css') }}">
</head>
<body class="app-body">
<div class="app-shell">
    <div class="sidebar-backdrop" data-sidebar-backdrop hidden></div>
    <aside class="sidebar" id="appSidebar" aria-label="Main sidebar">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark">BA</span>
            <span><strong>BayanAlert</strong><small>Barangay Talon · Amadeo</small></span>
        </a>
        <div class="sidebar-caption">MENU</div>
        <nav class="nav-list" aria-label="Main navigation">
            @if (auth()->user()->isAdmin())
                <a class="nav-link {{ request()->routeIs('admin.*') ? 'active' : '' }}" href="{{ route('admin.index') }}"><span class="nav-icon">▦</span>Admin console</a>
            @else
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="nav-icon">⌂</span>Dashboard</a>
            @endif
            <a class="nav-link {{ request()->routeIs('reports.create') ? 'active' : '' }}" href="{{ route('reports.create') }}"><span class="nav-icon">＋</span>Submit a report</a>
            <a class="nav-link {{ request()->routeIs('reports.index', 'reports.show') ? 'active' : '' }}" href="{{ route('reports.index') }}"><span class="nav-icon">▤</span>My reports</a>
            <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}"><span class="nav-icon">◍</span>Notifications</a>
            <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}"><span class="nav-icon">◉</span>Profile</a>
            <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.edit') }}"><span class="nav-icon">◈</span>Settings</a>
        </nav>
        <div class="sidebar-bottom">
            <div class="sidebar-help"><span class="help-badge">i</span><strong>Need help?</strong><p>For immediate danger, contact a verified local emergency service.</p></div>
            <form action="{{ route('logout') }}" method="POST">@csrf<button class="nav-link nav-button" type="submit"><span class="nav-icon">↪</span>Log out</button></form>
        </div>
    </aside>
    <div class="main-column">
        <header class="topbar">
            <div class="topbar-heading">
                <button class="menu-toggle" type="button" aria-controls="appSidebar" aria-expanded="false" data-sidebar-toggle>
                    <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <span class="sr-only">Open menu</span>
                </button>
                <div><p class="topbar-kicker">COMMUNITY REPORTING</p><h1>@yield('pageTitle', 'Dashboard')</h1></div>
            </div>
            <div class="topbar-actions">
                <x-notification-bell />
                <a class="topbar-user" href="{{ route('profile.edit') }}" aria-label="Open your profile">
                    <span class="avatar">
                        @if (auth()->user()->avatar_path)
                            <img src="{{ route('profile.avatar') }}" alt="">
                        @else
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        @endif
                    </span>
                    <span class="topbar-user-text"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->isAdmin() ? 'Barangay staff' : 'Resident' }}</small></span>
                </a>
            </div>
        </header>
        <main class="page-content">
            @if (session('success'))<div class="flash flash-success" role="status">{{ session('success') }}</div>@endif
            @if ($errors->any())
                <div class="flash flash-error" role="alert"><strong>Please check the form.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
            @endif
            @yield('content')
        </main>
        <footer class="app-footer">BayanAlert · Barangay Talon, Amadeo</footer>
    </div>
</div>
<script src="{{ asset('js/bayanalert.js') }}" defer></script>
@stack('scripts')
</body>
</html>
