@if(($notice ?? '') !== '')
    <div class="cp-notice" role="status"><span>{{ $notice }}</span><button type="button" wire:click="$set('notice','')" aria-label="Tutup">×</button></div>
@endif
