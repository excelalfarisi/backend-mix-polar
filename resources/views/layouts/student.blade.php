<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Portal Mahasiswa' }} | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-student.css').'?v=20261124-account-sync-1' }}">
    <link rel="stylesheet" href="{{ asset('css/polar-student-home.css') }}?v=20261201-home-company-logos-no-projects">
    <link rel="stylesheet" href="{{ asset('css/polar-layout-filter-fix.css') }}">
    <link rel="stylesheet" href="{{ asset('css/polar-job-detail.css') }}?v=20261202-job-detail-css-restore-1">
    <link rel="stylesheet" href="{{ asset('css/polar-job-list-company-logo.css') }}?v=20261201-company-logo-list-1">
    <link rel="stylesheet" href="{{ asset('css/polar-messages-db.css') }}">
    <link rel="stylesheet" href="{{ asset('css/polar-responsive.css') }}?v=20261125-responsive-1">
    <link rel="stylesheet" href="{{ asset('css/polar-compact-navigation.css') }}?v=20261125-compact-nav-1">
    <link rel="stylesheet" href="{{ asset('css/polar-message-inbox.css') }}?v=20261125-inbox-flow-1">
        <link rel="stylesheet" href="{{ asset('css/polar-student-chat-inbox-fix.css') }}?v=20261125-student-chat-fix-1">

    <link rel="stylesheet" href="{{ asset('css/polar-student-inbox-mobile-fix.css') }}?v=20261125-student-inbox-mobile-fix-2">
    <link rel="stylesheet" href="{{ asset('css/polar-student-chat-thread-fix.css') }}?v=20261125-student-thread-fix-1">
    @livewireStyles
    <link rel="stylesheet" href="{{ asset('css/polar-freelance-marketplace.css').'?v=20261124-marketplace-5' }}">
<link rel="stylesheet" href="{{ asset('css/polar-sidebar-logout-style.css') }}?v=20261125-logout-style-1">
</head>
<body class="student-body">
    <div class="student-shell">
        <x-student-sidebar :active-menu="$activeMenu ?? 'home'" />
        <div class="student-workspace">
            <x-student-topbar />
            <main class="student-content">
                {{ $slot }}
            </main>
        </div>
    </div>
    @livewireScripts
    @if(config('midtrans.client_key'))
        <script type="text/javascript" src="{{ config('midtrans.snap_js_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
        <script src="{{ asset('js/polar-marketplace-snap.js') }}" defer></script>
    @endif
    <script src="{{ asset('js/polar-student.js') }}"></script>
<script src="{{ asset('js/polar-compact-navigation.js') }}" defer></script>
    <script src="{{ asset('js/polar-validation-focus.js') }}?v=20261126-id-validation-focus-1" defer></script>
</body>
</html>
