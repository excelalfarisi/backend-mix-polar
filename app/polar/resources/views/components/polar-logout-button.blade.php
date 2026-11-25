<div class="polar-sidebar-logout">
    <style>
        .polar-sidebar-logout { width: 100%; margin-top: 10px; }
        .polar-sidebar-logout form { width: 100%; margin: 0; }
        .polar-sidebar-logout button {
            width: 100%; min-height: 39px; padding: 9px 12px;
            display: inline-flex; align-items: center; justify-content: center; gap: 9px;
            border: 1px solid #ead6d9; border-radius: 10px;
            background: #fff; color: #a33b49; cursor: pointer;
            font: 700 12px/1.2 Inter, "Segoe UI", Arial, sans-serif;
            transition: background .16s ease, border-color .16s ease, transform .16s ease;
        }
        .polar-sidebar-logout button:hover {
            background: #fff3f4; border-color: #dcaeb4; color: #842c3a;
            transform: translateY(-1px);
        }
        .polar-sidebar-logout button:focus-visible {
            outline: 3px solid rgba(163, 59, 73, .2); outline-offset: 2px;
        }
        .polar-sidebar-logout button svg { width: 16px; height: 16px; flex: 0 0 16px; }
    </style>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" aria-label="Keluar dari akun POLAR" title="Keluar dari akun POLAR">
            <x-polar-icon name="log-out" size="16" />
            <span>Keluar</span>
        </button>
    </form>
</div>
