@php
    $topbarUser = auth()->user();
    $topbarUserId = $topbarUser ? (int) ($topbarUser->id_user ?? $topbarUser->getAuthIdentifier()) : null;
    if (! $topbarUserId && app()->environment('local')) {
        $topbarUserId = \Illuminate\Support\Facades\DB::table('users')
            ->where('email', config('polar.demo_student_email', 'demo.student@polar.test'))
            ->where('role', 'STUDENT')->value('id_user');
    }
    $topbarUnreadNotifications = 0;
    if ($topbarUserId && \Illuminate\Support\Facades\Schema::hasTable('notifications')
        && \Illuminate\Support\Facades\Schema::hasColumn('notifications', 'id_user')
        && \Illuminate\Support\Facades\Schema::hasColumn('notifications', 'is_read')) {
        $topbarUnreadNotifications = (int) \Illuminate\Support\Facades\DB::table('notifications')
            ->where('id_user', (int) $topbarUserId)->where('is_read', 0)->count();
    }
@endphp
<header class="student-topbar">
    <form class="global-search" action="{{ route('student.jobs') }}" method="GET" role="search">
        <x-polar-icon name="search" size="18"/>
        <input
            type="search"
            name="q"
            value="{{ request()->routeIs('student.jobs') ? request('q', '') : '' }}"
            placeholder="Cari lowongan magang, proyek riset, atau mitra industri..."
            aria-label="Cari lowongan, proyek, atau mitra industri"
            autocomplete="off"
        >
        <kbd>Ctrl + K</kbd>
    </form>
    <div class="topbar-actions">
        <a class="icon-button notification-button" href="{{ route('student.notifications') }}" wire:navigate aria-label="Buka notifikasi, {{ $topbarUnreadNotifications }} belum dibaca">
            <x-polar-icon name="bell"/>
            @if($topbarUnreadNotifications > 0)<span class="notification-count">{{ $topbarUnreadNotifications > 99 ? '99+' : $topbarUnreadNotifications }}</span>@endif
        </a>
        <a class="topbar-user" href="{{ route('student.account') }}" wire:navigate aria-label="Menu akun"><x-polar-icon name="user"/></a>
    </div>
</header>
