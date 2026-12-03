<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Portal Perusahaan' }} | POLAR</title>
    <link rel="stylesheet" href="{{ asset('css/polar-student.css') }}">
    <link rel="stylesheet" href="{{ asset('css/polar-company.css').'?v=20261201-profile-photos' }}">
    <link rel="stylesheet" href="{{ asset('css/polar-company-pages.css').'?v=20261202-talent-filter-overflow-fix-1' }}">
    <link rel="stylesheet" href="{{ asset('css/polar-messages-db.css').'?v=20261201-profile-links' }}">
    <link rel="stylesheet" href="{{ asset('css/polar-responsive.css') }}?v=20261125-responsive-1">
    <link rel="stylesheet" href="{{ asset('css/polar-compact-navigation.css') }}?v=20261125-compact-nav-1">
    <link rel="stylesheet" href="{{ asset('css/polar-message-inbox.css') }}?v=20261125-inbox-flow-1">
    @livewireStyles
    <link rel="stylesheet" href="{{ asset('css/polar-freelance-marketplace.css').'?v=20261201-profile-links' }}">
<link rel="stylesheet" href="{{ asset('css/polar-sidebar-logout-style.css') }}?v=20261125-logout-style-1">
</head>
<body class="company-body {{ in_array($pageTitle ?? '', ['Verifikasi & Kelola Pelamar', 'Tinjau Berkas Kandidat'], true) ? 'company-applicant-page' : '' }}">
    @php
        $searchPlaceholder = match ($pageTitle ?? '') {
            'Manajemen Lowongan' => 'Cari lowongan, pelamar, atau kualifikasi keahlian...',
            'Verifikasi & Kelola Pelamar' => 'Cari berkas pelamar, posisi lowongan, kandidat...',
            'Tinjau Berkas Kandidat' => 'Cari berkas kandidat, CV, dan portofolio... ',
            'Pencarian Talenta' => 'Cari nama mahasiswa, keahlian, atau program studi...',
            'Chat / Pesan' => 'Cari berkas mahasiswa, talenta vokasi, posisi magang...',
            'Notifikasi' => 'Cari notifikasi, nama mahasiswa, atau aktivitas perusahaan...',
            'Pusat Bantuan & Laporan' => 'Cari nomor tiket laporan kendala, status eskalasi...',
            default => 'Cari mahasiswa, keahlian, atau nomor lamaran...',
        };
    @endphp
    @php
        $companyData = is_array($companyData ?? null) ? $companyData : [];
        $companyHeaderPhotoUrl = $companyData['pic_photo_url'] ?? null;
        $companyHeaderUserId = $companyData['user_id'] ?? auth()->user()?->id_user ?? auth()->id();
        if (!$companyHeaderUserId && app()->environment('local') && \Illuminate\Support\Facades\Schema::hasTable('users')) {
            $companyHeaderUserId = \Illuminate\Support\Facades\DB::table('users')
                ->where('email', config('polar.demo_company_email', 'demo.company.telkom@polar.test'))
                ->where('role', 'COMPANY')->value('id_user');
        }
        $companyHeaderId = $companyData['id'] ?? $companyData['id_company'] ?? null;
        if (!$companyHeaderId && $companyHeaderUserId && \Illuminate\Support\Facades\Schema::hasTable('companies')) {
            $companyHeaderId = \Illuminate\Support\Facades\DB::table('companies')->where('id_user', $companyHeaderUserId)->value('id_company');
        }
        if (!$companyHeaderPhotoUrl && $companyHeaderId && $companyHeaderUserId && \Illuminate\Support\Facades\Schema::hasTable('company_account_profiles')) {
            $companyHeaderPhotoPath = \Illuminate\Support\Facades\DB::table('company_account_profiles')
                ->where('id_company', $companyHeaderId)->where('id_user', $companyHeaderUserId)->value('profile_photo');
            $companyHeaderPhotoUrl = \App\Support\CompanyAccountPhoto::url($companyHeaderPhotoPath, $companyHeaderId, $companyHeaderUserId);
        }
    @endphp
    <div class="company-shell">
        <x-company-sidebar :active-menu="$activeMenu ?? 'home'" :company="$companyData ?? []" />
        <div class="company-workspace">
            <header class="company-topbar">
                <div class="company-search"><x-polar-icon name="search" size="18"/><input type="search" wire:model.live.debounce.350ms="search" placeholder="{{ $searchPlaceholder }}" aria-label="Pencarian portal perusahaan"></div>
                <div class="company-top-actions">
                    @if(($pageTitle ?? '') === 'Chat / Pesan')<span class="company-top-status">● PESAN TERSINKRONISASI</span>@endif
                    <a class="company-icon-button" href="{{ route('company.module', ['section' => 'notifikasi']) }}" wire:navigate aria-label="Notifikasi" title="Notifikasi"><x-polar-icon name="bell"/><span class="company-notification-dot"></span></a>
                    <span class="company-top-user-info"><strong>{{ $companyData['pic_name'] ?? 'PIC Perusahaan' }}</strong><small>{{ $companyData['name'] ?? 'Mitra POLAR' }}</small></span>
                    <a class="company-user-button" href="{{ route('company.module', ['section' => 'profil']) }}" wire:navigate aria-label="Profil perusahaan" title="Profil perusahaan">
                        @if(!empty($companyHeaderPhotoUrl))
                            <img src="{{ $companyHeaderPhotoUrl }}" alt="Foto PIC perusahaan" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                            <span hidden><x-polar-icon name="user" /></span>
                        @else
                            <x-polar-icon name="user" />
                        @endif
                    </a>
                </div>
            </header>
            <main class="company-content">{{ $slot }}</main>
        </div>
    </div>
    @livewireScripts
    @if(config('midtrans.client_key'))
        <script type="text/javascript" src="{{ config('midtrans.snap_js_url') }}" data-client-key="{{ config('midtrans.client_key') }}"></script>
        <script src="{{ asset('js/polar-marketplace-snap.js') }}" defer></script>
    @endif
<script src="{{ asset('js/polar-compact-navigation.js') }}" defer></script>
    <script src="{{ asset('js/polar-validation-focus.js') }}?v=20261126-id-validation-focus-1" defer></script>
</body>
</html>
