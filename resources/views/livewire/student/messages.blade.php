<div class="messages-shell messages-db-shell polar-message-stage {{ $selected ? 'is-thread' : 'is-inbox' }}" wire:poll.2s="refreshMessages">
<style>
.polar-cs-contact{width:100%;display:flex;align-items:center;gap:12px;margin:10px 0 12px;padding:12px 13px;border:1px solid #cfe4f2;border-radius:14px;background:linear-gradient(110deg,#edf7ff 0%,#f7fbff 100%);color:#12334b;text-align:left;cursor:pointer;transition:border-color .16s,box-shadow .16s,transform .16s}
.polar-cs-contact:hover{border-color:#77b5d2;box-shadow:0 5px 16px rgba(20,83,115,.10);transform:translateY(-1px)}
.polar-cs-contact-icon{width:42px;height:42px;flex:0 0 42px;display:grid;place-items:center;border-radius:12px;background:#d9f3f1;color:#087f7a}
.polar-cs-contact-copy{min-width:0;flex:1;display:flex;flex-direction:column;gap:3px}
.polar-cs-contact-copy strong{font-size:13px;font-weight:800;letter-spacing:.01em}
.polar-cs-contact-copy small{color:#617487;font-size:11px;line-height:1.35}
.polar-cs-contact-meta{flex:0 0 auto;color:#147f8a;font-size:11px;font-weight:800}
.polar-cs-error-inline{margin:0 0 8px;padding:8px 10px;border-radius:8px;background:#fff1f2;color:#a52f40;font-size:11px;line-height:1.4}
.polar-cs-contact-meta b{min-width:22px;height:22px;display:grid;place-items:center;padding:0 6px;border-radius:99px;background:#e34e5d;color:#fff;font-size:11px}

/* Local, self-contained fix for the student inbox filter chips.
   Keeping these rules in this Livewire view prevents layout/CSS cache or
   stylesheet load order from clipping the chip labels. */
.messages-db-shell.polar-message-stage.is-inbox .polar-student-chat-filter-strip{
    position:relative!important;display:flex!important;flex:0 0 56px!important;flex-flow:row nowrap!important;
    align-items:center!important;justify-content:flex-start!important;align-self:stretch!important;
    width:100%!important;min-width:0!important;min-height:56px!important;height:56px!important;max-height:56px!important;
    margin:0!important;padding:8px 12px!important;box-sizing:border-box!important;gap:7px!important;
    overflow-x:auto!important;overflow-y:hidden!important;overscroll-behavior-x:contain;
    -webkit-overflow-scrolling:touch;scrollbar-width:thin;white-space:nowrap!important;
    border-bottom:1px solid #e6ebf4;line-height:normal!important;
}
.messages-db-shell.polar-message-stage.is-inbox .polar-student-chat-filter-chip{
    position:relative!important;display:inline-flex!important;flex:0 0 auto!important;align-items:center!important;justify-content:center!important;
    align-self:center!important;width:auto!important;min-width:max-content!important;min-height:36px!important;height:36px!important;max-height:36px!important;
    margin:0!important;padding:0 14px!important;box-sizing:border-box!important;border:0!important;border-radius:999px!important;
    background:#eff3ff!important;color:#50627c!important;font-family:inherit!important;font-size:12px!important;font-weight:750!important;
    line-height:1!important;text-align:center!important;text-indent:0!important;text-transform:none!important;white-space:nowrap!important;
    vertical-align:middle!important;transform:none!important;cursor:pointer!important;
}
.messages-db-shell.polar-message-stage.is-inbox .polar-student-chat-filter-chip > span{
    display:block!important;position:static!important;width:auto!important;height:auto!important;min-height:0!important;max-height:none!important;
    margin:0!important;padding:0!important;line-height:1!important;transform:none!important;vertical-align:middle!important;
}
.messages-db-shell.polar-message-stage.is-inbox .polar-student-chat-filter-chip.active{background:#102d48!important;color:#fff!important}
.messages-db-shell.polar-message-stage.is-inbox .polar-student-chat-filter-chip:focus-visible{outline:2px solid #0b9289!important;outline-offset:-2px!important}
.messages-db-shell.polar-message-stage.is-inbox .conversation-list{flex:1 1 0!important;min-height:0!important;overflow-x:hidden!important;overflow-y:auto!important}
@media(max-width:760px){
    .messages-db-shell.polar-message-stage.is-inbox .polar-student-chat-filter-strip{gap:6px!important;padding-right:10px!important;padding-left:10px!important}
    .messages-db-shell.polar-message-stage.is-inbox .polar-student-chat-filter-chip{min-height:34px!important;height:34px!important;max-height:34px!important;padding:0 11px!important;font-size:11px!important}
}
@media(max-width:640px){.polar-cs-contact{gap:9px;margin:8px 0 10px;padding:10px}.polar-cs-contact-icon{width:38px;height:38px;flex-basis:38px}.polar-cs-contact-copy strong{font-size:12px}.polar-cs-contact-copy small{font-size:10px}}
</style>

    <section class="conversation-panel">
        <div class="conversation-heading">
            <h1>Pesan &amp; Diskusi</h1>
            <span class="pill pill-teal">{{ $unreadTotal }} Baru</span>
            <button class="icon-button" type="button" title="Pesan baru" wire:click="openNewMessage">✎</button>
        </div>

        <button type="button" class="polar-cs-contact" wire:click="openCustomerService" wire:loading.attr="disabled" wire:target="openCustomerService">
            <span class="polar-cs-contact-icon"><x-polar-icon name="headset" size="21" /></span>
            <span class="polar-cs-contact-copy"><strong>CS POLAR</strong><small>Customer Service Resmi • Chat langsung dengan Admin</small></span>
            <span class="polar-cs-contact-meta">@if(($customerServiceUnread ?? 0) > 0)<b>{{ $customerServiceUnread }}</b>@else<span>Hubungi</span>@endif</span>
        </button>
        @error('draft')<p class="polar-cs-error-inline" role="alert">{{ $message }}</p>@enderror

        <label class="conversation-search">
            <x-polar-icon name="search" size="16" />
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari pesan atau mitra...">
        </label>

        <div class="conversation-filters polar-student-chat-filter-strip" role="group" aria-label="Filter percakapan">
            @foreach (['Semua', 'Perusahaan', 'Mitra Magang', 'Klien UMKM'] as $filter)
                <button type="button" class="polar-student-chat-filter-chip {{ $activeFilter === $filter ? 'active' : '' }}" wire:click="setFilter('{{ $filter }}')">
                    <span>{{ $filter }}</span>
                </button>
            @endforeach
        </div>

        <div class="conversation-list">
            @forelse ($conversations as $conversation)
                <div
                    class="conversation-item {{ (int) $selectedConversation === (int) $conversation->id_conversation ? 'selected' : '' }}"
                    wire:key="conversation-{{ $conversation->id_conversation }}"
                >
                    @if(!empty($conversation->profile_url))
                        <a class="conversation-avatar" href="{{ $conversation->profile_url }}" aria-label="Lihat profil {{ $conversation->display_name }}">@if(!empty($conversation->profile_photo_url))<img src="{{ $conversation->profile_photo_url }}" alt="" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden>{{ $conversation->initial }}</span>@else{{ $conversation->initial }}@endif</a>
                    @else
                        <span class="conversation-avatar">{{ $conversation->initial }}</span>
                    @endif
                    <button type="button" class="conversation-open" wire:click="selectConversation({{ $conversation->id_conversation }})">
                        <span class="conversation-copy">
                            <strong>{{ $conversation->display_name }}</strong>
                            <small class="conversation-tag">{{ $conversation->tag }}{{ $conversation->organization_name ? ' • '.$conversation->organization_name : '' }}</small>
                            <span>{{ \Illuminate\Support\Str::limit($conversation->preview, 68) }}</span>
                        </span>
                        <span class="conversation-side">
                            <small>{{ $conversation->time_label }}</small>
                            @if ($conversation->unread_count > 0)
                                <b>{{ $conversation->unread_count }}</b>
                            @endif
                        </span>
                    </button>
                </div>
            @empty
                <div class="messages-empty-list">
                    <strong>Belum ada percakapan</strong>
                    <span>Mulai percakapan dengan perusahaan atau klien POLAR.</span>
                    <button type="button" class="button button-soft button-small" wire:click="openNewMessage">Pesan Baru</button>
                </div>
            @endforelse
        </div>
    </section>

    <section class="chat-panel">
        @if (! $hasCurrentUser)
            <div class="messages-empty-state">
                <span class="empty-chat-icon"><x-polar-icon name="message" size="28" /></span>
                <h2>Akun mahasiswa belum tersedia</h2>
                <p>Login mahasiswa akan menghubungkan percakapan dengan akunmu. Selama pengembangan lokal, pastikan akun demo mahasiswa tersedia.</p>
            </div>
        @elseif ($selected)
            <header class="chat-header">
                <button type="button" class="messages-back-button" wire:click="backToInbox" aria-label="Kembali ke daftar pesan">←</button>
                @if(!empty($selected->profile_url))
                    <a class="chat-avatar" href="{{ $selected->profile_url }}" aria-label="Lihat profil {{ $selected->display_name }}">@if(!empty($selected->profile_photo_url))<img src="{{ $selected->profile_photo_url }}" alt="" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden>{{ $selected->initial }}</span>@else{{ $selected->initial }}@endif</a>
                @else
                    <span class="chat-avatar">{{ $selected->initial }}</span>
                @endif
                <div class="chat-header-copy">
                    <strong>@if(!empty($selected->profile_url))<a class="profile-name-link" href="{{ $selected->profile_url }}">{{ $selected->display_name }}</a>@else{{ $selected->display_name }}@endif</strong>
                    <span class="chat-subtitle">
                        <b>{{ $selected->tag }}</b>
                        @if ($selected->organization_name)
                            <i>•</i> {{ $selected->organization_name }}
                        @endif
                        @if ($selected->context_label)
                            <i>•</i> {{ $selected->context_label }}
                        @endif
                    </span>
                </div>
                <div class="chat-tools">
                    <button type="button" title="Informasi percakapan" wire:click="$dispatch('polar-message-info')"><x-polar-icon name="clipboard" size="17" /></button>
                    <button type="button" title="Lampiran percakapan" wire:click="$dispatch('polar-message-files')"><x-polar-icon name="folder" size="17" /></button>
                    <button type="button" title="Menu percakapan" wire:click="$dispatch('polar-message-menu')">⋮</button>
                </div>
            </header>

            <div class="chat-security-banner">
                <span><x-polar-icon name="shield" size="15" /> Ruang komunikasi resmi POLAR. Pesan tersimpan di database.</span>
                <small>Mahasiswa: {{ Auth::user()->full_name ?? 'Akun Demo Mahasiswa' }}</small>
            </div>

            <div class="chat-messages" id="chat-messages">
                <div class="chat-date">Riwayat percakapan</div>
                @forelse ($currentMessages as $message)
                    <div class="chat-message-row {{ $message->is_mine ? 'mine' : '' }}" wire:key="message-{{ $message->id_message }}">
                        @unless ($message->is_mine)
                            @if(!empty($message->profile_url))
                                <a class="message-mini-avatar" href="{{ $message->profile_url }}" aria-label="Lihat profil {{ $message->sender_full_name }}">
                                    @if (!empty($message->profile_photo_url))<img src="{{ $message->profile_photo_url }}" alt="" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden>{{ $message->initial }}</span>@else{{ $message->initial }}@endif
                                </a>
                            @else
                                <span class="message-mini-avatar">{{ $message->initial }}</span>
                            @endif
                        @endunless
                        <div class="message-content">
                            <small>
                                @if($message->is_mine)
                                    Kamu
                                @elseif(!empty($message->profile_url))
                                    <a class="profile-name-link" href="{{ $message->profile_url }}">{{ $message->sender_full_name }}</a>
                                @else
                                    {{ $message->sender_full_name }}
                                @endif
                                • {{ \Carbon\Carbon::parse($message->sent_at)->format('H:i') }} WIB
                            </small>
                            @if (trim((string) $message->message) !== '')
                                <div class="message-bubble">{{ $message->message }}</div>
                            @endif
                            @if ($message->attachment_url)
                                <a class="message-attachment" href="{{ $message->attachment_url }}" target="_blank" rel="noopener">
                                    <x-polar-icon name="paperclip" size="15" /> Lihat lampiran
                                </a>
                            @endif
                            @if ($message->is_mine)
                                <span class="read-state">{{ $message->read_at ? '✓✓ Dibaca' : '✓ Terkirim' }}</span>
                            @endif
                        </div>
                        @if ($message->is_mine)
                            <span class="message-own-avatar">
                                @if (!empty($currentUserPhotoUrl))
                                    <img src="{{ $currentUserPhotoUrl }}" alt="" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                                    <span hidden>{{ collect(preg_split('/\s+/', trim($currentUserName ?? 'Mahasiswa')))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') }}</span>
                                @else
                                    {{ collect(preg_split('/\s+/', trim($currentUserName ?? 'Mahasiswa')))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') }}
                                @endif
                            </span>
                        @endif
                    </div>
                @empty
                    <div class="messages-empty-thread">Belum ada pesan di percakapan ini. Kirim pesan pertama untuk memulai diskusi.</div>
                @endforelse
            </div>

            <form class="chat-composer messages-db-composer" wire:submit.prevent="sendMessage">
                <div class="composer-tools">
                    <label class="message-attach-button" title="Lampirkan file">
                        <x-polar-icon name="paperclip" size="19" />
                        <input type="file" wire:model="attachment" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.zip" hidden>
                    </label>
                    <button type="button" title="Tambahkan emoji" wire:click="appendEmoji('🙂')">☺</button>
                </div>
                <div class="composer-input-wrap">
                    <input type="text" wire:model="draft" placeholder="Tulis pesan ke {{ $selected->display_name }}..." maxlength="5000">
                    @if ($attachment)
                        <small class="attachment-pending"><x-polar-icon name="paperclip" size="12" /> {{ $attachment->getClientOriginalName() }}</small>
                    @endif
                    @error('attachment') <small class="field-error">{{ $message }}</small> @enderror
                    @error('draft') <small class="field-error">{{ $message }}</small> @enderror
                    <div wire:loading wire:target="attachment" class="upload-progress">Mengunggah lampiran...</div>
                </div>
                <button class="button button-primary" type="submit" wire:loading.attr="disabled" wire:target="sendMessage,attachment">
                    <span wire:loading.remove wire:target="sendMessage">Kirim</span>
                    <span wire:loading wire:target="sendMessage">Mengirim...</span>
                    <x-polar-icon name="send" size="15" />
                </button>
            </form>
            <div class="chat-security messages-db-footer">
                <span><x-polar-icon name="shield" size="13" /> Pesan tersimpan di POLAR</span>
                <small>Format lampiran maksimal 10 MB</small>
            </div>
        @else
            <div class="messages-empty-state">
                <span class="empty-chat-icon"><x-polar-icon name="message" size="28" /></span>
                <h2>Pilih percakapan</h2>
                <p>Pilih salah satu kontak di sebelah kiri untuk melihat pesan.</p>
            </div>
        @endif
    </section>

    @if ($showNewMessage)
        <div class="new-message-backdrop" wire:click.self="closeNewMessage">
            <section class="new-message-modal">
                <div class="between">
                    <h2>Mulai Pesan Baru</h2>
                    <button type="button" class="icon-button" wire:click="closeNewMessage">✕</button>
                </div>
                <p>Cari mahasiswa, perusahaan, atau klien POLAR yang ingin kamu hubungi.</p>
                <label class="new-contact-search-label" for="studentContactSearch">Cari kontak</label>
                <div class="new-contact-search"><x-polar-icon name="search" size="16"/><input id="studentContactSearch" type="search" wire:model.live.debounce.300ms="contactSearch" placeholder="Nama, email, NIM, atau organisasi..." autocomplete="off"></div>
                <div class="new-contact-results" aria-label="Hasil pencarian kontak">
                    @forelse ($availableContacts as $contact)
                        <div class="new-contact-result" wire:key="student-new-contact-{{ $contact->id_user }}">
                            @if(!empty($contact->profile_url))<a class="new-contact-result-avatar" href="{{ $contact->profile_url }}" aria-label="Lihat profil {{ $contact->label }}">
                                @if (!empty($contact->profile_photo_url))
                                    <img src="{{ $contact->profile_photo_url }}" alt="" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                                    <span hidden>{{ collect(preg_split('/\s+/', trim($contact->label)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') }}</span>
                                @else
                                    {{ collect(preg_split('/\s+/', trim($contact->label)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') }}
                                @endif
                            </a>@else<span class="new-contact-result-avatar">{{ mb_strtoupper(mb_substr($contact->label, 0, 2)) }}</span>@endif
                            <button type="button" class="new-contact-result-open" wire:click="startConversation({{ (int) $contact->id_user }})">
                                <span class="new-contact-result-copy"><strong>{{ $contact->label }}</strong><small>{{ $contact->role_label }} • {{ $contact->organization }}</small><em>{{ $contact->email }}</em></span>
                                <span class="new-contact-result-arrow">›</span>
                            </button>
                        </div>
                    @empty
                        <div class="new-contact-empty">{{ $contactSearch !== '' ? 'Kontak tidak ditemukan. Coba kata kunci lain.' : 'Belum ada kontak yang tersedia.' }}</div>
                    @endforelse
                </div>
                @error('newContactUserId') <small class="field-error">{{ $message }}</small> @enderror
                <div class="new-message-actions">
                    <button type="button" class="button button-soft" wire:click="closeNewMessage">Tutup</button>
                </div>
            </section>
        </div>
    @endif
</div>
