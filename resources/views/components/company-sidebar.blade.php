@props(['activeMenu' => 'home', 'company' => []])

@php
    // The company context is normally passed by every company Livewire page.
    // Resolve it here as a safe fallback so the sidebar identity remains correct
    // on nested/detail pages too, and never displays a generic company label.
    $company = is_array($company) ? $company : (array) $company;
    $sidebarAuthUser = auth()->user();
    $sidebarCompanyName = trim((string) ($company['name'] ?? $company['company_name'] ?? ''));

    if ($sidebarCompanyName === '' && \Illuminate\Support\Facades\Schema::hasTable('companies') && \Illuminate\Support\Facades\Schema::hasTable('users')) {
        $sidebarUserId = $sidebarAuthUser?->id_user ?? $sidebarAuthUser?->getAuthIdentifier();

        if (! $sidebarUserId && app()->environment('local')) {
            $demoCompanyEmail = config('polar.demo_company_email', 'demo.company.telkom@polar.test');
            $sidebarUserId = \Illuminate\Support\Facades\DB::table('users')
                ->where('email', $demoCompanyEmail)
                ->where('role', 'COMPANY')
                ->value('id_user');
        }

        if ($sidebarUserId) {
            $sidebarCompany = \Illuminate\Support\Facades\DB::table('companies as c')
                ->join('users as u', 'u.id_user', '=', 'c.id_user')
                ->where('c.id_user', $sidebarUserId)
                ->first([
                    'c.company_name', 'c.address', 'c.id_company',
                    'u.full_name as pic_name', 'u.email as pic_email',
                ]);

            if ($sidebarCompany) {
                $company = array_merge([
                    'name' => (string) $sidebarCompany->company_name,
                    'address' => (string) ($sidebarCompany->address ?? 'Alamat perusahaan belum diisi'),
                    'pic_name' => (string) ($sidebarCompany->pic_name ?? 'PIC Perusahaan'),
                    'pic_email' => (string) ($sidebarCompany->pic_email ?? ''),
                    'id' => (int) $sidebarCompany->id_company,
                ], $company);
            }
        }
    }

    $sidebarCompanyName = trim((string) ($company['name'] ?? $company['company_name'] ?? 'Perusahaan POLAR'));
    $sidebarCompanyAddress = trim((string) ($company['address'] ?? 'Alamat perusahaan belum diisi'));
    $sidebarPicName = trim((string) ($company['pic_name'] ?? $sidebarAuthUser?->full_name ?? 'PIC Perusahaan'));
    $sidebarPicInitials = collect(preg_split('/\s+/', $sidebarPicName))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');

    if (empty($company['pic_photo_url']) && !empty($company['id'])) {
        $sidebarUserId = $company['user_id'] ?? ($sidebarAuthUser?->id_user ?? $sidebarAuthUser?->getAuthIdentifier());
        if ($sidebarUserId && \Illuminate\Support\Facades\Schema::hasTable('company_account_profiles')) {
            $sidebarPhotoPath = \Illuminate\Support\Facades\DB::table('company_account_profiles')
                ->where('id_company', $company['id'])
                ->where('id_user', $sidebarUserId)
                ->value('profile_photo');
            $company['pic_photo_url'] = \App\Support\CompanyAccountPhoto::url($sidebarPhotoPath, $company['id'], $sidebarUserId);
        }
    }
@endphp
<aside class="company-sidebar">
    <a class="company-brand" href="{{ route('company.dashboard') }}">
        <span class="company-brand-mark">P</span>
        <span class="company-brand-copy"><strong>POLAR <em>PERUSAHAAN</em></strong><small>Polinela Career Hub</small></span>
    </a>
    <nav class="company-nav" aria-label="Navigasi perusahaan">
        <a href="{{ route('company.dashboard') }}" class="company-nav-link {{ $activeMenu === 'home' ? 'active' : '' }}"><x-polar-icon name="home"/><span>Beranda</span></a>
        <a href="{{ route('company.jobs.management') }}" class="company-nav-link {{ $activeMenu === 'jobs' ? 'active' : '' }}"><x-polar-icon name="briefcase"/><span>Manajemen Lowongan</span></a>
        <a href="{{ route('company.module', ['section' => 'talenta']) }}" class="company-nav-link {{ $activeMenu === 'talent' ? 'active' : '' }}"><x-polar-icon name="user-cog"/><span>Pencarian Talenta</span></a>
        <a href="{{ route('company.freelance') }}" class="company-nav-link {{ $activeMenu === 'freelance' ? 'active' : '' }}"><x-polar-icon name="code"/><span>Freelance</span></a>
        <a href="{{ route('company.messages') }}" class="company-nav-link {{ $activeMenu === 'messages' ? 'active' : '' }}"><x-polar-icon name="message"/><span>Chat / Pesan</span></a>
        <a href="{{ route('company.module', ['section' => 'profil']) }}" class="company-nav-link {{ $activeMenu === 'profile' ? 'active' : '' }}"><x-polar-icon name="building"/><span>Profil Perusahaan</span></a>
        <a href="{{ route('company.module', ['section' => 'bantuan']) }}" class="company-nav-link {{ $activeMenu === 'support' ? 'active' : '' }}"><x-polar-icon name="clipboard"/><span>Pusat Bantuan &amp; Laporan</span></a>
    </nav>
    <div class="company-sidebar-profile">
        <div class="company-sidebar-company"><strong>{{ $sidebarCompanyName }}</strong><small>{{ $sidebarCompanyAddress }}</small></div>
        <span class="company-verification {{ !empty($company['verified']) ? 'approved' : '' }}">{{ !empty($company['verified']) ? '✓ Perusahaan Terverifikasi' : ($company['verification_status'] ?? 'Status verifikasi') }}</span>
        <div class="company-sidebar-person"><span class="company-person-avatar">
            @if(!empty($company['pic_photo_url']))
                <img src="{{ $company['pic_photo_url'] }}" alt="Foto {{ $sidebarPicName }}" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                <span hidden>{{ $sidebarPicInitials !== '' ? $sidebarPicInitials : 'PIC' }}</span>
            @else
                {{ $sidebarPicInitials !== '' ? $sidebarPicInitials : 'PIC' }}
            @endif
        </span><span><strong>{{ $sidebarPicName }}</strong><small>{{ $company['pic_email'] ?? 'Pengelola akun perusahaan' }}</small></span></div>
    </div>
    <x-polar-logout-button />
</aside>
