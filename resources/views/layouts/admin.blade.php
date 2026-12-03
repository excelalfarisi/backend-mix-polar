<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Portal Admin' }} | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-admin.css') }}?v=20261125-admin-students">
    <link rel="stylesheet" href="{{ asset('css/polar-student-overflow-fix.css') }}?v=20261125-1">
    <link rel="stylesheet" href="{{ asset('css/polar-job-verification.css') }}?v=20261125-26">
    <link rel="stylesheet" href="{{ asset('css/polar-issue-reports.css') }}?v=20261125-1">
    <link rel="stylesheet" href="{{ asset('css/polar-roles-access.css') }}?v=20261201-role-account-management-2">
    <link rel="stylesheet" href="{{ asset('css/polar-responsive.css') }}?v=20261125-responsive-1">
    <link rel="stylesheet" href="{{ asset('css/polar-compact-navigation.css') }}?v=20261125-compact-nav-1">
    <link rel="stylesheet" href="{{ asset('css/polar-message-inbox.css') }}?v=20261125-inbox-flow-1">
    @livewireStyles
<link rel="stylesheet" href="{{ asset('css/polar-sidebar-logout-style.css') }}?v=20261125-logout-style-1">
    <link rel="stylesheet" href="{{ asset('css/polar-admin-refresh.css') }}?v=20261201-admin-refresh-2">
</head>
<body class="admin-body">
    <div class="admin-shell">
        <x-admin-sidebar :active-menu="$activeMenu ?? 'dashboard'" :admin-user="$adminUser ?? null" />
        <div class="admin-workspace">
            <header class="admin-topbar">
                <form class="admin-global-search" method="GET" action="{{ route('admin.module', ['section' => 'mahasiswa-alumni']) }}">
                    <x-polar-icon name="search" size="19" />
                    <input type="search" name="q" value="{{ request()->query('q') }}" placeholder="Cari data mahasiswa, NIM, mitra industri, ID tiket (#TKT/LMR/PRJ)..." aria-label="Cari data POLAR">
                    <kbd>Ctrl + K</kbd>
                </form>
                <div class="admin-top-actions">
                    <a class="admin-icon-button" href="{{ route('admin.module', ['section' => 'notifikasi-sistem']) }}" wire:navigate aria-label="Notifikasi sistem"><x-polar-icon name="bell" size="20" /></a>
                    <div class="admin-top-user"><span class="admin-user-avatar"><x-polar-icon name="user" size="19" /></span><span><strong>{{ $adminUser->full_name ?? 'Administrator POLAR' }}</strong><small>ADMIN POLAR</small></span></div>
                </div>
            </header>
            <main class="admin-content">{{ $slot }}</main>
            <footer class="admin-footer"><span>POLAR • Politeknik Negeri Lampung</span><span>Portal Administrasi &amp; Pusat Karir</span></footer>
        </div>
    </div>
    @livewireScripts
    <script>
        document.addEventListener('keydown', function (event) {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                document.querySelector('.admin-global-search input')?.focus();
            }
        });
    </script>
<script src="{{ asset('js/polar-compact-navigation.js') }}" defer></script>
    <script src="{{ asset('js/polar-validation-focus.js') }}?v=20261126-id-validation-focus-1" defer></script>
</body>
</html>
