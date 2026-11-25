<div class="polar-sidebar-logout">
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button
            type="submit"
            class="polar-sidebar-logout__button"
            aria-label="Keluar dari akun POLAR"
            title="Keluar dari akun POLAR"
        >
            <x-polar-icon name="log-out" size="16" />
            <span>Keluar</span>
        </button>
    </form>
</div>
