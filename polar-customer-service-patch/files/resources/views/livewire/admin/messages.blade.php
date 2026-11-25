<div class="admin-messenger-stage {{ $selected ? 'is-thread' : 'is-inbox' }}" wire:poll.3s="refreshChat">
    @if (! $tablesAvailable)
        <section class="admin-messenger-unavailable">
            <span>✉</span>
            <h2>Fitur pesan belum tersedia</h2>
            <p>Pastikan tabel <code>conversations</code>, <code>conversation_participants</code>, dan <code>messages</code> sudah tersedia.</p>
        </section>
    @elseif (! $selected)
        <section class="admin-messenger-inbox">
            <header class="admin-messenger-inbox-heading">
                <div>
                    <span class="admin-messenger-eyebrow">PUSAT KOMUNIKASI POLAR</span>
                    <h1>Chat &amp; Pesan</h1>
                    <p>Kelola komunikasi dengan mahasiswa, klien, dan mitra perusahaan.</p>
                </div>
                <button type="button" class="admin-messenger-compose" wire:click="openNewMessage"><span>＋</span> Pesan Baru</button>
            </header>

            <div class="admin-messenger-search-row">
                <label class="admin-messenger-search">
                    <x-polar-icon name="search" size="18" />
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama, pesan, atau konteks percakapan..." aria-label="Cari percakapan">
                    @if ($search !== '') <button type="button" wire:click="$set('search','')" aria-label="Hapus pencarian">×</button> @endif
                </label>
                <span class="admin-messenger-unread">{{ $unreadTotal }} pesan belum dibaca</span>
            </div>

            <div class="admin-messenger-list">
                @forelse ($conversations as $conversation)
                    <button type="button" class="admin-messenger-contact" wire:key="admin-chat-{{ $conversation->id_conversation }}" wire:click="selectConversation({{ $conversation->id_conversation }})">
                        <span class="admin-messenger-avatar">{{ $conversation->initial }}</span>
                        <span class="admin-messenger-contact-copy">
                            <span class="admin-messenger-contact-top"><strong>{{ $conversation->display_name }}</strong><time>{{ $conversation->time_label }}</time></span>
                            <small>{{ $conversation->participant_names ?: 'Pengguna POLAR' }}</small>
                            <em>{{ \Illuminate\Support\Str::limit($conversation->preview, 100) }}</em>
                        </span>
                        @if ($conversation->unread_count > 0)<b class="admin-messenger-unread-badge">{{ $conversation->unread_count }}</b>@endif
                        <span class="admin-messenger-chevron">›</span>
                    </button>
                @empty
                    <div class="admin-messenger-empty">
                        <span><x-polar-icon name="message-square" size="27" /></span>
                        <strong>Belum ada percakapan</strong>
                        <p>Gunakan tombol Pesan Baru untuk menghubungi pengguna POLAR atau tunggu percakapan yang sudah ada.</p>
                        <button type="button" wire:click="openNewMessage">Mulai percakapan</button>
                    </div>
                @endforelse
            </div>
        </section>
    @else
        <section class="admin-messenger-thread">
            <header class="admin-messenger-thread-header">
                <button type="button" class="admin-messenger-back" wire:click="backToInbox" aria-label="Kembali ke daftar pesan">←</button>
                <span class="admin-messenger-avatar admin-messenger-avatar-large">{{ $selected->initial }}</span>
                <span class="admin-messenger-thread-title">
                    <strong>{{ $selected->participant_names ?: $selected->display_name }}</strong>
                    <small>{{ $selected->context_label ?: 'Percakapan pengguna POLAR' }}</small>
                </span>
                <span class="admin-messenger-secure"><x-polar-icon name="shield" size="15" /> Komunikasi internal</span>
            </header>

            <div class="admin-messenger-thread-notice"><x-polar-icon name="shield" size="15" /> Pesan tersimpan pada database POLAR dan dapat ditinjau sesuai kewenangan Admin.</div>

            <div class="admin-messenger-history" id="admin-messenger-history">
                @forelse ($messages as $message)
                    <article class="admin-messenger-message {{ $message->is_mine ? 'mine' : 'theirs' }}" wire:key="admin-message-{{ $message->id_message }}">
                        @unless ($message->is_mine)<span class="admin-messenger-message-avatar">{{ $message->initial }}</span>@endunless
                        <div class="admin-messenger-message-body">
                            <small>{{ $message->is_mine ? 'Anda · Admin POLAR' : $message->sender_full_name }} · {{ \Carbon\Carbon::parse($message->sent_at)->format('H:i') }} WIB</small>
                            @if (trim((string) $message->message) !== '' && $message->message !== 'Lampiran')
                                <div class="admin-messenger-bubble">{{ $message->message }}</div>
                            @endif
                            @if ($message->attachment_url)
                                <a class="admin-messenger-attachment" href="{{ $message->attachment_url }}" target="_blank" rel="noopener"><x-polar-icon name="paperclip" size="15" /> Lihat lampiran</a>
                            @endif
                            @if ($message->is_mine)<span class="admin-messenger-read">{{ $message->read_at ? '✓✓ Dibaca' : '✓ Terkirim' }}</span>@endif
                        </div>
                        @if ($message->is_mine)<span class="admin-messenger-message-avatar mine-avatar">AD</span>@endif
                    </article>
                @empty
                    <div class="admin-messenger-history-empty">Belum ada pesan. Kirim pesan pertama untuk memulai percakapan.</div>
                @endforelse
            </div>

            <form class="admin-messenger-composer" wire:submit.prevent="sendMessage">
                <label class="admin-messenger-attach" title="Lampirkan file"><x-polar-icon name="paperclip" size="20" /><input type="file" wire:model="attachment" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.zip" hidden></label>
                <div class="admin-messenger-compose-input">
                    <input type="text" wire:model="draft" wire:keydown.enter.prevent="sendMessage" placeholder="Tulis pesan kepada pengguna..." maxlength="5000" aria-label="Tulis pesan">
                    @if ($attachment)<small>{{ $attachment->getClientOriginalName() }}</small>@endif
                    @error('draft')<small class="admin-messenger-error">{{ $message }}</small>@enderror
                    @error('attachment')<small class="admin-messenger-error">{{ $message }}</small>@enderror
                    <span wire:loading wire:target="attachment">Mengunggah lampiran...</span>
                </div>
                <button type="submit" class="admin-messenger-send" wire:loading.attr="disabled" wire:target="sendMessage,attachment"><x-polar-icon name="send" size="17" /><span>Kirim</span></button>
            </form>
        </section>
    @endif

    @if ($showNewMessage)
        <div class="admin-messenger-modal-backdrop" wire:click.self="closeNewMessage">
            <section class="admin-messenger-modal" role="dialog" aria-modal="true" aria-labelledby="admin-new-chat-title">
                <header><div><h2 id="admin-new-chat-title">Pesan Baru</h2><p>Cari pengguna POLAR yang ingin dihubungi.</p></div><button type="button" wire:click="closeNewMessage" aria-label="Tutup">×</button></header>
                <label class="admin-messenger-search admin-messenger-modal-search"><x-polar-icon name="search" size="17" /><input type="search" wire:model.live.debounce.300ms="contactSearch" placeholder="Nama, email, NIM, atau perusahaan..." autocomplete="off"></label>
                <div class="admin-messenger-contact-results">
                    @forelse ($availableContacts as $contact)
                        <button type="button" class="admin-messenger-contact" wire:key="admin-new-contact-{{ $contact->id_user }}" wire:click="startConversation({{ (int) $contact->id_user }})">
                            <span class="admin-messenger-avatar">{{ collect(preg_split('/\s+/', trim($contact->label)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') }}</span>
                            <span class="admin-messenger-contact-copy"><strong>{{ $contact->label }}</strong><small>{{ $contact->role_label }} · {{ $contact->organization }}</small><em>{{ $contact->email }}</em></span>
                            <span class="admin-messenger-chevron">›</span>
                        </button>
                    @empty
                        <div class="admin-messenger-empty"><strong>Kontak tidak ditemukan</strong><p>Masukkan nama atau email pada kolom pencarian.</p></div>
                    @endforelse
                </div>
            </section>
        </div>
    @endif
</div>
