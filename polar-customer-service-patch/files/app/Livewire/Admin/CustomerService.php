<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ResolvesAdmin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class CustomerService extends Component
{
    use ResolvesAdmin;
    use WithFileUploads;

    public ?int $selectedConversation = null;
    public string $search = '';
    public string $draft = '';
    public $attachment = null;

    private function chatReady(): bool
    {
        return Schema::hasTable('conversations')
            && Schema::hasTable('conversation_participants')
            && Schema::hasTable('messages')
            && Schema::hasColumn('conversations', 'context_type');
    }

    public function mount(): void
    {
        $this->requireAdmin();
    }

    private function assertCustomerServiceConversation(int $conversationId): void
    {
        abort_unless($this->chatReady(), 503, 'Tabel chat belum tersedia. Import database/polar_messages_support.sql terlebih dahulu.');
        abort_unless(
            DB::table('conversations')->where('id_conversation', $conversationId)->where('context_type', 'CUSTOMER_SERVICE')->exists(),
            404,
            'Percakapan Customer Service tidak ditemukan.'
        );
    }

    private function conversationQuery()
    {
        $latestMessage = DB::table('messages as lm')
            ->select('lm.message')
            ->whereColumn('lm.id_conversation', 'c.id_conversation')
            ->orderByDesc('lm.sent_at')->orderByDesc('lm.id_message')->limit(1);

        $latestAt = DB::table('messages as lt')
            ->select('lt.sent_at')
            ->whereColumn('lt.id_conversation', 'c.id_conversation')
            ->orderByDesc('lt.sent_at')->orderByDesc('lt.id_message')->limit(1);

        $unread = DB::table('messages as um')
            ->join('users as sender', 'sender.id_user', '=', 'um.id_user')
            ->selectRaw('COUNT(*)')
            ->whereColumn('um.id_conversation', 'c.id_conversation')
            ->where('sender.role', '<>', 'ADMIN')
            ->whereNull('um.read_at');

        return DB::table('conversations as c')
            ->join('conversation_participants as cp', 'cp.id_conversation', '=', 'c.id_conversation')
            ->join('users as requester', 'requester.id_user', '=', 'cp.id_user')
            ->where('c.context_type', 'CUSTOMER_SERVICE')
            ->where('requester.role', '<>', 'ADMIN')
            ->select([
                'c.id_conversation', 'c.context_label', 'c.updated_at',
                'cp.id_user as requester_user_id', 'cp.participant_type',
                'cp.display_name as requester_display_name', 'cp.organization_name',
                'requester.full_name as requester_full_name', 'requester.email as requester_email',
                'requester.role as requester_role',
            ])
            ->selectSub($latestMessage, 'last_message')
            ->selectSub($latestAt, 'last_message_at')
            ->selectSub($unread, 'unread_count')
            ->orderByDesc('last_message_at')->orderByDesc('c.updated_at');
    }

    public function selectConversation(int $conversationId): void
    {
        $this->requireAdmin();
        $this->assertCustomerServiceConversation($conversationId);
        $this->selectedConversation = $conversationId;
        $this->markRequesterMessagesRead($conversationId);
        $this->resetValidation();
    }

    public function backToInbox(): void
    {
        $this->selectedConversation = null;
        $this->draft = '';
        $this->attachment = null;
        $this->resetValidation();
    }

    private function markRequesterMessagesRead(int $conversationId): void
    {
        $this->assertCustomerServiceConversation($conversationId);

        DB::table('messages')
            ->where('id_conversation', $conversationId)
            ->whereNull('read_at')
            ->whereExists(function ($query): void {
                $query->selectRaw('1')->from('users as sender')
                    ->whereColumn('sender.id_user', 'messages.id_user')
                    ->where('sender.role', '<>', 'ADMIN');
            })
            ->update(['read_at' => now()]);
    }

    public function refreshInbox(): void
    {
        $this->requireAdmin();
        if ($this->selectedConversation && $this->chatReady()) {
            $this->markRequesterMessagesRead($this->selectedConversation);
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

    public function sendReply(): void
    {
        $admin = $this->requireAdmin();
        $adminId = (int) ($admin->id_user ?? $admin->getAuthIdentifier());
        abort_unless($this->selectedConversation, 422, 'Pilih percakapan Customer Service terlebih dahulu.');
        $this->assertCustomerServiceConversation($this->selectedConversation);

        $text = trim($this->draft);
        if ($text === '' && ! $this->attachment) {
            $this->addError('draft', 'Tulis balasan atau lampirkan file terlebih dahulu.');
            return;
        }

        $this->validate([
            'draft' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,zip'],
        ]);

        $attachmentUrl = null;
        if ($this->attachment) {
            $path = $this->attachment->storePublicly('polar-message-attachments', 'public');
            $attachmentUrl = Storage::disk('public')->url($path);
        }

        DB::transaction(function () use ($adminId, $text, $attachmentUrl): void {
            $now = now();
            DB::table('messages')->insert([
                'id_conversation' => $this->selectedConversation,
                'id_user' => $adminId,
                'message' => $text !== '' ? $text : 'Lampiran',
                'attachment_url' => $attachmentUrl,
                'sent_at' => $now,
                'read_at' => null,
            ]);

            DB::table('conversations')->where('id_conversation', $this->selectedConversation)
                ->update(['updated_at' => $now]);

            if (Schema::hasTable('notifications')) {
                $requesters = DB::table('conversation_participants as cp')
                    ->join('users as u', 'u.id_user', '=', 'cp.id_user')
                    ->where('cp.id_conversation', $this->selectedConversation)
                    ->where('u.role', '<>', 'ADMIN')
                    ->pluck('cp.id_user');

                $notificationColumns = array_flip(Schema::getColumnListing('notifications'));
                foreach ($requesters as $requesterId) {
                    $notification = array_intersect_key([
                        'id_user' => (int) $requesterId,
                        'title' => 'Balasan Customer Service POLAR',
                        'message' => 'Tim Customer Service POLAR telah membalas pesan kamu.',
                        'type' => 'CUSTOMER_SERVICE_REPLY',
                        'is_read' => 0,
                        'read_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $notificationColumns);

                    if (isset($notification['id_user'], $notification['title'], $notification['message'])) {
                        DB::table('notifications')->insert($notification);
                    }
                }
            }
        });

        $this->draft = '';
        $this->attachment = null;
        $this->resetValidation();
        $this->markRequesterMessagesRead($this->selectedConversation);
    }

    public function render()
    {
        $admin = $this->requireAdmin();
        $conversations = collect();
        $thread = collect();
        $selected = null;
        $unreadTotal = 0;
        $ready = $this->chatReady();

        if ($ready) {
            $query = $this->conversationQuery();
            $term = trim($this->search);
            if ($term !== '') {
                $query->where(function ($where) use ($term): void {
                    $like = '%'.$term.'%';
                    $where->where('requester.full_name', 'like', $like)
                        ->orWhere('requester.email', 'like', $like)
                        ->orWhere('cp.display_name', 'like', $like)
                        ->orWhere('cp.organization_name', 'like', $like)
                        ->orWhereExists(function ($messageQuery) use ($like): void {
                            $messageQuery->selectRaw('1')->from('messages as sm')
                                ->whereColumn('sm.id_conversation', 'c.id_conversation')
                                ->where('sm.message', 'like', $like);
                        });
                });
            }
            $conversations = $query->limit(200)->get()->map(function ($row): object {
                $row->display_name = $row->requester_display_name ?: $row->requester_full_name ?: 'Pengguna POLAR';
                $row->role_label = match (strtoupper((string) $row->requester_role)) {
                    'STUDENT' => 'MAHASISWA', 'CLIENT' => 'KLIEN', 'COMPANY' => 'PERUSAHAAN', default => 'PENGGUNA',
                };
                $row->initial = collect(preg_split('/\s+/', trim($row->display_name)))
                    ->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') ?: 'PL';
                $row->preview = $row->last_message ?: 'Belum ada pesan. Menunggu pesan pertama.';
                $row->time_label = $row->last_message_at ? \Carbon\Carbon::parse($row->last_message_at)->format('H:i') : 'Baru';
                $row->unread_count = (int) $row->unread_count;
                return $row;
            });

            $unreadTotal = (int) DB::table('messages as m')
                ->join('conversations as c', 'c.id_conversation', '=', 'm.id_conversation')
                ->join('users as sender', 'sender.id_user', '=', 'm.id_user')
                ->where('c.context_type', 'CUSTOMER_SERVICE')
                ->where('sender.role', '<>', 'ADMIN')
                ->whereNull('m.read_at')
                ->count();

            if ($this->selectedConversation) {
                $this->assertCustomerServiceConversation($this->selectedConversation);
                $selected = $conversations->firstWhere('id_conversation', $this->selectedConversation);
                if (! $selected) {
                    $selected = $this->conversationQuery()->where('c.id_conversation', $this->selectedConversation)->first();
                    if ($selected) {
                        $selected->display_name = $selected->requester_display_name ?: $selected->requester_full_name;
                        $selected->role_label = strtoupper((string) $selected->requester_role);
                        $selected->initial = 'PL';
                    }
                }

                $thread = DB::table('messages as m')
                    ->join('users as sender', 'sender.id_user', '=', 'm.id_user')
                    ->where('m.id_conversation', $this->selectedConversation)
                    ->orderBy('m.sent_at')->orderBy('m.id_message')
                    ->get([
                        'm.id_message', 'm.id_user', 'm.message', 'm.attachment_url', 'm.sent_at', 'm.read_at',
                        'sender.full_name as sender_name', 'sender.role as sender_role',
                    ])
                    ->map(function ($message) use ($admin): object {
                        $adminId = (int) ($admin->id_user ?? $admin->getAuthIdentifier());
                        $message->is_mine = (int) $message->id_user === $adminId;
                        $message->is_admin = strtoupper((string) $message->sender_role) === 'ADMIN';
                        $message->initial = collect(preg_split('/\s+/', trim((string) $message->sender_name)))
                            ->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') ?: 'PL';
                        return $message;
                    });
            }
        }

        return view('livewire.admin.customer-service', compact('conversations', 'selected', 'thread', 'unreadTotal', 'ready'))
            ->layout('layouts.admin', [
                'activeMenu' => 'customer-service',
                'pageTitle' => 'Customer Service POLAR',
                'adminUser' => $admin,
            ]);
    }
}
