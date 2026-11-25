<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ResolvesAdmin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class Messages extends Component
{
    use ResolvesAdmin, WithFileUploads;

    public ?int $selectedConversation = null;
    public string $search = '';
    public string $draft = '';
    public string $contactSearch = '';
    public ?int $newContactUserId = null;
    public bool $showNewMessage = false;
    public $attachment = null;

    private function chatTablesAvailable(): bool
    {
        return Schema::hasTable('conversations')
            && Schema::hasTable('conversation_participants')
            && Schema::hasTable('messages');
    }

    private function adminId(): int
    {
        return $this->adminUserId();
    }

    private function conversationQuery()
    {
        $participantNames = DB::table('conversation_participants as cp')
            ->join('users as pu', 'pu.id_user', '=', 'cp.id_user')
            ->where('cp.id_user', '<>', $this->adminId())
            ->select('cp.id_conversation')
            ->selectRaw("GROUP_CONCAT(DISTINCT COALESCE(NULLIF(cp.display_name, ''), pu.full_name) ORDER BY cp.id_participant SEPARATOR ' • ') AS participant_names")
            ->groupBy('cp.id_conversation');

        $latest = DB::table('messages as lm')
            ->selectRaw('lm.id_conversation, MAX(lm.id_message) AS latest_message_id')
            ->groupBy('lm.id_conversation');

        $unread = DB::table('messages as unread')
            ->selectRaw('COUNT(*)')
            ->whereColumn('unread.id_conversation', 'c.id_conversation')
            ->where('unread.id_user', '<>', $this->adminId())
            ->whereNull('unread.read_at');

        return DB::table('conversations as c')
            ->leftJoinSub($participantNames, 'pn', fn ($join) => $join->on('pn.id_conversation', '=', 'c.id_conversation'))
            ->leftJoinSub($latest, 'latest', fn ($join) => $join->on('latest.id_conversation', '=', 'c.id_conversation'))
            ->leftJoin('messages as lm', 'lm.id_message', '=', 'latest.latest_message_id')
            ->leftJoin('users as sender', 'sender.id_user', '=', 'lm.id_user')
            ->select([
                'c.id_conversation',
                'c.updated_at',
                'pn.participant_names',
                'lm.message as last_message',
                'lm.sent_at as last_message_at',
                'sender.full_name as last_sender',
            ])
            ->addSelect(Schema::hasColumn('conversations', 'context_type')
                ? 'c.context_type'
                : DB::raw('NULL as context_type'))
            ->addSelect(Schema::hasColumn('conversations', 'context_label')
                ? 'c.context_label'
                : DB::raw('NULL as context_label'))
            ->when(Schema::hasColumn('conversations', 'context_type'), function ($query): void {
                $query->where(function ($where): void {
                    $where->whereNull('c.context_type')->orWhere('c.context_type', '<>', 'CUSTOMER_SERVICE');
                });
            })
            ->selectSub($unread, 'unread_count')
            ->orderByRaw('CASE WHEN lm.sent_at IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('lm.sent_at')
            ->orderByDesc('c.updated_at');
    }

    public function mount(): void
    {
        $this->requireAdmin();
    }

    public function selectConversation(int $id): void
    {
        $this->requireAdmin();
        abort_unless($this->chatTablesAvailable(), 503, 'Tabel percakapan belum tersedia.');
        abort_unless(DB::table('conversations')->where('id_conversation', $id)->exists(), 404);

        $this->selectedConversation = $id;
        $this->resetValidation();
    }

    public function backToInbox(): void
    {
        $this->selectedConversation = null;
        $this->draft = '';
        $this->attachment = null;
        $this->resetValidation();
    }

    public function refreshChat(): void
    {
        $this->requireAdmin();
    }

    public function openNewMessage(): void
    {
        $this->requireAdmin();
        $this->contactSearch = '';
        $this->newContactUserId = null;
        $this->showNewMessage = true;
    }

    public function closeNewMessage(): void
    {
        $this->showNewMessage = false;
        $this->newContactUserId = null;
        $this->contactSearch = '';
        $this->resetValidation();
    }

    public function startConversation(?int $contactUserId = null): void
    {
        $this->requireAdmin();
        abort_unless($this->chatTablesAvailable(), 503, 'Tabel percakapan belum tersedia.');

        if ($contactUserId !== null) {
            $this->newContactUserId = $contactUserId;
        }

        $this->validate(['newContactUserId' => ['required', 'integer', 'exists:users,id_user']]);
        $adminId = $this->adminId();
        $contact = DB::table('users as u')
            ->leftJoin('students as s', 's.id_user', '=', 'u.id_user')
            ->leftJoin('companies as co', 'co.id_user', '=', 'u.id_user')
            ->leftJoin('clients as cl', 'cl.id_user', '=', 'u.id_user')
            ->where('u.id_user', $this->newContactUserId)
            ->whereIn('u.role', ['STUDENT', 'CLIENT', 'COMPANY'])
            ->where('u.id_user', '<>', $adminId)
            ->first([
                'u.id_user', 'u.full_name', 'u.role', 'u.email',
                's.name as student_name', 's.student_number',
                'co.company_name', 'cl.client_name',
            ]);

        if (! $contact) {
            $this->addError('newContactUserId', 'Kontak tidak tersedia untuk memulai percakapan.');
            return;
        }

        $existing = DB::table('conversation_participants as a')
            ->join('conversation_participants as b', 'b.id_conversation', '=', 'a.id_conversation')
            ->join('conversations as c', 'c.id_conversation', '=', 'a.id_conversation')
            ->where('a.id_user', $adminId)
            ->where('b.id_user', $contact->id_user)
            ->when(Schema::hasColumn('conversations', 'context_type'), fn ($q) => $q->where('c.context_type', 'ADMIN_CHAT'))
            ->value('a.id_conversation');

        if ($existing) {
            $conversationId = (int) $existing;
        } else {
            $role = strtoupper((string) $contact->role);
            $name = match ($role) {
                'STUDENT' => $contact->student_name ?: $contact->full_name,
                'COMPANY' => $contact->company_name ?: $contact->full_name,
                'CLIENT' => $contact->client_name ?: $contact->full_name,
                default => $contact->full_name,
            };
            $organization = match ($role) {
                'STUDENT' => 'Mahasiswa POLAR'.($contact->student_number ? ' • '.$contact->student_number : ''),
                'COMPANY' => $contact->company_name ?: 'Perusahaan POLAR',
                'CLIENT' => $contact->client_name ?: 'Klien POLAR',
                default => 'Pengguna POLAR',
            };
            $conversationId = DB::transaction(function () use ($adminId, $contact, $name, $organization): int {
                $now = now();
                $conversation = ['created_at' => $now, 'updated_at' => $now];
                if (Schema::hasColumn('conversations', 'context_type')) $conversation['context_type'] = 'ADMIN_CHAT';
                if (Schema::hasColumn('conversations', 'context_id')) $conversation['context_id'] = null;
                if (Schema::hasColumn('conversations', 'context_label')) $conversation['context_label'] = 'Percakapan Admin dengan '.$name;
                $id = (int) DB::table('conversations')->insertGetId($conversation);
                $admin = $this->requireAdmin();
                $adminName = (string) ($admin->full_name ?? 'Administrator POLAR');
                $adminInitial = collect(preg_split('/\s+/', trim($adminName)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
                $contactInitial = collect(preg_split('/\s+/', trim((string) $name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');

                DB::table('conversation_participants')->insert([
                    [
                        'id_conversation' => $id, 'id_user' => $adminId, 'participant_type' => 'ADMIN',
                        'display_name' => $adminName, 'organization_name' => 'Administrator POLAR',
                        'avatar_label' => $adminInitial ?: 'AD', 'is_primary_contact' => 1,
                        'created_at' => $now, 'updated_at' => $now,
                    ],
                    [
                        'id_conversation' => $id, 'id_user' => (int) $contact->id_user, 'participant_type' => $contact->role,
                        'display_name' => $name, 'organization_name' => $organization,
                        'avatar_label' => $contactInitial ?: 'PL', 'is_primary_contact' => 0,
                        'created_at' => $now, 'updated_at' => $now,
                    ],
                ]);
                return $id;
            });
        }

        $this->selectedConversation = $conversationId;
        $this->showNewMessage = false;
        $this->newContactUserId = null;
        $this->contactSearch = '';
        $this->resetValidation();
    }

    public function updatedAttachment(): void
    {
        $this->validate([
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,zip'],
        ], [
            'attachment.max' => 'Ukuran lampiran maksimal 10 MB.',
            'attachment.mimes' => 'Format lampiran tidak didukung.',
        ]);
    }

    public function sendMessage(): void
    {
        $this->requireAdmin();
        abort_unless($this->chatTablesAvailable(), 503, 'Tabel percakapan belum tersedia.');
        abort_unless($this->selectedConversation && DB::table('conversations')->where('id_conversation', $this->selectedConversation)->exists(), 404);

        $text = trim($this->draft);
        if ($text === '' && ! $this->attachment) {
            $this->addError('draft', 'Tulis pesan atau lampirkan file terlebih dahulu.');
            return;
        }
        if ($text !== '') $this->validate(['draft' => ['required', 'string', 'max:5000']]);

        $attachmentUrl = null;
        if ($this->attachment) {
            $this->validate(['attachment' => ['file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,zip']]);
            $path = $this->attachment->storePublicly('polar-message-attachments', 'public');
            $attachmentUrl = Storage::disk('public')->url($path);
        }

        DB::transaction(function () use ($text, $attachmentUrl): void {
            $adminId = $this->adminId();
            $now = now();
            DB::table('messages')->insert([
                'id_conversation' => $this->selectedConversation,
                'id_user' => $adminId,
                'message' => $text !== '' ? $text : 'Lampiran',
                'attachment_url' => $attachmentUrl,
                'sent_at' => $now,
                'read_at' => null,
            ]);
            DB::table('conversations')->where('id_conversation', $this->selectedConversation)->update(['updated_at' => $now]);

            if (Schema::hasTable('notifications')) {
                $recipients = DB::table('conversation_participants')
                    ->where('id_conversation', $this->selectedConversation)
                    ->where('id_user', '<>', $adminId)
                    ->pluck('id_user');
                $columns = array_flip(Schema::getColumnListing('notifications'));
                foreach ($recipients as $recipientId) {
                    $notification = array_intersect_key([
                        'id_user' => (int) $recipientId,
                        'title' => 'Balasan Admin POLAR',
                        'message' => 'Anda menerima pesan baru dari Administrator POLAR.',
                        'type' => 'NEW_MESSAGE',
                        'is_read' => 0,
                        'read_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $columns);
                    if (isset($notification['id_user'], $notification['title'], $notification['message'])) {
                        DB::table('notifications')->insert($notification);
                    }
                }
            }
        });

        $this->draft = '';
        $this->attachment = null;
        $this->resetValidation();
    }

    public function render()
    {
        $admin = $this->requireAdmin();
        $adminId = (int) ($admin->id_user ?? $admin->getAuthIdentifier());
        $ready = $this->chatTablesAvailable();
        $conversations = collect();
        $selected = null;
        $messages = collect();
        $availableContacts = collect();
        $unreadTotal = 0;

        if ($ready) {
            $query = $this->conversationQuery();
            $term = trim($this->search);
            if ($term !== '') {
                $query->where(function ($where) use ($term): void {
                    if (Schema::hasColumn('conversations', 'context_label')) {
                        $where->where('c.context_label', 'like', '%'.$term.'%');
                    }
                    $where->orWhere('lm.message', 'like', '%'.$term.'%')
                        ->orWhere('pn.participant_names', 'like', '%'.$term.'%');
                });
            }
            $conversations = $query->limit(100)->get()->map(function ($row) {
                $names = collect(explode(' • ', (string) $row->participant_names))->filter()->values();
                $row->display_name = $names->first() ?: 'Percakapan POLAR';
                $row->initial = collect(preg_split('/\s+/', trim($row->display_name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') ?: 'PL';
                $row->preview = $row->last_message ?: ($row->context_label ?: 'Mulai percakapan');
                $row->time_label = $row->last_message_at ? \Carbon\Carbon::parse($row->last_message_at)->format('H:i') : 'Baru';
                $row->unread_count = (int) $row->unread_count;
                return $row;
            });

            $unreadQuery = DB::table('messages as unread_messages')
                ->where('unread_messages.id_user', '<>', $adminId)
                ->whereNull('unread_messages.read_at');
            if (Schema::hasColumn('conversations', 'context_type')) {
                $unreadQuery->join('conversations as unread_conversations', 'unread_conversations.id_conversation', '=', 'unread_messages.id_conversation')
                    ->where(function ($where): void {
                        $where->whereNull('unread_conversations.context_type')
                            ->orWhere('unread_conversations.context_type', '<>', 'CUSTOMER_SERVICE');
                    });
            }
            $unreadTotal = (int) $unreadQuery->count();

            if ($this->selectedConversation && DB::table('conversations')->where('id_conversation', $this->selectedConversation)->exists()) {
                $selected = $this->conversationQuery()->where('c.id_conversation', $this->selectedConversation)->first();
                if ($selected) {
                    $names = collect(explode(' • ', (string) $selected->participant_names))->filter()->values();
                    $selected->display_name = $names->first() ?: 'Percakapan POLAR';
                    $selected->participant_names = $names->implode(' • ');
                    $selected->initial = collect(preg_split('/\s+/', trim($selected->display_name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') ?: 'PL';
                }
                $messages = DB::table('messages as m')
                    ->join('users as sender', 'sender.id_user', '=', 'm.id_user')
                    ->where('m.id_conversation', $this->selectedConversation)
                    ->orderBy('m.sent_at')->orderBy('m.id_message')
                    ->get(['m.id_message', 'm.id_user', 'm.message', 'm.attachment_url', 'm.sent_at', 'm.read_at', 'sender.full_name as sender_full_name'])
                    ->map(function ($message) use ($adminId): object {
                        $message->is_mine = (int) $message->id_user === $adminId;
                        $message->initial = collect(preg_split('/\s+/', trim((string) $message->sender_full_name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') ?: 'PL';
                        return $message;
                    });
            }

            if ($this->showNewMessage) {
                $contactQuery = DB::table('users as u')
                    ->leftJoin('students as s', 's.id_user', '=', 'u.id_user')
                    ->leftJoin('companies as co', 'co.id_user', '=', 'u.id_user')
                    ->leftJoin('clients as cl', 'cl.id_user', '=', 'u.id_user')
                    ->whereIn('u.role', ['STUDENT', 'CLIENT', 'COMPANY'])
                    ->where('u.id_user', '<>', $adminId);
                $contactTerm = trim($this->contactSearch);
                if ($contactTerm !== '') {
                    $contactQuery->where(function ($where) use ($contactTerm): void {
                        $like = '%'.$contactTerm.'%';
                        $where->where('u.full_name', 'like', $like)
                            ->orWhere('u.email', 'like', $like)
                            ->orWhere('s.name', 'like', $like)
                            ->orWhere('s.student_number', 'like', $like)
                            ->orWhere('co.company_name', 'like', $like)
                            ->orWhere('cl.client_name', 'like', $like);
                    });
                }
                $availableContacts = $contactQuery->orderBy('u.full_name')->limit(60)->get([
                    'u.id_user', 'u.full_name', 'u.email', 'u.role',
                    's.name as student_name', 's.student_number', 'co.company_name', 'cl.client_name',
                ])->map(function ($contact) {
                    $role = strtoupper((string) $contact->role);
                    $contact->label = match ($role) {
                        'STUDENT' => $contact->student_name ?: $contact->full_name,
                        'COMPANY' => $contact->company_name ?: $contact->full_name,
                        'CLIENT' => $contact->client_name ?: $contact->full_name,
                        default => $contact->full_name,
                    };
                    $contact->role_label = match ($role) {
                        'STUDENT' => 'Mahasiswa', 'COMPANY' => 'Perusahaan', 'CLIENT' => 'Klien', default => 'Pengguna',
                    };
                    $contact->organization = match ($role) {
                        'STUDENT' => 'POLAR'.($contact->student_number ? ' • '.$contact->student_number : ''),
                        'COMPANY' => $contact->company_name ?: 'Mitra POLAR',
                        'CLIENT' => $contact->client_name ?: 'Klien POLAR',
                        default => '',
                    };
                    return $contact;
                });
            }
        }

        return view('livewire.admin.messages', [
            'conversations' => $conversations,
            'selected' => $selected,
            'messages' => $messages,
            'availableContacts' => $availableContacts,
            'unreadTotal' => $unreadTotal,
            'tablesAvailable' => $ready,
            'adminName' => (string) ($admin->full_name ?? 'Administrator POLAR'),
        ])->layout('layouts.admin', [
            'activeMenu' => 'chat-pelapor',
            'pageTitle' => 'Chat Pelapor',
            'adminUser' => $admin,
        ]);
    }
}
