<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Portal Mahasiswa' }} | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-student.css').'?v=20261124-account-sync-1' }}">
    <link rel="stylesheet" href="{{ asset('css/polar-student-home.css') }}?v=20261123-home-db">
    <link rel="stylesheet" href="{{ asset('css/polar-layout-filter-fix.css') }}">
    <link rel="stylesheet" href="{{ asset('css/polar-job-detail.css') }}">
    <link rel="stylesheet" href="{{ asset('css/polar-messages-db.css') }}">
    @livewireStyles
    <link rel="stylesheet" href="{{ asset('css/polar-freelance-marketplace.css').'?v=20261124-marketplace-5' }}">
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
</body>
</html>
