<span class="unread-message-poll portal-navigation-badge" wire:poll.10s aria-live="polite" aria-atomic="true">
    @if($count > 0)
        <span
            class="nav-count nav-count--{{ $tone }}"
            title="{{ number_format($count) }} {{ $label }}"
            aria-label="{{ number_format($count) }} {{ $label }}"
        >{{ $count > 99 ? '99+' : $count }}</span>
    @endif
</span>
