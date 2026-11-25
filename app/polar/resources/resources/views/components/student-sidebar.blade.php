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
@endphp

<aside class="student-sidebar">
    <a class="brand" href="{{ route('student.dashboard') }}" wire:navigate aria-label="POLAR Beranda">
        <span class="brand-mark">P</span>
        <span class="brand-copy"><strong>POLAR <em>PRO</em></strong><small>Polinela Career Hub</small></span>
    </a>

    <nav class="student-nav" aria-label="Navigasi mahasiswa">
        <a href="{{ route('student.dashboard') }}" wire:navigate class="nav-link {{ $activeMenu === 'home' ? 'active' : '' }}">
            <x-polar-icon name="home"/> <span>Beranda</span>
        </a>
        <a href="{{ route('student.jobs') }}" wire:navigate class="nav-link {{ $activeMenu === 'jobs' ? 'active' : '' }}">
            <x-polar-icon name="briefcase"/> <span>Lowongan</span>
        </a>
        <a href="{{ route('student.projects') }}" wire:navigate class="nav-link {{ $activeMenu === 'projects' ? 'active' : '' }}">
            <x-polar-icon name="project"/> <span>Proyek</span>
        </a>
        <a href="{{ route('student.messages') }}" wire:navigate class="nav-link {{ $activeMenu === 'messages' ? 'active' : '' }}">
            <x-polar-icon name="message"/> <span>Pesan</span><span class="nav-count">3</span>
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
</aside>
