@props(['activeMenu' => 'dashboard', 'adminUser' => null])
@php
    $sections = [
        ['label' => 'BERANDA', 'items' => [
            ['key' => 'dashboard', 'label' => 'Dashboard Statistik', 'icon' => 'grid'],
            ['key' => 'aktivitas-terbaru', 'label' => 'Aktivitas Terbaru', 'icon' => 'activity'],
        ]],
        ['label' => 'MANAJEMEN PENGGUNA', 'items' => [
            ['key' => 'mahasiswa-alumni', 'label' => 'Mahasiswa', 'icon' => 'graduation'],
            ['key' => 'mitra-perusahaan', 'label' => 'Mitra Perusahaan', 'icon' => 'building'],
            ['key' => 'roles-hak-akses', 'label' => 'Manajemen Akun & Hak Akses', 'icon' => 'shield'],
            ['key' => 'data-administrator', 'label' => 'Data Administrator', 'icon' => 'id-card'],
        ]],
        ['label' => 'MANAJEMEN LOWONGAN', 'items' => [
            ['key' => 'verifikasi-lowongan', 'label' => 'Verifikasi Lowongan', 'icon' => 'file-check'],
        ]],
        ['label' => 'MODERASI & LAYANAN', 'items' => [
            ['key' => 'moderasi-freelance', 'label' => 'Moderasi Freelance', 'icon' => 'scale'],
            ['key' => 'freelance-payouts', 'label' => 'Pencairan Freelance', 'icon' => 'wallet'],
            ['key' => 'laporan-komplain', 'label' => 'Laporan & Komplain', 'icon' => 'flag'],
            ['key' => 'customer-service', 'label' => 'Customer Service', 'icon' => 'headset'],
        ]],
        ['label' => 'PEMANTAUAN', 'items' => [
            ['key' => 'notifikasi-sistem', 'label' => 'Notifikasi Sistem', 'icon' => 'bell'],
        ]],
    ];

    $adminName = trim((string) ($adminUser->full_name ?? 'Administrator POLAR'));
    $pendingAdminJobs = 0;
    $pendingAdminCompanies = 0;
    if (\Illuminate\Support\Facades\Schema::hasTable('companies') && \Illuminate\Support\Facades\Schema::hasTable('company_verifications')) {
        $latestCompanyVerification = \Illuminate\Support\Facades\DB::table('company_verifications')
            ->selectRaw('id_company, MAX(id_verification) AS latest_id')
            ->groupBy('id_company');
        $pendingAdminCompanies = (int) \Illuminate\Support\Facades\DB::table('companies as c')
            ->leftJoinSub($latestCompanyVerification, 'lv_company', fn ($join) => $join->on('lv_company.id_company', '=', 'c.id_company'))
            ->leftJoin('company_verifications as cv', 'cv.id_verification', '=', 'lv_company.latest_id')
            ->where(fn ($query) => $query->whereNull('cv.verification_status')->orWhere('cv.verification_status', 'PENDING'))
            ->count('c.id_company');
    }
    if (\Illuminate\Support\Facades\Schema::hasTable('jobs')) {
        $pendingQuery = \Illuminate\Support\Facades\DB::table('jobs as j');
        $pendingStatuses = ['PENDING', 'SUBMITTED', 'UNDER_REVIEW', 'PENDING_VERIFICATION', 'PENDING_REVIEW', 'PENDING_ADMIN', 'IN_REVIEW'];
        if (\Illuminate\Support\Facades\Schema::hasTable('job_details')
            && \Illuminate\Support\Facades\Schema::hasColumn('job_details', 'id_job')
            && \Illuminate\Support\Facades\Schema::hasColumn('job_details', 'baak_review_status')) {
            $pendingQuery->leftJoin('job_details as d', 'd.id_job', '=', 'j.id_job')
                ->where(function ($query) use ($pendingStatuses): void {
                    // Do not let an old default APPROVED detail value hide a
                    // PENDING_VERIFICATION status stored on the jobs row.
                    $query->whereIn(\Illuminate\Support\Facades\DB::raw("UPPER(COALESCE(j.status, ''))"), $pendingStatuses)
                        ->orWhereIn(\Illuminate\Support\Facades\DB::raw("UPPER(COALESCE(NULLIF(TRIM(d.baak_review_status), ''), ''))"), $pendingStatuses);
                });
        } else {
            $pendingQuery->whereIn(\Illuminate\Support\Facades\DB::raw('UPPER(j.status)'), $pendingStatuses);
        }
        $pendingAdminJobs = (int) $pendingQuery->distinct()->count('j.id_job');
    }
@endphp
<aside class="admin-sidebar">
    <a class="admin-brand" href="{{ route('admin.dashboard') }}" wire:navigate>
        <span class="admin-brand-mark">P</span>
        <span class="admin-brand-copy"><strong>POLAR <em>ADMIN</em></strong><small>Polinela Career Hub</small></span>
        <span class="admin-brand-collapse" aria-hidden="true"><x-polar-icon name="menu" size="20" /></span>
    </a>
    <nav class="admin-nav" aria-label="Navigasi Admin">
        @foreach($sections as $group)
            <div class="admin-nav-group">
                <p>{{ $group['label'] }}</p>
                @foreach($group['items'] as $item)
                    @php $active = $activeMenu === $item['key']; @endphp
                    @php
                        $itemUrl = match ($item['key']) {
                            'dashboard' => route('admin.dashboard'),
                            'customer-service' => route('admin.customer-service'),
                            'moderasi-freelance' => route('admin.freelance-disputes'),
                            'freelance-payouts' => route('admin.payouts'),
                            'verifikasi-lowongan' => route('admin.job-verification'),
                            'roles-hak-akses' => route('admin.roles-access'),
                            default => route('admin.module', ['section' => $item['key']]),
                        };
                    @endphp
                    <a class="admin-nav-link {{ $active ? 'active' : '' }}" href="{{ $itemUrl }}" wire:navigate>
                        <x-polar-icon :name="$item['icon']" size="20" />
                        <span>{{ $item['label'] }}</span>
                        @if($item['key'] === 'verifikasi-lowongan' && $pendingAdminJobs > 0)
                            <b class="admin-nav-count">{{ $pendingAdminJobs }}</b>
                        @elseif($item['key'] === 'mitra-perusahaan' && $pendingAdminCompanies > 0)
                            <b class="admin-nav-count">{{ $pendingAdminCompanies }}</b>
                        @elseif($item['key'] === 'customer-service')
                            <livewire:admin.customer-service-badge :key="'admin-customer-service-badge'" />
                        @endif
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>
    <div class="admin-sidebar-profile">
        <span class="admin-profile-avatar"><x-polar-icon name="user-cog" size="21" /></span>
        <span class="admin-profile-copy">
            <strong>{{ $adminName }}</strong>
            <small>{{ $adminUser->email ?? 'Akun Administrator POLAR' }}</small>
            <b>ADMIN POLAR</b>
        </span>
    </div>
    <x-polar-logout-button />
</aside>
