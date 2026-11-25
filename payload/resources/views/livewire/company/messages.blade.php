<div class="messages-shell messages-db-shell company-messages-db-shell polar-message-stage {{ $selected ? 'is-thread' : 'is-inbox' }}" wire:poll.2s="refreshChat">
    <section class="conversation-panel">
        <div class="conversation-heading">
            <h1>Chat &amp; Komunikasi</h1>
            <span class="pill pill-teal">{{ $unreadTotal }} Belum Dibaca</span>
            <button class="icon-button" type="button" title="Pesan baru" wire:click="openNewMessage">✎</button>
        </div>

        <label class="conversation-search">
            <x-polar-icon name="search" size="16" />
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari mahasiswa, percakapan, atau proyek...">
        </label>

        <div class="conversation-filters">
            @foreach (['Semua', 'Mahasiswa', 'Belum Dibaca'] as $filter)
                <button type="button" class="{{ ($filter === 'Semua' && $chatFilter === 'all') || ($filter === 'Belum Dibaca' && $chatFilter === 'unread') || ($filter === 'Mahasiswa' && $chatFilter === 'students') ? 'active' : '' }}" wire:click="setChatFilter('{{ $filter === 'Belum Dibaca' ? 'unread' : ($filter === 'Mahasiswa' ? 'students' : 'all') }}')">
                    {{ $filter }}
                </button>
            @endforeach
        </div>

        <div class="conversation-list">
            @forelse ($conversations as $conversation)
                <button
                    type="button"
                    class="conversation-item {{ (int) $selectedConversation === (int) $conversation->id_conversation ? 'selected' : '' }}"
                    wire:key="conversation-{{ $conversation->id_conversation }}"
                    wire:click="selectConversation({{ $conversation->id_conversation }})"
                >
                    <span class="conversation-avatar">{{ $conversation->initial }}</span>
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
            @empty
                <div class="messages-empty-list">
                    <strong>Belum ada percakapan</strong>
                    <span>Mulai percakapan dengan mahasiswa yang terdaftar di POLAR.</span>
                    <button type="button" class="button button-soft button-small" wire:click="openNewMessage">Pesan Baru</button>
                </div>
            @endforelse
        </div>
    </section>

    <section class="chat-panel">
        @if (! $tablesAvailable)
            <div class="messages-empty-state">
                <span class="empty-chat-icon"><x-polar-icon name="message" size="28" /></span>
                <h2>Tabel percakapan belum tersedia</h2>
                <p>Import database/polar_messages_support.sql dan pastikan tabel conversations serta messages tersedia untuk mengaktifkan chat perusahaan.</p>
            </div>
        @elseif (! $hasCurrentUser)
            <div class="messages-empty-state">
                <span class="empty-chat-icon"><x-polar-icon name="message" size="28" /></span>
                <h2>Akun perusahaan belum tersedia</h2>
                <p>Login perusahaan akan menghubungkan percakapan dengan mahasiswa melalui database POLAR. Untuk pengembangan lokal, pastikan akun demo perusahaan tersedia.</p>
            </div>
        @elseif ($selected)
            <header class="chat-header">
                <button type="button" class="messages-back-button" wire:click="backToInbox" aria-label="Kembali ke daftar pesan">←</button>
                <span class="chat-avatar">{{ $selected->initial }}</span>
                <div class="chat-header-copy">
                    <strong>{{ $selected->display_name }}</strong>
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
                <small>Perusahaan: {{ $currentUserName }}</small>
            </div>

            <div class="chat-messages" id="chat-messages">
                <div class="chat-date">Riwayat percakapan</div>
                @forelse ($currentMessages as $message)
                    <div class="chat-message-row {{ $message->is_mine ? 'mine' : '' }}" wire:key="message-{{ $message->id_message }}">
                        @unless ($message->is_mine)
                            <span class="message-mini-avatar">{{ $message->initial }}</span>
                        @endunless
                        <div class="message-content">
                            <small>
                                {{ $message->is_mine ? 'Kamu' : ($message->sender_full_name) }}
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
                            <span class="message-own-avatar">{{ collect(preg_split('/\s+/', trim($currentUserName)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') }}</span>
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
                    <input type="text" wire:model="draft" wire:keydown.enter.prevent="sendMessage" placeholder="Tulis pesan ke {{ $selected->display_name }}..." maxlength="5000">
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
                <p>Pilih mahasiswa di sebelah kiri untuk melihat pesan.</p>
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
                <p>Cari mahasiswa, perusahaan, atau klien POLAR yang ingin dihubungi.</p>
                <label class="new-contact-search-label" for="companyContactSearch">Cari kontak</label>
                <div class="new-contact-search"><x-polar-icon name="search" size="16"/><input id="companyContactSearch" type="search" wire:model.live.debounce.300ms="contactSearch" placeholder="Nama, email, NIM, atau organisasi..." autocomplete="off"></div>
                <div class="new-contact-results" aria-label="Hasil pencarian kontak">
                    @forelse ($availableContacts as $contact)
                        <button type="button" class="new-contact-result" wire:key="company-new-contact-{{ $contact->id_user }}" wire:click="startConversation({{ (int) $contact->id_user }})">
                            <span class="new-contact-result-avatar">{{ collect(preg_split('/\s+/', trim($contact->label)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') }}</span>
                            <span class="new-contact-result-copy"><strong>{{ $contact->label }}</strong><small>{{ $contact->role_label }} • {{ $contact->organization }}</small><em>{{ $contact->email }}</em></span>
                            <span class="new-contact-result-arrow">›</span>
                        </button>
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
