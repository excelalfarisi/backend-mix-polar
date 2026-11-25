<span class="unread-message-poll" wire:poll.10s aria-live="polite" aria-atomic="true">
    @if($unreadCount > 0)
        <span class="nav-count" title="{{ number_format($unreadCount) }} pesan belum dibaca" aria-label="{{ number_format($unreadCount) }} pesan belum dibaca">
            {{ $unreadCount > 99 ? '99+' : $unreadCount }}
        </span>
    @endif
</span>
