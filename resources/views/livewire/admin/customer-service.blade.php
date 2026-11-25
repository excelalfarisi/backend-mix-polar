<div class="polar-admin-cs" wire:poll.2s="refreshInbox">
    <style>
        .polar-admin-cs{display:flex;flex-direction:column;gap:18px;min-width:0}
        .polar-admin-cs-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap}
        .polar-admin-cs-head h1{margin:0;color:#092c45;font-size:25px;font-weight:850;letter-spacing:-.5px}
        .polar-admin-cs-head p{margin:6px 0 0;color:#66788a;font-size:13px;line-height:1.5}
        .polar-admin-cs-stat{display:flex;align-items:center;gap:9px;padding:9px 13px;border:1px solid #cfe9e6;border-radius:12px;background:#effbf9;color:#087d77;font-size:12px;font-weight:750}
        .polar-admin-cs-stat b{min-width:23px;height:23px;display:grid;place-items:center;border-radius:99px;background:#d4f5ef;color:#087d77}
        .polar-admin-cs-layout{min-height:650px;display:grid;grid-template-columns:minmax(285px,350px) minmax(0,1fr);overflow:hidden;border:1px solid #e2eaf1;border-radius:18px;background:#fff;box-shadow:0 10px 26px rgba(12,42,66,.06)}
        .polar-admin-cs-inbox{min-width:0;display:flex;flex-direction:column;border-right:1px solid #e8eef4;background:#fff}
        .polar-admin-cs-inbox-head{padding:18px 18px 14px;border-bottom:1px solid #edf1f5}
        .polar-admin-cs-inbox-head h2{margin:0;color:#102f46;font-size:16px;font-weight:800}
        .polar-admin-cs-search{display:flex;align-items:center;gap:9px;margin-top:13px;padding:0 12px;height:42px;border:1px solid #e2eaf2;border-radius:11px;background:#f3f7ff;color:#718498}
        .polar-admin-cs-search input{width:100%;min-width:0;border:0;outline:0;background:transparent;color:#173950;font-size:12px}
        .polar-admin-cs-list{flex:1;min-height:0;max-height:670px;overflow:auto;padding:7px}
        .polar-admin-cs-item{width:100%;display:flex;align-items:center;gap:11px;padding:12px 10px;border:0;border-radius:12px;background:transparent;text-align:left;cursor:pointer;transition:background .15s}
        .polar-admin-cs-item:hover,.polar-admin-cs-item.active{background:#eff5ff}
        .polar-admin-cs-avatar{width:42px;height:42px;flex:0 0 42px;display:grid;place-items:center;border-radius:13px;background:#123650;color:#fff;font-size:12px;font-weight:850}
        .polar-admin-cs-item-copy{min-width:0;flex:1;display:flex;flex-direction:column;gap:4px}
        .polar-admin-cs-item-top{display:flex;align-items:center;justify-content:space-between;gap:8px}
        .polar-admin-cs-item-top strong{overflow:hidden;color:#17364e;font-size:12px;text-overflow:ellipsis;white-space:nowrap}
        .polar-admin-cs-item-top time{flex:0 0 auto;color:#8a98a7;font-size:10px}
        .polar-admin-cs-role{color:#07877e;font-size:9px;font-weight:850;letter-spacing:.04em}
        .polar-admin-cs-preview{overflow:hidden;color:#718092;font-size:11px;text-overflow:ellipsis;white-space:nowrap}
        .polar-admin-cs-unread{min-width:20px;height:20px;display:grid;place-items:center;padding:0 5px;border-radius:99px;background:#df4d5d;color:#fff;font-size:10px;font-weight:800}
        .polar-admin-cs-empty-list{padding:28px 18px;color:#718092;text-align:center;font-size:12px;line-height:1.55}
        .polar-admin-cs-thread{min-width:0;display:flex;flex-direction:column;background:#f7faff}
        .polar-admin-cs-thread-head{display:flex;align-items:center;gap:12px;padding:17px 20px;border-bottom:1px solid #e6edf4;background:#fff}
        .polar-admin-cs-thread-copy{min-width:0;flex:1;display:flex;flex-direction:column;gap:4px}
        .polar-admin-cs-thread-copy strong{color:#112f46;font-size:14px;font-weight:850}
        .polar-admin-cs-thread-copy small{color:#708092;font-size:11px}
        .polar-admin-cs-status{padding:5px 9px;border-radius:99px;background:#def7ee;color:#0b8061;font-size:10px;font-weight:800}
        .polar-admin-cs-notice{padding:10px 18px;border-bottom:1px solid #e4edf7;background:#edf6ff;color:#4a6880;font-size:11px;line-height:1.5}
        .polar-admin-cs-messages{min-height:0;flex:1;display:flex;flex-direction:column;gap:14px;max-height:550px;overflow:auto;padding:20px}
        .polar-admin-cs-message{max-width:min(78%,620px);display:flex;flex-direction:column;gap:5px;align-self:flex-start}
        .polar-admin-cs-message.admin{align-self:flex-end;align-items:flex-end}
        .polar-admin-cs-meta{color:#8190a0;font-size:10px}
        .polar-admin-cs-bubble{padding:11px 14px;border:1px solid #e0e9f2;border-radius:14px 14px 14px 4px;background:#fff;color:#17364e;font-size:13px;line-height:1.55;overflow-wrap:anywhere;white-space:pre-wrap;box-shadow:0 2px 5px rgba(14,42,64,.03)}
        .polar-admin-cs-message.admin .polar-admin-cs-bubble{border-color:#123750;border-radius:14px 14px 4px 14px;background:#123750;color:#fff}
        .polar-admin-cs-attachment{display:inline-flex;align-items:center;gap:6px;margin-top:5px;color:#2c7297;font-size:11px;font-weight:700}
        .polar-admin-cs-message.admin .polar-admin-cs-attachment{color:#d8ecff}
        .polar-admin-cs-compose{display:flex;align-items:flex-end;gap:9px;padding:13px 16px;border-top:1px solid #e5edf4;background:#fff}
        .polar-admin-cs-compose textarea{min-height:44px;max-height:120px;flex:1;resize:vertical;padding:12px;border:1px solid #e1eaf3;border-radius:12px;background:#f4f8ff;color:#17364e;font:inherit;font-size:12px;outline:none}
        .polar-admin-cs-compose textarea:focus{border-color:#73aac7;background:#fff}
        .polar-admin-cs-attach{width:42px;height:42px;flex:0 0 42px;display:grid;place-items:center;border:1px solid #e0eaf2;border-radius:11px;background:#f7faff;color:#496b82;cursor:pointer}
        .polar-admin-cs-send{height:42px;padding:0 17px;border:0;border-radius:11px;background:#102f48;color:#fff;font-size:12px;font-weight:800;cursor:pointer}
        .polar-admin-cs-send:disabled{opacity:.55;cursor:not-allowed}
        .polar-admin-cs-thread-empty{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;padding:30px;color:#8292a2;text-align:center}
        .polar-admin-cs-thread-empty strong{color:#183951;font-size:16px}
        .polar-admin-cs-thread-empty p{max-width:350px;margin:0;font-size:12px;line-height:1.55}
        .polar-admin-cs-error{padding:6px 16px;color:#b53645;background:#fff2f3;font-size:11px}
        .polar-admin-cs-attachment-name{padding:0 16px 8px;color:#648099;font-size:11px}
        @media(max-width:900px){.polar-admin-cs-layout{grid-template-columns:minmax(250px,300px) minmax(0,1fr)}.polar-admin-cs-messages{padding:15px}}
        @media(max-width:680px){.polar-admin-cs-layout{min-height:650px;grid-template-columns:1fr}.polar-admin-cs-layout.has-thread .polar-admin-cs-inbox{display:none}.polar-admin-cs-layout:not(.has-thread) .polar-admin-cs-thread{display:none}.polar-admin-cs-inbox{border-right:0}.polar-admin-cs-list{max-height:calc(100vh - 300px)}.polar-admin-cs-thread{min-height:650px}.polar-admin-cs-thread-head{padding:13px}.polar-admin-cs-messages{max-height:none}.polar-admin-cs-message{max-width:90%}.polar-admin-cs-compose{gap:6px;padding:10px}.polar-admin-cs-compose textarea{min-height:42px}.polar-admin-cs-send{padding:0 12px}}
    </style>

    <header class="polar-admin-cs-head">
        <div>
            <h1>Customer Service POLAR</h1>
            <p>Inbox bantuan Mahasiswa, Klien, dan Perusahaan. Pesan diperbarui otomatis dan dapat dibalas langsung oleh Admin.</p>
        </div>
        <div class="polar-admin-cs-stat"><span>Pesan belum dibaca</span><b>{{ $unreadTotal }}</b></div>
    </header>

    @if(!$ready)
        <div class="admin-card"><div class="admin-empty-state"><strong>Tabel percakapan belum tersedia</strong><p>Pastikan tabel conversations, conversation_participants, messages tersedia dan database/polar_messages_support.sql sudah diimpor.</p></div></div>
    @else
        <div class="polar-admin-cs-layout {{ $selected ? 'has-thread' : '' }}">
            <aside class="polar-admin-cs-inbox">
                <div class="polar-admin-cs-inbox-head">
                    <h2>Inbox Customer Service</h2>
                    <label class="polar-admin-cs-search">
                        <x-polar-icon name="search" size="16" />
                        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama, email, atau pesan..." aria-label="Cari pesan Customer Service">
                    </label>
                </div>
                <div class="polar-admin-cs-list">
                    @forelse($conversations as $conversation)
                        <button type="button" class="polar-admin-cs-item {{ (int)$selectedConversation === (int)$conversation->id_conversation ? 'active' : '' }}" wire:key="polar-cs-{{ $conversation->id_conversation }}" wire:click="selectConversation({{ $conversation->id_conversation }})">
                            <span class="polar-admin-cs-avatar">{{ $conversation->initial }}</span>
                            <span class="polar-admin-cs-item-copy">
                                <span class="polar-admin-cs-item-top"><strong>{{ $conversation->display_name }}</strong><time>{{ $conversation->time_label }}</time></span>
                                <span class="polar-admin-cs-role">{{ $conversation->role_label }}{{ $conversation->organization_name ? ' • '.$conversation->organization_name : '' }}</span>
                                <span class="polar-admin-cs-preview">{{ $conversation->preview }}</span>
                            </span>
                            @if($conversation->unread_count > 0)<span class="polar-admin-cs-unread">{{ $conversation->unread_count }}</span>@endif
                        </button>
                    @empty
                        <div class="polar-admin-cs-empty">Belum ada pesan Customer Service.<br>Ketika Mahasiswa, Klien, atau Perusahaan menghubungi CS POLAR, percakapan akan muncul di sini.</div>
                    @endforelse
                </div>
            </aside>

            <section class="polar-admin-cs-thread">
                @if($selected)
                    <header class="polar-admin-cs-thread-head">
                        <button type="button" class="admin-action-neutral" wire:click="backToInbox" aria-label="Kembali ke inbox">←</button>
                        <span class="polar-admin-cs-avatar">{{ $selected->initial ?? 'PL' }}</span>
                        <span class="polar-admin-cs-thread-copy">
                            <strong>{{ $selected->display_name }}</strong>
                            <small>{{ $selected->role_label }} • {{ $selected->requester_email }}</small>
                        </span>
                        <span class="polar-admin-cs-status">CS POLAR</span>
                    </header>
                    <div class="polar-admin-cs-notice">Ruang bantuan resmi POLAR. Balasan Admin akan tampil langsung di inbox pengguna.</div>
                    <div class="polar-admin-cs-messages" id="polar-admin-cs-messages">
                        @forelse($thread as $message)
                            <article class="polar-admin-cs-message {{ $message->is_admin ? 'admin' : '' }}" wire:key="polar-cs-message-{{ $message->id_message }}">
                                <small class="polar-admin-cs-meta">{{ $message->is_admin ? ($message->is_mine ? 'Anda • Admin POLAR' : 'Tim Customer Service POLAR') : $message->sender_name }} • {{ \Carbon\Carbon::parse($message->sent_at)->format('H:i') }} WIB</small>
                                <div class="polar-admin-cs-bubble">
                                    @if($message->message && $message->message !== 'Lampiran'){{ $message->message }}@endif
                                    @if($message->attachment_url)<br><a class="polar-admin-cs-attachment" href="{{ $message->attachment_url }}" target="_blank" rel="noopener"><x-polar-icon name="paperclip" size="14"/> Lihat lampiran</a>@endif
                                </div>
                            </article>
                        @empty
                            <div class="polar-admin-cs-thread-empty"><strong>Percakapan baru</strong><p>Belum ada pesan yang dikirim. Kirim balasan pertama untuk membantu pengguna.</p></div>
                        @endforelse
                    </div>
                    <form class="polar-admin-cs-compose" wire:submit.prevent="sendReply">
                        <label class="polar-admin-cs-attach" title="Lampirkan file">
                            <x-polar-icon name="paperclip" size="19" />
                            <input type="file" wire:model="attachment" accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.zip" hidden>
                        </label>
                        <textarea wire:model="draft" rows="1" maxlength="5000" placeholder="Tulis balasan untuk {{ $selected->display_name }}..."></textarea>
                        <button class="polar-admin-cs-send" type="submit" wire:loading.attr="disabled" wire:target="sendReply,attachment">Kirim</button>
                    </form>
                    @if($attachment)<div class="polar-admin-cs-attachment-name">Lampiran: {{ $attachment->getClientOriginalName() }}</div>@endif
                    @error('attachment')<div class="polar-admin-cs-error">{{ $message }}</div>@enderror
                    @error('draft')<div class="polar-admin-cs-error">{{ $message }}</div>@enderror
                @else
                    <div class="polar-admin-cs-thread-empty">
                        <x-polar-icon name="headset" size="40" />
                        <strong>Pusat Customer Service POLAR</strong>
                        <p>Pilih percakapan di sebelah kiri untuk melihat pesan dan membalas Mahasiswa, Klien, atau Perusahaan.</p>
                    </div>
                @endif
            </section>
        </div>
    @endif
</div>
