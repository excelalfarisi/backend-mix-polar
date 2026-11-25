@props(['activeMenu' => 'dashboard', 'adminUser' => null])
@php
    $sections = [
        ['label' => 'BERANDA', 'items' => [
            ['key' => 'dashboard', 'label' => 'Dashboard Statistik', 'icon' => 'grid'],
            ['key' => 'aktivitas-terbaru', 'label' => 'Aktivitas Terbaru', 'icon' => 'activity'],
            ['key' => 'notifikasi-sistem', 'label' => 'Notifikasi Sistem', 'icon' => 'bell-ring'],
        ]],
        ['label' => 'MANAJEMEN PENGGUNA', 'items' => [
            ['key' => 'mahasiswa-alumni', 'label' => 'Mahasiswa & Alumni', 'icon' => 'graduation'],
            ['key' => 'mitra-perusahaan', 'label' => 'Mitra Perusahaan', 'icon' => 'building'],
            ['key' => 'data-administrator', 'label' => 'Data Administrator', 'icon' => 'id-card'],
        ]],
        ['label' => 'MANAJEMEN LOWONGAN', 'items' => [
            ['key' => 'verifikasi-lowongan', 'label' => 'Verifikasi Lowongan', 'icon' => 'file-check'],
        ]],
        ['label' => 'MODERASI & LAPORAN', 'items' => [
            ['key' => 'laporan-komplain', 'label' => 'Laporan & Komplain', 'icon' => 'flag'],
            ['key' => 'customer-service', 'label' => 'Customer Service', 'icon' => 'headset'],
            ['key' => 'chat-pelapor', 'label' => 'Chat Pelapor', 'icon' => 'message-square'],
        ]],
        ['label' => 'PENGATURAN', 'items' => [
            ['key' => 'roles-hak-akses', 'label' => 'Roles & Hak Akses', 'icon' => 'shield'],
            ['key' => 'keamanan-backup', 'label' => 'Keamanan & Backup', 'icon' => 'lock'],
        ]],
    ];

    $adminName = trim((string) ($adminUser->full_name ?? 'Administrator POLAR'));
    $unreadSystemNotifications = \Illuminate\Support\Facades\Schema::hasTable('notifications')
        ? \Illuminate\Support\Facades\DB::table('notifications')->where('is_read', 0)->count()
        : 0;
    $pendingAdminJobs = \Illuminate\Support\Facades\Schema::hasTable('job_details')
        ? \Illuminate\Support\Facades\DB::table('job_details')->whereIn('baak_review_status', ['PENDING', 'SUBMITTED', 'UNDER_REVIEW'])->count()
        : 0;

    // These three role-specific tables are the authoritative report sources.
    // issue_reports is intentionally excluded because it can be linked to them.
    $openReporterCount = 0;
    foreach (['student_issue_reports', 'company_issue_reports', 'client_support_tickets'] as $reportTable) {
        if (\Illuminate\Support\Facades\Schema::hasTable($reportTable)) {
            $openReporterCount += \Illuminate\Support\Facades\DB::table($reportTable)->whereNotIn('status', ['RESOLVED', 'CLOSED', 'DONE'])->count();
        }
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
                        $itemUrl = $item['key'] === 'dashboard'
                            ? route('admin.dashboard')
                            : ($item['key'] === 'customer-service' ? route('admin.customer-service') : ($item['key'] === 'chat-pelapor' ? route('admin.chat') : route('admin.module', ['section' => $item['key']])));
                    @endphp
                    <a class="admin-nav-link {{ $active ? 'active' : '' }}" href="{{ $itemUrl }}" wire:navigate>
                        <x-polar-icon :name="$item['icon']" size="20" />
                        <span>{{ $item['label'] }}</span>
                        @if($item['key'] === 'verifikasi-lowongan' && $pendingAdminJobs > 0)
                            <b class="admin-nav-count">{{ $pendingAdminJobs }}</b>
                        @elseif($item['key'] === 'notifikasi-sistem' && $unreadSystemNotifications > 0)
                            <b class="admin-nav-count alert">{{ $unreadSystemNotifications }}</b>
                        @elseif($item['key'] === 'customer-service')
                            <livewire:admin.customer-service-badge :key="'admin-customer-service-badge'" />
                        @elseif($item['key'] === 'chat-pelapor' && $openReporterCount > 0)
                            <b class="admin-nav-count">{{ $openReporterCount }}</b>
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
        <span class="admin-profile-status"><x-polar-icon name="log-out" size="18" /></span>
    </div>
</aside>
