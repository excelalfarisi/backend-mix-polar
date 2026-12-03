<div class="cp-page cp-notifications-page" wire:poll.45s>
    @include('livewire.company.partials.notice')

    <nav class="cp-notification-tabs" role="tablist" aria-label="Kategori notifikasi perusahaan">
        <button type="button" role="tab" aria-selected="{{ $notificationFilter === 'all' ? 'true' : 'false' }}" class="{{ $notificationFilter === 'all' ? 'selected' : '' }}" wire:click="setNotificationFilter('all')">
            Semua <b>{{ $counts['all'] ?? 0 }}</b>
        </button>
        <button type="button" role="tab" aria-selected="{{ $notificationFilter === 'applicants' ? 'true' : 'false' }}" class="{{ $notificationFilter === 'applicants' ? 'selected' : '' }}" wire:click="setNotificationFilter('applicants')">
            Pelamar Baru <b>{{ $counts['applicants'] ?? 0 }}</b>
        </button>
        <button type="button" role="tab" aria-selected="{{ $notificationFilter === 'baak' ? 'true' : 'false' }}" class="{{ $notificationFilter === 'baak' ? 'selected' : '' }}" wire:click="setNotificationFilter('baak')">
            Kurasi BAAK <b>{{ $counts['baak'] ?? 0 }}</b>
        </button>
        <button type="button" role="tab" aria-selected="{{ $notificationFilter === 'chat' ? 'true' : 'false' }}" class="{{ $notificationFilter === 'chat' ? 'selected' : '' }}" wire:click="setNotificationFilter('chat')">
            Jadwal &amp; Chat <b>{{ $counts['chat'] ?? 0 }}</b>
        </button>
        <button type="button" role="tab" aria-selected="{{ $notificationFilter === 'system' ? 'true' : 'false' }}" class="{{ $notificationFilter === 'system' ? 'selected' : '' }}" wire:click="setNotificationFilter('system')">
            Sistem &amp; SPK <b>{{ $counts['system'] ?? 0 }}</b>
        </button>
    </nav>

    @if(!$available)
        <section class="cp-notification-empty">
            <span class="cp-notification-empty-icon"><x-polar-icon name="bell" size="24"/></span>
            <strong>Notifikasi belum tersedia</strong>
            <p>Tabel <code>notifications</code> belum ditemukan pada database. Periksa koneksi database POLAR yang digunakan Laravel.</p>
        </section>
    @elseif(count($groups))
        <div class="cp-notification-groups">
            @foreach($groups as $group)
                <section class="cp-notification-group" wire:key="company-notification-group-{{ sha1($group['label']) }}">
                    <header class="cp-notification-group-heading">
                        <h2>{{ $group['label'] }}</h2>
                        <span class="cp-notification-heading-line"></span>
                        <small>{{ $group['count'] }} aktivitas{{ $group['count'] === 1 ? '' : '' }}</small>
                    </header>

                    <div class="cp-notification-list">
                        @foreach($group['items'] as $event)
                            <article class="cp-notification-card {{ $event['is_read'] ? 'is-read' : 'is-unread' }} cp-notification-tone-{{ $event['category'] }}" wire:key="company-notification-{{ sha1($event['key']) }}">
                                <div class="cp-notification-avatar {{ $event['category'] }}">
                                    @if($event['category'] === 'chat' || $event['category'] === 'applicants')
                                        <span>{{ $event['avatar'] }}</span>
                                    @else
                                        <x-polar-icon :name="$event['icon']" size="19"/>
                                    @endif
                                </div>

                                <div class="cp-notification-content">
                                    <div class="cp-notification-topline">
                                        <div class="cp-notification-tags">
                                            @foreach($event['tags'] as $tagIndex => $tag)
                                                <span class="cp-notification-tag {{ $tagIndex === 0 ? 'primary-tag' : '' }}">{{ $tag }}</span>
                                            @endforeach
                                            @if(!$event['is_read'])<span class="cp-notification-new-dot" aria-label="Belum dibaca"></span>@endif
                                        </div>
                                        <time datetime="{{ $event['created_at']->toIso8601String() }}" title="{{ $event['date_label'] }}">{{ $event['time_label'] }}</time>
                                    </div>

                                    <h3>{{ $event['title'] }}</h3>
                                    <p>{{ $event['message'] }}</p>

                                    @if(count($event['meta']))
                                        <div class="cp-notification-meta">
                                            @foreach($event['meta'] as $meta)
                                                <span>{{ $meta }}</span>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div class="cp-notification-actions">
                                        <a href="{{ !empty($event['action_url'] ?? null) ? $event['action_url'] : route('company.module', ['section' => $event['action_section']]) }}" wire:navigate class="cp-notification-action {{ $event['category'] === 'chat' || $event['category'] === 'system' ? 'dark' : 'soft' }}">
                                            {{ $event['action_label'] }} <span aria-hidden="true">›</span>
                                        </a>
                                        @if(!$event['is_read'])
                                            <button type="button" class="cp-notification-mark-read" wire:click="markCompanyNotificationRead('{{ $event['key'] }}')" wire:loading.attr="disabled">
                                                Tandai dibaca
                                            </button>
                                        @else
                                            <span class="cp-notification-read-label"><x-polar-icon name="check" size="13"/> Sudah dibaca</span>
                                        @endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @else
        <section class="cp-notification-empty">
            <span class="cp-notification-empty-icon"><x-polar-icon name="bell" size="24"/></span>
            <strong>Belum ada notifikasi pada kategori ini</strong>
            <p>Aktivitas baru dari lamaran, percakapan, kurasi, dan pembaruan perusahaan akan muncul di sini setelah tercatat di database.</p>
            @if($search !== '')<button type="button" wire:click="$set('search', '')">Hapus pencarian</button>@endif
        </section>
    @endif
</div>
