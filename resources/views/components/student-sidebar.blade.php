@props(['activeMenu' => 'home'])

@php
    /**
     * Resolve the sidebar identity from the authenticated student. In local demo
     * mode, use the same configured demo account as Account::currentStudent().
     */
    $sidebarUser = auth()->user();
    $sidebarUserId = null;

    if ($sidebarUser) {
        $sidebarUserId = $sidebarUser->getAuthIdentifier();
    } elseif (app()->environment('local')) {
        $demoEmail = config('polar.demo_student_email', 'demo.student@polar.test');
        $sidebarUser = \Illuminate\Support\Facades\DB::table('users')
            ->where('email', $demoEmail)
            ->where('role', 'STUDENT')
            ->first();
        $sidebarUserId = $sidebarUser->id_user ?? null;
    }

    $sidebarStudent = $sidebarUserId
        ? \Illuminate\Support\Facades\DB::table('students')
            ->where('id_user', $sidebarUserId)
            ->first(['id_student', 'name', 'student_number'])
        : null;

    $sidebarStudentName = trim((string) (
        ($sidebarUser->full_name ?? null)
        ?: ($sidebarStudent->name ?? null)
        ?: ($sidebarUser->name ?? null)
        ?: 'Mahasiswa'
    ));

    $sidebarStudentNumber = trim((string) ($sidebarStudent->student_number ?? ''));
    $sidebarUnreadNotificationCount = 0;
    $sidebarUnreadMessageCount = 0;

    if ($sidebarUserId && \Illuminate\Support\Facades\Schema::hasTable('notifications')
        && \Illuminate\Support\Facades\Schema::hasColumn('notifications', 'id_user')
        && \Illuminate\Support\Facades\Schema::hasColumn('notifications', 'is_read')) {
        $sidebarUnreadNotificationCount = (int) \Illuminate\Support\Facades\DB::table('notifications')
            ->where('id_user', (int) $sidebarUserId)->where('is_read', 0)->count();
    }

    if ($sidebarUserId && \Illuminate\Support\Facades\Schema::hasTable('messages')
        && \Illuminate\Support\Facades\Schema::hasTable('conversation_participants')
        && \Illuminate\Support\Facades\Schema::hasColumn('messages', 'read_at')) {
        $sidebarUnreadMessageCount = (int) \Illuminate\Support\Facades\DB::table('messages as m')
            ->join('conversation_participants as cp', 'cp.id_conversation', '=', 'm.id_conversation')
            ->where('cp.id_user', (int) $sidebarUserId)
            ->where('m.id_user', '<>', (int) $sidebarUserId)
            ->whereNull('m.read_at')->count();
    }
@endphp

<aside class="student-sidebar">
    <a class="brand" href="{{ route('student.dashboard') }}" wire:navigate aria-label="POLAR Beranda">
        <span class="brand-mark">P</span>
        <span class="brand-copy"><strong>POLAR <em>MAHASISWA</em></strong><small>Polinela Career Hub</small></span>
    </a>

    <nav class="student-nav" aria-label="Navigasi mahasiswa">
        <a href="{{ route('student.dashboard') }}" wire:navigate class="nav-link {{ $activeMenu === 'home' ? 'active' : '' }}">
            <x-polar-icon name="home"/> <span>Beranda</span>
        </a>
        <a href="{{ route('student.jobs') }}" wire:navigate class="nav-link {{ $activeMenu === 'jobs' ? 'active' : '' }}">
            <x-polar-icon name="briefcase"/> <span>Lowongan</span>
        </a>
        <a href="{{ route('student.freelance') }}" wire:navigate class="nav-link {{ $activeMenu === 'freelance' ? 'active' : '' }}">
            <x-polar-icon name="code"/> <span>Freelance</span>
        </a>
        <a href="{{ route('student.messages') }}" wire:navigate class="nav-link {{ $activeMenu === 'messages' ? 'active' : '' }}">
            <x-polar-icon name="message"/> <span>Pesan</span>
            @if($sidebarUnreadMessageCount > 0)<span class="nav-count">{{ $sidebarUnreadMessageCount > 99 ? '99+' : $sidebarUnreadMessageCount }}</span>@endif
        </a>
        <a href="{{ route('student.notifications') }}" wire:navigate class="nav-link {{ $activeMenu === 'notifications' ? 'active' : '' }}">
            <x-polar-icon name="bell"/> <span>Notifikasi</span>
            @if($sidebarUnreadNotificationCount > 0)<span class="nav-count">{{ $sidebarUnreadNotificationCount > 99 ? '99+' : $sidebarUnreadNotificationCount }}</span>@endif
        </a>
        <a href="{{ route('student.account') }}" wire:navigate class="nav-link {{ $activeMenu === 'account' ? 'active' : '' }}">
            <x-polar-icon name="user-cog"/> <span>Menu &amp; Akun</span>
        </a>
    </nav>

    <div class="student-profile-mini">
        <span class="profile-avatar"><x-polar-icon name="graduation" size="22"/></span>
        <span class="profile-mini-copy">
            <strong>{{ $sidebarStudentName }} <i class="online-dot"></i></strong>
            <small>{{ $sidebarStudentNumber !== '' ? 'NPM '.$sidebarStudentNumber : 'Akun Mahasiswa' }}</small>
            <b>MAHASISWA AKTIF</b>
        </span>
        <span class="profile-chevron">⌄</span>
    </div>
    <x-polar-logout-button />
</aside>
