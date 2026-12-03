@php
    $topbarUser = auth()->user();
    $topbarUserId = $topbarUser ? (int) ($topbarUser->id_user ?? $topbarUser->getAuthIdentifier()) : null;
    if (! $topbarUserId && app()->environment('local')) {
        $topbarUserId = \Illuminate\Support\Facades\DB::table('users')
            ->where('email', config('polar.demo_student_email', 'demo.student@polar.test'))
            ->where('role', 'STUDENT')->value('id_user');
    }
    $topbarProfilePhotoUrl = $topbarUserId
        ? \App\Support\StakeholderAvatar::urlForUser($topbarUserId, 'STUDENT')
        : null;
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
        <a class="topbar-user" href="{{ route('student.account') }}" wire:navigate aria-label="Menu akun" title="Profil akun" style="overflow:hidden;">
            @if(filled($topbarProfilePhotoUrl))
                <img
                    data-student-header-avatar
                    src="{{ $topbarProfilePhotoUrl }}"
                    alt=""
                    style="width:100%;height:100%;object-fit:cover;border-radius:50%;"
                    onerror="this.remove(); const fallback=this.parentElement.querySelector('[data-student-header-fallback]'); if (fallback) fallback.hidden=false;"
                >
                <span data-student-header-fallback hidden><x-polar-icon name="user"/></span>
            @else
                <span data-student-header-fallback><x-polar-icon name="user"/></span>
            @endif
        </a>
    </div>
</header>

<script>
(function () {
    if (window.__polarStudentHeaderPhotoListener) return;
    window.__polarStudentHeaderPhotoListener = true;

    window.addEventListener('student-profile-photo-updated', function (event) {
        const accountLink = document.querySelector('.topbar-user');
        if (!accountLink) return;

        const fallback = accountLink.querySelector('[data-student-header-fallback]');
        const currentImage = accountLink.querySelector('[data-student-header-avatar]');
        const photoUrl = event.detail && event.detail.photoUrl;

        if (currentImage) currentImage.remove();
        if (!photoUrl) {
            if (fallback) fallback.hidden = false;
            return;
        }

        const image = document.createElement('img');
        image.dataset.studentHeaderAvatar = '';
        image.alt = '';
        image.style.width = '100%';
        image.style.height = '100%';
        image.style.objectFit = 'cover';
        image.style.borderRadius = '50%';
        image.addEventListener('error', function () {
            image.remove();
            if (fallback) fallback.hidden = false;
        }, { once: true });

        accountLink.insertBefore(image, fallback || null);
        if (fallback) fallback.hidden = true;
        image.src = photoUrl;
    });
})();
</script>
