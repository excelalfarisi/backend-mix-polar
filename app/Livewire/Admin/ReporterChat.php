<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ResolvesAdmin;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class ReporterChat extends Component
{
    use ResolvesAdmin;
    use WithFileUploads;

    public ?int $selectedConversation = null;
    public string $search = '';
    public string $draft = '';
    public string $activeFilter = 'ALL';
    public $attachment = null;
    public ?string $ticketCode = null;
    public ?string $ticketSource = null;

    public function mount(): void
    {
        $this->requireAdmin();
        $this->search = trim((string) request()->query('q', ''));
        $this->ticketCode = request()->query('ticket') ? (string) request()->query('ticket') : null;
        $source = strtoupper((string) request()->query('source', ''));
        $this->ticketSource = in_array($source, ['STUDENT', 'COMPANY', 'CLIENT', 'GENERAL'], true) ? $source : null;

        if (! $this->chatTablesAvailable()) {
            return;
        }

        $requestedConversation = (int) request()->query('conversation', 0);
        if ($requestedConversation > 0 && $this->hasConversationAccess($requestedConversation)) {
            $this->selectedConversation = $requestedConversation;
        } else {
            $first = $this->conversationListQuery()->first();
            $this->selectedConversation = $first ? (int) $first->id_conversation : null;
        }

        if ($this->selectedConversation) {
            $this->markConversationRead($this->selectedConversation);
        }
    }

    public function updatingSearch(): void
    {
        // Search is local to the inbox; selected conversation remains open.
    }

    public function setFilter(string $filter): void
    {
        $allowed = ['ALL', 'STUDENT', 'COMPANY', 'CLIENT', 'OTHER'];
        abort_unless(in_array($filter, $allowed, true), 422);
        $this->activeFilter = $filter;
    }

    public function selectConversation(int $conversationId): void
    {
        $this->requireAdmin();
        abort_unless($this->chatTablesAvailable() && $this->hasConversationAccess($conversationId), 403);
        $this->selectedConversation = $conversationId;
        $this->markConversationRead($conversationId);
        $this->resetValidation();
    }

    public function refreshChat(): void
    {
        $this->requireAdmin();
        if ($this->selectedConversation && $this->chatTablesAvailable() && $this->hasConversationAccess($this->selectedConversation)) {
            $this->markConversationRead($this->selectedConversation);
        }
    }

    public function appendEmoji(string $emoji): void
    {
        if (in_array($emoji, ['🙂', '😊', '👍', '🙏', '🎉', '✅'], true)) {
            $this->draft .= $emoji;
        }
    }

    public function updatedAttachment(): void
    {
        $this->validate([
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,zip'],
        ], [
            'attachment.max' => 'Ukuran lampiran maksimal 10 MB.',
            'attachment.mimes' => 'Format lampiran harus PDF, Word, Excel, JPG, PNG, atau ZIP.',
        ]);
    }

    public function sendMessage(): void
    {
        $adminId = $this->adminUserId();
        abort_unless($this->chatTablesAvailable(), 503, 'Tabel percakapan POLAR belum tersedia.');
        abort_unless($this->selectedConversation && $this->hasConversationAccess($this->selectedConversation), 403);

        $message = trim($this->draft);
        if ($message === '' && ! $this->attachment) {
            $this->addError('draft', 'Tulis pesan atau lampirkan file terlebih dahulu.');
            return;
        }
        if ($message !== '') {
            $this->validate(['draft' => ['required', 'string', 'max:5000']], [
                'draft.max' => 'Pesan maksimal 5.000 karakter.',
            ]);
        }
        if ($this->attachment) {
            $this->validate(['attachment' => ['file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,zip']], [
                'attachment.max' => 'Ukuran lampiran maksimal 10 MB.',
                'attachment.mimes' => 'Format lampiran tidak didukung.',
            ]);
        }

        $attachmentUrl = null;
        if ($this->attachment) {
            $path = $this->attachment->storePublicly('polar-message-attachments', 'public');
            $attachmentUrl = Storage::disk('public')->url($path);
        }

        DB::transaction(function () use ($adminId, $message, $attachmentUrl): void {
            $now = now();
            DB::table('messages')->insert([
                'id_conversation' => $this->selectedConversation,
                'id_user' => $adminId,
                'message' => $message !== '' ? $message : 'Lampiran',
                'attachment_url' => $attachmentUrl,
                'sent_at' => $now,
                'read_at' => null,
            ]);

            DB::table('conversations')->where('id_conversation', $this->selectedConversation)
                ->update(['updated_at' => $now]);

            if (Schema::hasTable('notifications')) {
                $recipients = DB::table('conversation_participants')
                    ->where('id_conversation', $this->selectedConversation)
                    ->where('id_user', '<>', $adminId)
                    ->pluck('id_user');
                foreach ($recipients as $recipientId) {
                    $notification = [
                        'id_user' => (int) $recipientId,
                        'title' => 'Pesan baru dari Admin POLAR',
                        'message' => 'Admin mengirim pesan baru melalui Chat Pelapor POLAR.',
                        'type' => 'NEW_MESSAGE',
                        'is_read' => 0,
                        'created_at' => $now,
                    ];
                    if (Schema::hasColumn('notifications', 'updated_at')) $notification['updated_at'] = $now;
                    DB::table('notifications')->insert($notification);
                }
            }
        });

        $this->draft = '';
        $this->attachment = null;
        $this->resetValidation();
        $this->markConversationRead($this->selectedConversation);
    }

    private function chatTablesAvailable(): bool
    {
        return Schema::hasTable('users')
            && Schema::hasTable('conversations')
            && Schema::hasTable('conversation_participants')
            && Schema::hasTable('messages')
            && Schema::hasColumn('conversations', 'id_conversation')
            && Schema::hasColumn('conversation_participants', 'id_conversation')
            && Schema::hasColumn('conversation_participants', 'id_user')
            && Schema::hasColumn('messages', 'id_message')
            && Schema::hasColumn('messages', 'id_conversation')
            && Schema::hasColumn('messages', 'id_user')
            && Schema::hasColumn('messages', 'message');
    }

    private function hasConversationAccess(int $conversationId): bool
    {
        return DB::table('conversation_participants')
            ->where('id_conversation', $conversationId)
            ->where('id_user', $this->adminUserId())
            ->exists();
    }

    private function markConversationRead(int $conversationId): void
    {
        $adminId = $this->adminUserId();
        if (! $this->hasConversationAccess($conversationId)) return;

        $incoming = DB::table('messages')
            ->where('id_conversation', $conversationId)
            ->where('id_user', '<>', $adminId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $participantUpdate = ['updated_at' => now()];
        if (Schema::hasColumn('conversation_participants', 'last_read_at')) {
            $participantUpdate['last_read_at'] = now();
        }
        DB::table('conversation_participants')
            ->where('id_conversation', $conversationId)
            ->where('id_user', $adminId)
            ->update($participantUpdate);
    }

    private function conversationListQuery()
    {
        $adminId = $this->adminUserId();
        $latestText = DB::table('messages as latest')
            ->select('latest.message')
            ->whereColumn('latest.id_conversation', 'c.id_conversation')
            ->orderByDesc('latest.sent_at')->orderByDesc('latest.id_message')->limit(1);
        $latestSentAt = DB::table('messages as latest_time')
            ->select('latest_time.sent_at')
            ->whereColumn('latest_time.id_conversation', 'c.id_conversation')
            ->orderByDesc('latest_time.sent_at')->orderByDesc('latest_time.id_message')->limit(1);
        $unreadCount = DB::table('messages as unread')
            ->selectRaw('COUNT(*)')
            ->whereColumn('unread.id_conversation', 'c.id_conversation')
            ->where('unread.id_user', '<>', $adminId)
            ->whereNull('unread.read_at');

        $query = DB::table('conversations as c')
            ->join('conversation_participants as mine', function ($join) use ($adminId): void {
                $join->on('mine.id_conversation', '=', 'c.id_conversation')->where('mine.id_user', '=', $adminId);
            })
            ->join('conversation_participants as other', function ($join) use ($adminId): void {
                $join->on('other.id_conversation', '=', 'c.id_conversation')->where('other.id_user', '<>', $adminId);
            })
            ->leftJoin('users as partner', 'partner.id_user', '=', 'other.id_user')
            ->select([
                'c.id_conversation', 'other.id_user as partner_user_id',
                'other.participant_type', 'other.display_name', 'other.organization_name', 'other.avatar_label',
                'partner.full_name as partner_full_name', 'partner.role as partner_role',
            ])
            ->selectSub($latestText, 'last_message')
            ->selectSub($latestSentAt, 'last_message_at')
            ->selectSub($unreadCount, 'unread_count');

        if (Schema::hasColumn('conversations', 'context_label')) $query->addSelect('c.context_label');
        else $query->addSelect(DB::raw('NULL as context_label'));
        if (Schema::hasColumn('conversations', 'context_type')) $query->addSelect('c.context_type');
        else $query->addSelect(DB::raw('NULL as context_type'));

        if ($this->activeFilter !== 'ALL') {
            $query->where('partner.role', $this->activeFilter);
        }
        $term = trim($this->search);
        if ($term !== '') {
            $query->where(function ($builder) use ($term): void {
                $like = '%'.$term.'%';
                $builder->where('other.display_name', 'like', $like)
                    ->orWhere('other.organization_name', 'like', $like)
                    ->orWhere('partner.full_name', 'like', $like)
                    ->orWhere('partner.email', 'like', $like)
                    ->orWhere('c.context_label', 'like', $like)
                    ->orWhereExists(function ($sub) use ($like): void {
                        $sub->selectRaw('1')->from('messages as search_messages')
                            ->whereColumn('search_messages.id_conversation', 'c.id_conversation')
                            ->where('search_messages.message', 'like', $like);
                    });
            });
        }

        return $query->orderByDesc('last_message_at')->orderByDesc('c.updated_at');
    }

    private function loadConversations(): Collection
    {
        if (! $this->chatTablesAvailable()) return collect();

        return $this->conversationListQuery()->limit(150)->get()->map(function ($row): object {
            $row->display_name = $row->display_name ?: ($row->partner_full_name ?: 'Pengguna POLAR');
            $row->role_label = match (strtoupper((string) $row->partner_role)) {
                'STUDENT' => 'Mahasiswa',
                'COMPANY' => 'Perusahaan',
                'CLIENT' => 'Klien',
                'ADMIN' => 'Admin',
                default => 'Pengguna POLAR',
            };
            $row->tag = match (strtoupper((string) $row->partner_role)) {
                'STUDENT' => 'MAHASISWA POLINELA',
                'COMPANY' => 'MITRA PERUSAHAAN',
                'CLIENT' => 'KLIEN UMKM',
                'ADMIN' => 'ADMINISTRATOR',
                default => strtoupper(str_replace('_', ' ', (string) $row->participant_type)),
            };
            $row->initial = $row->avatar_label ?: $this->initials((string) $row->display_name);
            $row->preview = (string) ($row->last_message ?: 'Mulai percakapan ini.');
            $row->time_label = $row->last_message_at ? \Carbon\Carbon::parse($row->last_message_at)->format('H:i') : 'Baru';
            $row->unread_count = (int) ($row->unread_count ?? 0);
            return $row;
        });
    }

    private function loadMessages(): Collection
    {
        if (! $this->selectedConversation || ! $this->chatTablesAvailable()) return collect();

        return DB::table('messages as m')
            ->leftJoin('users as u', 'u.id_user', '=', 'm.id_user')
            ->where('m.id_conversation', $this->selectedConversation)
            ->orderByDesc('m.sent_at')->orderByDesc('m.id_message')
            ->limit(250)
            ->get(['m.id_message', 'm.id_user', 'm.message', 'm.attachment_url', 'm.sent_at', 'm.read_at', 'u.full_name as sender_name', 'u.role as sender_role'])
            ->reverse()->values()
            ->map(function ($message): object {
                $message->is_mine = (int) $message->id_user === $this->adminUserId();
                $message->sender_name = $message->sender_name ?: ($message->is_mine ? 'Admin POLAR' : 'Pelapor');
                $message->initial = $this->initials((string) $message->sender_name);
                return $message;
            });
    }

    private function initials(string $name): string
    {
        return collect(preg_split('/\s+/', trim($name)))
            ->filter()->take(2)
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('') ?: 'PL';
    }

    public function render()
    {
        $admin = $this->requireAdmin();
        $chatReady = $this->chatTablesAvailable();
        $conversations = $this->loadConversations();
        $selected = $conversations->first(fn ($row) => (int) $row->id_conversation === (int) $this->selectedConversation);

        if ($this->selectedConversation && ! $selected && $this->hasConversationAccess($this->selectedConversation)) {
            // The thread may be hidden by current inbox filters; load its minimal display record safely.
            $this->activeFilter = 'ALL';
            $selected = $this->loadConversations()->first(fn ($row) => (int) $row->id_conversation === (int) $this->selectedConversation);
        }

        $currentMessages = $selected ? $this->loadMessages() : collect();
        $unreadTotal = $conversations->sum(fn ($row) => (int) $row->unread_count);

        return view('livewire.admin.reporter-chat', [
            'conversations' => $conversations,
            'selected' => $selected,
            'currentMessages' => $currentMessages,
            'unreadTotal' => $unreadTotal,
            'chatReady' => $chatReady,
            'adminUser' => $admin,
        ])->layout('layouts.admin', [
            'activeMenu' => 'chat-pelapor',
            'pageTitle' => 'Chat Pelapor',
            'adminUser' => $admin,
        ]);
    }
}
