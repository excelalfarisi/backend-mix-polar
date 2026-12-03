<div class="client-messages-page polar-client-chat-stage {{ $selected ? 'is-thread' : 'is-inbox' }}" wire:poll.2s="refreshChat">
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
@media(max-width:640px){.polar-cs-contact{gap:9px;margin:8px 0 10px;padding:10px}.polar-cs-contact-icon{width:38px;height:38px;flex-basis:38px}.polar-cs-contact-copy strong{font-size:12px}.polar-cs-contact-copy small{font-size:10px}}
</style>

    @if(!$client)
        <div class="client-empty">Akun klien belum terhubung.</div>
    @elseif(!$chatReady)
        <div class="client-empty">Tabel percakapan belum tersedia. Import database/polar_messages_support.sql terlebih dahulu.</div>
    @else
        <div class="client-chat-layout {{ $selected ? 'has-selection' : '' }}">
            <aside class="client-chat-list">
                <div class="client-chat-list-head">
                    <div class="client-chat-title-wrap">
                        <h1>Pesan &amp; Diskusi</h1>
                        @if($unreadTotal > 0)<span class="client-chat-new-count">{{ $unreadTotal }} Baru</span>@endif
                    </div>
                    <button type="button" class="client-chat-new-button" wire:click="openNewMessage" title="Mulai percakapan baru" aria-label="Mulai percakapan baru">
                        <x-polar-icon name="edit" size="21"/>
                    </button>
                </div>

        <button type="button" class="polar-cs-contact" wire:click="openCustomerService" wire:loading.attr="disabled" wire:target="openCustomerService">
            <span class="polar-cs-contact-icon"><x-polar-icon name="headset" size="21" /></span>
            <span class="polar-cs-contact-copy"><strong>CS POLAR</strong><small>Customer Service Resmi • Chat langsung dengan Admin</small></span>
            <span class="polar-cs-contact-meta">@if(($customerServiceUnread ?? 0) > 0)<b>{{ $customerServiceUnread }}</b>@else<span>Hubungi</span>@endif</span>
        </button>
        @error('draft')<p class="polar-cs-error-inline" role="alert">{{ $message }}</p>@enderror

                <div class="client-chat-search">
                    <x-polar-icon name="search" size="18"/>
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari pesan, mitra, atau dosen..." aria-label="Cari percakapan">
                    @if($search !== '')
                        <button type="button" wire:click="$set('search','')" aria-label="Hapus pencarian">×</button>
                    @endif
                </div>

                <nav class="client-chat-category-tabs" aria-label="Filter percakapan">
                    <button type="button" class="{{ $filter === 'all' ? 'active' : '' }}" wire:click="setFilter('all')">Semua <b>{{ $filterCounts['all'] }}</b></button>
                    <button type="button" class="{{ $filter === 'companies' ? 'active' : '' }}" wire:click="setFilter('companies')">Perusahaan <b>{{ $filterCounts['companies'] }}</b></button>
                    <button type="button" class="{{ $filter === 'internships' ? 'active' : '' }}" wire:click="setFilter('internships')">Mitra Magang <b>{{ $filterCounts['internships'] }}</b></button>
                    <button type="button" class="{{ $filter === 'clients' ? 'active' : '' }}" wire:click="setFilter('clients')">Klien UMKM <b>{{ $filterCounts['clients'] }}</b></button>
                    <button type="button" class="{{ $filter === 'lecturers' ? 'active' : '' }}" wire:click="setFilter('lecturers')">Dosen <b>{{ $filterCounts['lecturers'] }}</b></button>
                </nav>

                <div class="client-chat-contact-list">
                    @forelse($conversations as $conversation)
                        <div class="client-chat-contact {{ (int)$selectedConversation === (int)$conversation->id_conversation ? 'active' : '' }}"
                            wire:key="client-chat-contact-{{ $conversation->id_conversation }}">
                            @if(!empty($conversation->profile_url))
                                <a class="client-chat-avatar" href="{{ $conversation->profile_url }}" aria-label="Lihat profil {{ $conversation->display_name }}">@if(!empty($conversation->profile_photo_url))<img src="{{ $conversation->profile_photo_url }}" alt="" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden>{{ $conversation->initial ?: 'PL' }}</span>@else{{ $conversation->initial ?: 'PL' }}@endif</a>
                            @else
                                <span class="client-chat-avatar">{{ $conversation->initial ?: 'PL' }}</span>
                            @endif
                            <button type="button" class="client-chat-contact-open" wire:click="selectConversation({{ $conversation->id_conversation }})">
                                <span class="client-chat-contact-copy">
                                <span class="client-chat-contact-name-row">
                                    <strong>{{ $conversation->display_name }}</strong>
                                    <time>{{ $conversation->last_message_at ? \Carbon\Carbon::parse($conversation->last_message_at)->format('H:i') : '' }}</time>
                                </span>
                                <small><b>{{ $conversation->tag }}</b><i>•</i>{{ $conversation->organization_name }}</small>
                                <em>{{ \Illuminate\Support\Str::limit($conversation->last_message ?: ($conversation->context_label ?: 'Mulai percakapan'), 62) }}</em>
                            </span>
                                @if((int)$conversation->unread_count > 0)
                                    <span class="client-chat-unread">{{ $conversation->unread_count }}</span>
                                @endif
                            </button>
                        </div>
                    @empty
                        <div class="client-chat-list-empty">
                            <x-polar-icon name="message-square" size="25"/>
                            <strong>Belum ada percakapan</strong>
                            <span>{{ $search !== '' ? 'Coba kata kunci lain.' : 'Mulai chat dengan mahasiswa untuk membuka ruang diskusi.' }}</span>
                            @if($search === '')<button type="button" wire:click="openNewMessage">Mulai Chat Baru</button>@endif
                        </div>
                    @endforelse
                </div>
            </aside>

            <section class="client-chat-thread">
                @if($selected)
                    <header class="client-chat-thread-head">
                        <button type="button" class="client-chat-back" wire:click="backToInbox" aria-label="Kembali ke daftar pesan">
                            <x-polar-icon name="arrow-left" size="18"/>
                        </button>
                        @if(!empty($selected->profile_url))
                            <a class="client-chat-avatar client-chat-avatar-large" href="{{ $selected->profile_url }}" aria-label="Lihat profil {{ $selected->display_name }}">@if(!empty($selected->profile_photo_url))<img src="{{ $selected->profile_photo_url }}" alt="" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden>{{ $selected->initial ?: 'PL' }}</span>@else{{ $selected->initial ?: 'PL' }}@endif</a>
                        @else
                            <span class="client-chat-avatar client-chat-avatar-large">{{ $selected->initial ?: 'PL' }}</span>
                        @endif
                        <span class="client-chat-partner-heading">
                            <strong>@if(!empty($selected->profile_url))<a class="profile-name-link" href="{{ $selected->profile_url }}">{{ $selected->display_name }}</a>@else{{ $selected->display_name }}@endif</strong>
                            <span><b>{{ $selected->tag }}</b><i>•</i>{{ $selected->organization_name }}{{ $selected->context_label ? ' • '.$selected->context_label : '' }}</span>
                        </span>
                        <div class="client-chat-thread-tools">
                            <button type="button" class="{{ $showAttachmentsOnly ? 'selected' : '' }}" wire:click="toggleAttachments" title="Lihat lampiran" aria-label="Lihat lampiran"><x-polar-icon name="folder" size="20"/></button>
                            <button type="button" wire:click="openNewMessage" title="Mulai chat baru" aria-label="Mulai chat baru"><x-polar-icon name="edit" size="20"/></button>
                        </div>
                    </header>
                    <div class="client-chat-security-bar">
                        <span><x-polar-icon name="shield" size="16"/> Ruang komunikasi resmi POLAR. Pesan tersimpan di database.</span>
                        <small>{{ $selected->partner_role === 'STUDENT' ? 'Mahasiswa POLAR' : $selected->tag }}</small>
                    </div>

                    <div class="client-chat-history-label"><span>{{ $showAttachmentsOnly ? 'Lampiran percakapan' : 'Riwayat percakapan' }}</span></div>

                    <div class="client-chat-messages" id="client-chat-messages">
                        @forelse($thread as $message)
                            @php($mine = (int)$message->id_user === (int)$client['user_id'])
                            <article class="client-chat-message-row {{ $mine ? 'outgoing' : 'incoming' }}" wire:key="client-chat-message-{{ $message->id_message }}">
                                @unless($mine)
                                    @if(!empty($message->profile_url))
                                        <a class="client-chat-message-avatar" href="{{ $message->profile_url }}" aria-label="Lihat profil {{ $message->full_name }}">@if(!empty($message->profile_photo_url))<img src="{{ $message->profile_photo_url }}" alt="" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false"><span hidden>{{ $message->initial ?: 'PL' }}</span>@else{{ $message->initial ?: 'PL' }}@endif</a>
                                    @else
                                        <span class="client-chat-message-avatar">{{ $message->initial ?: 'PL' }}</span>
                                    @endif
                                @endunless
                                <div class="client-chat-message-content">
                                    <div class="client-chat-message-meta"><strong>@if($mine)Kamu @elseif(!empty($message->profile_url))<a class="profile-name-link" href="{{ $message->profile_url }}">{{ $message->full_name }}</a>@else{{ $message->full_name }}@endif</strong><time>{{ \Carbon\Carbon::parse($message->sent_at)->format('H:i') }} WIB</time></div>
                                    <div class="client-message-bubble {{ $mine ? 'mine' : 'theirs' }}">
                                        @if($message->message && $message->message !== 'Lampiran')<p>{{ $message->message }}</p>@endif
                                        @if($message->attachment_url)
                                            <a class="client-chat-attachment" href="{{ $message->attachment_url }}" target="_blank" rel="noopener"><x-polar-icon name="paperclip" size="15"/> Lihat lampiran</a>
                                        @endif
                                    </div>
                                    @if($mine)<small class="client-chat-read-status">{{ $message->read_at ? '✓✓ Dibaca' : '✓ Terkirim' }}</small>@endif
                                </div>
                                @if($mine)
                                    <span class="client-chat-message-avatar mine-avatar">
                                        @if (!empty($client['photo_url']))
                                            <img src="{{ $client['photo_url'] }}" alt="" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                                            <span hidden>{{ collect(preg_split('/\s+/', trim($client['pic_name'])))->filter()->take(2)->map(fn($word) => mb_strtoupper(mb_substr($word,0,1)))->implode('') }}</span>
                                        @else
                                            {{ collect(preg_split('/\s+/', trim($client['pic_name'])))->filter()->take(2)->map(fn($word) => mb_strtoupper(mb_substr($word,0,1)))->implode('') }}
                                        @endif
                                    </span>
                                @endif
                            </article>
                        @empty
                            <div class="client-chat-history-empty">{{ $showAttachmentsOnly ? 'Belum ada lampiran dalam percakapan ini.' : 'Belum ada pesan. Sampaikan pesan pertama untuk memulai diskusi.' }}</div>
                        @endforelse
                    </div>

                    @if(!$showAttachmentsOnly)
                        <form class="client-chat-compose" wire:submit="sendMessage">
                            @if($attachment)
                                <div class="client-chat-attachment-preview"><x-polar-icon name="paperclip" size="15"/><span>{{ $attachment->getClientOriginalName() }}</span><button type="button" wire:click="removeAttachment" aria-label="Hapus lampiran">×</button></div>
                            @endif
                            <div class="client-chat-compose-row">
                                <label class="client-chat-attach-button" title="Lampirkan file">
                                    <x-polar-icon name="paperclip" size="22"/>
                                    <input type="file" wire:model="attachment" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.zip">
                                </label>
                                <div class="client-chat-input-wrap">
                                    <textarea wire:model="draft" rows="1" wire:keydown.enter.prevent="sendMessage" placeholder="Tulis pesan ke {{ $selected->display_name }}..." aria-label="Tulis pesan"></textarea>
                                    <button type="button" class="client-chat-emoji-button" wire:click="$toggle('showEmojiPicker')" title="Pilih emoji">☺</button>
                                </div>
                                <button type="submit" class="client-chat-send-button" wire:loading.attr="disabled" wire:target="sendMessage,attachment">
                                    <span wire:loading.remove wire:target="sendMessage"><x-polar-icon name="send" size="18"/> Kirim</span>
                                    <span wire:loading wire:target="sendMessage">Mengirim...</span>
                                </button>
                            </div>
                            @if($showEmojiPicker)
                                <div class="client-chat-emoji-tray">
                                    @foreach(['😊','👍','🙏','🎉','🙂'] as $emoji)<button type="button" wire:click="appendEmoji('{{ $emoji }}')">{{ $emoji }}</button>@endforeach
                                </div>
                            @endif
                            @error('draft')<small class="client-error">{{ $message }}</small>@enderror
                            @error('attachment')<small class="client-error">{{ $message }}</small>@enderror
                            <div wire:loading wire:target="attachment" class="client-chat-uploading">Mengunggah lampiran...</div>
                        </form>
                    @endif
                @else
                    <div class="client-chat-thread-empty">
                        <x-polar-icon name="message-square" size="42"/>
                        <h2>Pilih percakapan</h2>
                        <p>Pilih kontak di sebelah kiri atau mulai percakapan baru dengan mahasiswa POLAR.</p>
                        <button type="button" class="client-btn client-btn-dark" wire:click="openNewMessage">Mulai Chat Baru</button>
                    </div>
                @endif
            </section>
        </div>
    @endif

    @if($showNewMessage)
        <div class="client-modal-backdrop">
            <section class="client-modal" role="dialog" aria-modal="true" aria-labelledby="client-new-chat-title">
                <div class="client-modal-head"><div><h2 id="client-new-chat-title">Mulai Chat Baru</h2><p class="client-muted">Cari mahasiswa, perusahaan, atau klien POLAR yang ingin dihubungi.</p></div><button type="button" wire:click="closeNewMessage" class="client-close">×</button></div>
                <label class="new-contact-search-label">Cari kontak
                    <span class="new-contact-search"><x-polar-icon name="search" size="17"/><input type="search" wire:model.live.debounce.300ms="contactSearch" placeholder="Nama, email, NIM, atau nama organisasi..." autocomplete="off"></span>
                </label>
                <div class="new-contact-results" aria-label="Hasil pencarian kontak">
                    @forelse($contacts as $contact)
                        <div class="new-contact-result" wire:key="client-new-contact-{{ $contact->id_user }}">
                            @if(!empty($contact->profile_url))<a class="new-contact-result-avatar" href="{{ $contact->profile_url }}" aria-label="Lihat profil {{ $contact->label }}">
                                @if (!empty($contact->profile_photo_url))
                                    <img src="{{ $contact->profile_photo_url }}" alt="" loading="lazy" onerror="this.hidden=true;this.nextElementSibling.hidden=false">
                                    <span hidden>{{ collect(preg_split('/\s+/', trim($contact->label)))->filter()->take(2)->map(fn($word) => mb_strtoupper(mb_substr($word,0,1)))->implode('') }}</span>
                                @else
                                    {{ collect(preg_split('/\s+/', trim($contact->label)))->filter()->take(2)->map(fn($word) => mb_strtoupper(mb_substr($word,0,1)))->implode('') }}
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
                @error('newContactUserId')<small class="client-error">{{ $message }}</small>@enderror
                <div class="client-modal-actions"><button type="button" class="client-btn client-btn-soft" wire:click="closeNewMessage">Tutup</button></div>
            </section>
        </div>
    @endif
</div>
