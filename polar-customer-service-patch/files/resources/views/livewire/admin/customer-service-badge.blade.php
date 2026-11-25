<span class="admin-customer-service-badge-poll" wire:poll.2s style="display:contents">
    @if($count > 0)
        <b class="admin-nav-count alert" title="Pesan Customer Service belum dibaca">{{ $count > 99 ? '99+' : $count }}</b>
    @endif
</span>
