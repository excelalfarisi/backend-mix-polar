<div class="admin-page prc-page" wire:poll.5s="refreshChat">
    <div class="admin-breadcrumb">
        <span>Portal Admin POLAR</span><x-polar-icon name="chevron-right" size="14" />
        <span>Moderasi &amp; Laporan</span><x-polar-icon name="chevron-right" size="14" />
        <strong>Chat Pelapor</strong>
    </div>

    <section class="prc-heading">
        <div>
            <span class="prc-kicker"><x-polar-icon name="message-square" size="14" /> PUSAT KOMUNIKASI ADMIN</span>
            <h1>Chat Pelapor</h1>
            <p>Komunikasi langsung dengan mahasiswa, mitra perusahaan, dan klien yang menghubungi POLAR.</p>
        </div>
        <div class="prc-online-state"><span></span><div><strong>Ruang komunikasi aktif</strong><small>Pesan tersimpan di sistem POLAR</small></div></div>
    </section>

    @if (session()->has('admin-chat-notice'))
        <div class="prc-alert"><x-polar-icon name="check-circle" size="17" /> {{ session('admin-chat-notice') }}</div>
    @endif

    @if (! $chatReady)
        <div class="prc-empty-state prc-setup-state">
            <span class="prc-empty-icon"><x-polar-icon name="message-square" size="28" /></span>
            <h2>Struktur percakapan belum tersedia</h2>
            <p>Chat Pelapor menggunakan tabel <strong>conversations</strong>, <strong>conversation_participants</strong>, dan <strong>messages</strong> yang dipakai oleh fitur Pesan &amp; Diskusi POLAR.</p>
            <small>Pastikan database/polar_messages_support.sql sudah diterapkan melalui phpMyAdmin bila tabel peserta percakapan belum ada.</small>
        </div>
    @else
        <section class="prc-chat-layout">
            <aside class="prc-inbox-panel">
                <header class="prc-inbox-heading">
                    <div><h2>Pesan Masuk</h2><span>{{ $conversations->count() }} percakapan</span></div>
                    <span class="prc-inbox-count">{{ $unreadTotal }} baru</span>
                </header>

                <label class="prc-search">
                    <x-polar-icon name="search" size="16" />
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau isi pesan..." aria-label="Cari percakapan">
                    @if ($search !== '')
                        <button type="button" wire:click="$set('search', '')" aria-label="Hapus pencarian">×</button>
                    @endif
                </label>

                <div class="prc-filters" role="group" aria-label="Filter pelapor">
                    <button type="button" class="{{ $activeFilter === 'ALL' ? 'active' : '' }}" wire:click="setFilter('ALL')">Semua</button>
                    <button type="button" class="{{ $activeFilter === 'STUDENT' ? 'active' : '' }}" wire:click="setFilter('STUDENT')">Mahasiswa</button>
                    <button type="button" class="{{ $activeFilter === 'COMPANY' ? 'active' : '' }}" wire:click="setFilter('COMPANY')">Perusahaan</button>
                    <button type="button" class="{{ $activeFilter === 'CLIENT' ? 'active' : '' }}" wire:click="setFilter('CLIENT')">Klien</button>
                </div>

                <div class="prc-conversation-list">
                    @forelse ($conversations as $conversation)
                        <button type="button"
                            class="prc-conversation-item {{ (int) $selectedConversation === (int) $conversation->id_conversation ? 'selected' : '' }}"
                            wire:key="admin-reporter-conversation-{{ $conversation->id_conversation }}"
                            wire:click="selectConversation({{ $conversation->id_conversation }})">
                            <span class="prc-avatar {{ strtolower($conversation->role_label) }}">{{ $conversation->initial }}</span>
                            <span class="prc-conversation-copy">
                                <span class="prc-conversation-top"><strong>{{ $conversation->display_name }}</strong><small>{{ $conversation->time_label }}</small></span>
                                <span class="prc-conversation-tag">{{ $conversation->tag }}</span>
                                @if ($conversation->context_label)
                                    <span class="prc-context-line">{{ $conversation->context_label }}</span>
                                @endif
                                <span class="prc-preview">{{ \Illuminate\Support\Str::limit($conversation->preview, 62) }}</span>
                            </span>
                            @if ($conversation->unread_count > 0)
                                <b class="prc-unread-badge">{{ $conversation->unread_count }}</b>
                            @endif
                        </button>
                    @empty
                        <div class="prc-inbox-empty">
                            <span><x-polar-icon name="message" size="22" /></span>
                            <strong>Belum ada chat</strong>
                            <small>Chat dengan pelapor akan muncul di sini setelah Admin membuka percakapan dari tiket Laporan &amp; Komplain.</small>
                        </div>
                    @endforelse
                </div>
                <footer class="prc-inbox-footer"><x-polar-icon name="shield" size="14" /> Inbox khusus percakapan yang melibatkan akun Admin ini.</footer>
            </aside>

            <main class="prc-thread-panel">
                @if ($selected)
                    <header class="prc-thread-header">
                        <div class="prc-person">
                            <span class="prc-avatar large">{{ $selected->initial }}</span>
                            <div><strong>{{ $selected->display_name }}</strong><span>{{ $selected->tag }} @if ($selected->organization_name) <i>•</i> {{ $selected->organization_name }} @endif</span></div>
                        </div>
                        <div class="prc-thread-actions">
                            @if ($ticketCode && $ticketSource)
                                <a href="{{ route('admin.reports', ['ticket' => $ticketCode, 'source' => $ticketSource]) }}" wire:navigate class="prc-ticket-link"><x-polar-icon name="clipboard" size="15" /> {{ $ticketCode }}</a>
                            @elseif ($selected->context_label)
                                <span class="prc-thread-context"><x-polar-icon name="info" size="14" /> {{ $selected->context_label }}</span>
                            @endif
                        </div>
                    </header>

                    <div class="prc-security-banner">
                        <span><x-polar-icon name="shield" size="15" /> Ruang komunikasi resmi POLAR. Gunakan bahasa yang profesional dan jelas.</span>
                        <small>Admin: {{ $adminUser->full_name ?? 'Administrator POLAR' }}</small>
                    </div>

                    <div class="prc-message-area">
                        <div class="prc-message-day">Riwayat percakapan</div>
                        @forelse ($currentMessages as $message)
                            <article class="prc-message-row {{ $message->is_mine ? 'mine' : 'theirs' }}" wire:key="admin-message-{{ $message->id_message }}">
                                @unless ($message->is_mine)
                                    <span class="prc-message-avatar">{{ $message->initial }}</span>
                                @endunless
                                <div class="prc-message-stack">
                                    <div class="prc-message-meta">
                                        <strong>{{ $message->is_mine ? 'Admin POLAR' : $message->sender_name }}</strong>
                                        <span>{{ $message->sent_at ? \Carbon\Carbon::parse($message->sent_at)->format('d M, H:i') . ' WIB' : '—' }}</span>
                                    </div>
                                    @if (trim((string) $message->message) !== '')
                                        <div class="prc-bubble">{{ $message->message }}</div>
                                    @endif
                                    @if ($message->attachment_url)
                                        <a class="prc-attachment-link" href="{{ $message->attachment_url }}" target="_blank" rel="noopener"><x-polar-icon name="paperclip" size="14" /> Lihat lampiran</a>
                                    @endif
                                    @if ($message->is_mine)
                                        <small class="prc-read-state">{{ $message->read_at ? '✓✓ Dibaca' : '✓ Terkirim' }}</small>
                                    @endif
                                </div>
                                @if ($message->is_mine)
                                    <span class="prc-message-avatar admin">{{ $message->initial }}</span>
                                @endif
                            </article>
                        @empty
                            <div class="prc-thread-empty"><span><x-polar-icon name="message-square" size="24" /></span><strong>Belum ada pesan</strong><small>Kirim pesan pertama untuk memulai komunikasi dengan pelapor.</small></div>
                        @endforelse
                    </div>

                    <form class="prc-composer" wire:submit="sendMessage">
                        <div class="prc-composer-tools">
                            <label title="Lampirkan file" class="prc-attach-control"><x-polar-icon name="paperclip" size="19" /><input type="file" wire:model="attachment" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.zip" hidden></label>
                            <button type="button" title="Tambahkan emoji" wire:click="appendEmoji('🙂')">☺</button>
                        </div>
                        <div class="prc-composer-field">
                            <textarea wire:model="draft" rows="1" maxlength="5000" placeholder="Tulis pesan untuk {{ $selected->display_name }}..."></textarea>
                            @if ($attachment)
                                <small class="prc-pending-file"><x-polar-icon name="paperclip" size="12" /> {{ $attachment->getClientOriginalName() }}</small>
                            @endif
                            @error('draft') <small class="prc-error">{{ $message }}</small> @enderror
                            @error('attachment') <small class="prc-error">{{ $message }}</small> @enderror
                            <span wire:loading wire:target="attachment" class="prc-uploading">Mengunggah lampiran...</span>
                        </div>
                        <button class="prc-send-button" type="submit" wire:loading.attr="disabled" wire:target="sendMessage,attachment">
                            <span wire:loading.remove wire:target="sendMessage">Kirim</span><span wire:loading wire:target="sendMessage">Mengirim...</span><x-polar-icon name="send" size="16" />
                        </button>
                    </form>
                    <footer class="prc-thread-footer"><span><x-polar-icon name="lock" size="13" /> Pesan tersimpan di database POLAR</span><small>Format lampiran PDF, Word, Excel, JPG, PNG, ZIP • Maks. 10 MB</small></footer>
                @else
                    <div class="prc-empty-state">
                        <span class="prc-empty-icon"><x-polar-icon name="message-square" size="28" /></span>
                        <h2>Pilih percakapan</h2>
                        <p>Pilih salah satu pelapor pada daftar di sebelah kiri untuk membuka ruang chat.</p>
                    </div>
                @endif
            </main>
        </section>
    @endif
</div>
