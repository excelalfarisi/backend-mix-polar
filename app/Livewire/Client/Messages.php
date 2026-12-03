<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\ResolvesClient;
use App\Services\PolarCustomerService;
use App\Support\StakeholderAvatar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class Messages extends Component
{
    use ResolvesClient, WithFileUploads;

    public ?int $selectedConversation = null;
    public string $search = '';
    public string $draft = '';
    public string $filter = 'all';
    public $attachment = null;
    public bool $showNewMessage = false;
    public bool $showEmojiPicker = false;
    public bool $showAttachmentsOnly = false;
    public ?int $newContactUserId = null;
    public string $contactSearch = '';

    private function chatAvailable(): bool
    {
        return Schema::hasTable('conversations')
            && Schema::hasTable('conversation_participants')
            && Schema::hasTable('messages');
    }

    private function participantQuery(int $conversationId, int $userId)
    {
        return DB::table('conversation_participants')
            ->where('id_conversation', $conversationId)
            ->where('id_user', $userId);
    }

    private function assertAccess(int $conversationId, int $userId): void
    {
        abort_unless(
            $this->participantQuery($conversationId, $userId)->exists(),
            403,
            'Percakapan ini bukan milik akun klien.'
        );
    }

    /** Build a single inbox row for each one-to-one conversation. */
    private function conversationQuery(int $userId)
    {
        $latest = DB::table('messages as m')
            ->select('m.message')
            ->whereColumn('m.id_conversation', 'c.id_conversation')
            ->orderByDesc('m.sent_at')
            ->orderByDesc('m.id_message')
            ->limit(1);

        $latestAt = DB::table('messages as mt')
            ->select('mt.sent_at')
            ->whereColumn('mt.id_conversation', 'c.id_conversation')
            ->orderByDesc('mt.sent_at')
            ->orderByDesc('mt.id_message')
            ->limit(1);

        $unread = DB::table('messages as mu')
            ->selectRaw('COUNT(*)')
            ->whereColumn('mu.id_conversation', 'c.id_conversation')
            ->where('mu.id_user', '<>', $userId)
            ->whereNull('mu.read_at');

        return DB::table('conversations as c')
            ->join('conversation_participants as mine', 'mine.id_conversation', '=', 'c.id_conversation')
            ->join('conversation_participants as other', function ($join): void {
                $join->on('other.id_conversation', '=', 'c.id_conversation')
                    ->whereColumn('other.id_user', '<>', 'mine.id_user');
            })
            ->join('users as partner', 'partner.id_user', '=', 'other.id_user')
            ->where('mine.id_user', $userId)
            ->select([
                'c.id_conversation',
                'other.id_user as partner_user_id',
                'other.participant_type',
                'other.display_name',
                'other.organization_name',
                'other.avatar_label',
                'partner.full_name as partner_full_name',
                'partner.role as partner_role',
            ])
            ->addSelect(Schema::hasColumn('conversations', 'context_type')
                ? 'c.context_type'
                : DB::raw('NULL as context_type'))
            ->addSelect(Schema::hasColumn('conversations', 'context_label')
                ? 'c.context_label'
                : DB::raw('NULL as context_label'))
            ->selectSub($latest, 'last_message')
            ->selectSub($latestAt, 'last_message_at')
            ->selectSub($unread, 'unread_count')
            ->orderByDesc('last_message_at')
            ->orderByDesc('c.updated_at');
    }

    private function decorateConversations($rows)
    {
        return $rows->map(function ($row) {
            if (($row->context_type ?? null) === 'CUSTOMER_SERVICE') {
                $row->display_name = 'CS POLAR';
                $row->organization_name = 'Customer Service Politeknik Negeri Lampung';
                $row->tag = 'CUSTOMER SERVICE';
                $row->initial = 'CS';
                $row->preview = $row->last_message ?: 'Chat langsung dengan Admin POLAR.';
                $row->unread_count = (int) $row->unread_count;
                return $row;
            }
            $row->display_name = $row->display_name ?: $row->partner_full_name ?: 'Kontak POLAR';
            $row->organization_name = $row->organization_name ?: 'Pengguna POLAR';
            $type = strtoupper((string) $row->participant_type);
            $row->tag = match ($type) {
                'MITRA_MAGANG' => 'MITRA MAGANG',
                'REKRUTER', 'RECRUITER', 'COMPANY' => 'PERUSAHAAN',
                'KLIEN_UMKM', 'CLIENT' => 'KLIEN UMKM',
                'DOSEN', 'LECTURER', 'SUPERVISOR' => 'DOSEN',
                'SUPPORT' => 'POLAR SUPPORT',
                'REKAN', 'STUDENT' => $type === 'REKAN' ? 'REKAN' : 'MAHASISWA',
                default => $type !== '' ? str_replace('_', ' ', $type) : strtoupper((string) $row->partner_role),
            };
            $row->initial = $row->avatar_label ?: collect(preg_split('/\s+/', trim($row->display_name)))
                ->filter()
                ->take(2)
                ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                ->implode('');
            $row->profile_photo_url = StakeholderAvatar::urlForUser($row->partner_user_id ?? null, $row->partner_role ?? null);
            $row->profile_url = StakeholderAvatar::profileUrlForUser($row->partner_user_id ?? null, $row->partner_role ?? null);
            return $row;
        });
    }

    public function mount(): void
    {
        $client = $this->clientContext();
        if (! $client || ! $this->chatAvailable()) {
            return;
        }

        $preferred = session()->pull('polar.client.selected_conversation') ?: request()->query('conversation');
        if ($preferred && $this->participantQuery((int) $preferred, $client['user_id'])->exists()) {
            $this->selectedConversation = (int) $preferred;
        }

        if ($this->selectedConversation) {
            $this->markRead($this->selectedConversation, $client['user_id']);
        }
    }

    private function markRead(int $conversationId, int $userId): void
    {
        $this->assertAccess($conversationId, $userId);
        DB::table('messages')
            ->where('id_conversation', $conversationId)
            ->where('id_user', '<>', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $this->participantQuery($conversationId, $userId)
            ->update(['last_read_at' => now(), 'updated_at' => now()]);
    }

    public function refreshChat(): void
    {
        $client = $this->clientContext();
        if ($client && $this->selectedConversation && $this->chatAvailable()) {
            $this->markRead($this->selectedConversation, $client['user_id']);
        }
    }

    public function selectConversation(int $id): void
    {
        $client = $this->clientContext();
        abort_unless($client, 403);
        $this->assertAccess($id, $client['user_id']);
        $this->selectedConversation = $id;
        $this->showAttachmentsOnly = false;
        $this->markRead($id, $client['user_id']);
    }

    public function backToInbox(): void
    {
        $this->selectedConversation = null;
    }

    public function setFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'companies', 'internships', 'clients', 'lecturers'], true)) {
            $this->filter = $filter;
        }
    }

    public function toggleAttachments(): void
    {
        $this->showAttachmentsOnly = ! $this->showAttachmentsOnly;
    }

    public function appendEmoji(string $emoji): void
    {
        if (! in_array($emoji, ['😊', '👍', '🙏', '🎉', '🙂'], true)) {
            return;
        }
        $this->draft .= $emoji;
        $this->showEmojiPicker = false;
    }

    public function updatedAttachment(): void
    {
        $this->validate([
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,zip'],
        ]);
    }

    public function removeAttachment(): void
    {
        $this->attachment = null;
        $this->resetValidation('attachment');
    }

    public function sendMessage(): void
    {
        $client = $this->clientContext();
        abort_unless($client, 403);
        abort_unless($this->chatAvailable(), 503, 'Tabel percakapan belum tersedia.');

        if (! $this->selectedConversation) {
            $this->addError('draft', 'Pilih percakapan terlebih dahulu.');
            return;
        }

        $this->assertAccess($this->selectedConversation, $client['user_id']);
        $text = trim($this->draft);

        if ($text === '' && ! $this->attachment) {
            $this->addError('draft', 'Tulis pesan atau lampirkan file.');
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

        DB::transaction(function () use ($client, $text, $attachmentUrl): void {
            $now = now();
            DB::table('messages')->insert([
                'id_conversation' => $this->selectedConversation,
                'id_user' => $client['user_id'],
                'message' => $text !== '' ? $text : 'Lampiran',
                'attachment_url' => $attachmentUrl,
                'sent_at' => $now,
                'read_at' => null,
            ]);

            DB::table('conversations')
                ->where('id_conversation', $this->selectedConversation)
                ->update(['updated_at' => $now]);

            $recipients = DB::table('conversation_participants')
                ->where('id_conversation', $this->selectedConversation)
                ->where('id_user', '<>', $client['user_id'])
                ->pluck('id_user');

            foreach ($recipients as $recipient) {
                $recipientRole = strtoupper((string) DB::table('users')->where('id_user', $recipient)->value('role'));
                $conversationUrl = match ($recipientRole) {
                    'STUDENT' => route('student.messages', ['conversation' => $this->selectedConversation], false),
                    'CLIENT' => route('client.messages', ['conversation' => $this->selectedConversation], false),
                    'COMPANY' => route('company.messages', ['conversation' => $this->selectedConversation], false),
                    default => null,
                };
                $this->clientNotification(
                    (int) $recipient,
                    'Pesan baru dari klien',
                    'Kamu menerima pesan baru melalui ruang percakapan POLAR.',
                    'NEW_MESSAGE',
                    $conversationUrl
                );
            }
        });

        $this->draft = '';
        $this->attachment = null;
        $this->showEmojiPicker = false;
        $this->resetValidation();
    }

    public function openCustomerService(): void
    {
        $client = $this->clientContext();
        abort_unless($client, 403);
        abort_unless($this->chatAvailable(), 503, 'Tabel percakapan belum tersedia.');

        try {
            $conversationId = PolarCustomerService::ensureConversationForUser((int) $client['user_id']);
        } catch (\RuntimeException $exception) {
            $this->addError('draft', $exception->getMessage());
            return;
        }

        $this->selectedConversation = $conversationId;
        $this->filter = 'all';
        $this->search = '';
        $this->showNewMessage = false;
        $this->markRead($conversationId, (int) $client['user_id']);
        $this->resetValidation();
    }

    public function openNewMessage(): void
    {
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
        if ($contactUserId !== null) {
            $this->newContactUserId = $contactUserId;
        }

        $client = $this->clientContext();
        abort_unless($client, 403);
        abort_unless($this->chatAvailable(), 503, 'Tabel percakapan belum tersedia.');

        $this->validate([
            'newContactUserId' => ['required', 'integer', 'exists:users,id_user'],
        ]);

        $contact = DB::table('users as u')
            ->leftJoin('students as s', 's.id_user', '=', 'u.id_user')
            ->leftJoin('companies as co', 'co.id_user', '=', 'u.id_user')
            ->leftJoin('clients as cl', 'cl.id_user', '=', 'u.id_user')
            ->where('u.id_user', $this->newContactUserId)
            ->whereIn('u.role', ['STUDENT', 'COMPANY', 'CLIENT'])
            ->where('u.id_user', '<>', $client['user_id'])
            ->first([
                'u.id_user', 'u.full_name', 'u.email', 'u.role',
                's.name as student_name', 's.student_number',
                'co.company_name', 'cl.client_name',
            ]);

        if (! $contact) {
            $this->addError('newContactUserId', 'Kontak tidak tersedia atau tidak dapat dihubungi.');
            return;
        }

        $role = strtoupper((string) $contact->role);
        $partnerType = match ($role) {
            'STUDENT' => 'STUDENT',
            'COMPANY' => 'MITRA_MAGANG',
            'CLIENT' => 'KLIEN_UMKM',
            default => 'SUPPORT',
        };
        $partnerName = match ($role) {
            'STUDENT' => $contact->student_name ?: $contact->full_name,
            'COMPANY' => $contact->company_name ?: $contact->full_name,
            'CLIENT' => $contact->client_name ?: $contact->full_name,
            default => $contact->full_name,
        };
        $partnerOrganization = match ($role) {
            'STUDENT' => 'Mahasiswa POLAR'.($contact->student_number ? ' • '.$contact->student_number : ''),
            'COMPANY' => $contact->company_name ?: 'Perusahaan POLAR',
            'CLIENT' => $contact->client_name ?: 'Klien POLAR',
            default => 'Pengguna POLAR',
        };
        $existing = DB::table('conversation_participants as a')
            ->join('conversation_participants as b', 'b.id_conversation', '=', 'a.id_conversation')
            ->where('a.id_user', $client['user_id'])
            ->where('b.id_user', $contact->id_user)
            ->value('a.id_conversation');

        if ($existing) {
            $id = (int) $existing;
        } else {
            $id = DB::transaction(function () use ($client, $contact, $partnerType, $partnerName, $partnerOrganization): int {
                $now = now();
                $conversationData = ['created_at' => $now, 'updated_at' => $now];
                if (Schema::hasColumn('conversations', 'context_type')) $conversationData['context_type'] = 'CLIENT_CHAT';
                if (Schema::hasColumn('conversations', 'context_id')) $conversationData['context_id'] = null;
                if (Schema::hasColumn('conversations', 'context_label')) $conversationData['context_label'] = 'Diskusi klien dengan '.strtolower($partnerType === 'STUDENT' ? 'mahasiswa' : ($partnerType === 'MITRA_MAGANG' ? 'perusahaan' : 'klien'));
                $conversationId = (int) DB::table('conversations')->insertGetId($conversationData);
                $partnerInitial = collect(preg_split('/\s+/', trim((string) $partnerName)))
                    ->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');

                DB::table('conversation_participants')->insert([
                    [
                        'id_conversation' => $conversationId,
                        'id_user' => $client['user_id'],
                        'participant_type' => 'KLIEN_UMKM',
                        'display_name' => $client['pic_name'],
                        'organization_name' => $client['name'],
                        'avatar_label' => 'CL',
                        'is_primary_contact' => 1,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                    [
                        'id_conversation' => $conversationId,
                        'id_user' => (int) $contact->id_user,
                        'participant_type' => $partnerType,
                        'display_name' => $partnerName,
                        'organization_name' => $partnerOrganization,
                        'avatar_label' => $partnerInitial ?: 'PL',
                        'is_primary_contact' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ],
                ]);
                return $conversationId;
            });
        }

        $this->selectedConversation = $id;
        $this->showNewMessage = false;
        $this->newContactUserId = null;
        $this->contactSearch = '';
        $this->filter = 'all';
        $this->markRead($id, $client['user_id']);
        $this->resetValidation();
    }

    public function render()
    {
        $client = $this->clientContext();
        $conversations = collect();
        $thread = collect();
        $selected = null;
        $contacts = collect();
        $unreadTotal = 0;
        $customerServiceUnread = 0;
        $filterCounts = ['all' => 0, 'companies' => 0, 'internships' => 0, 'clients' => 0, 'lecturers' => 0];

        if ($client && $this->chatAvailable()) {
            $allRows = $this->decorateConversations($this->conversationQuery($client['user_id'])->get());
            $unreadTotal = (int) $allRows->sum(fn ($row) => (int) $row->unread_count);
            $customerServiceRow = $allRows->first(fn ($row) => ($row->context_type ?? null) === 'CUSTOMER_SERVICE');
            $customerServiceUnread = (int) ($customerServiceRow->unread_count ?? 0);
            $regularRows = $allRows->reject(fn ($row) => ($row->context_type ?? null) === 'CUSTOMER_SERVICE')->values();
            $filterCounts['all'] = $regularRows->count();
            $filterCounts['companies'] = $regularRows->filter(fn ($row) => in_array($row->participant_type, ['REKRUTER', 'RECRUITER', 'COMPANY'], true))->count();
            $filterCounts['internships'] = $regularRows->where('participant_type', 'MITRA_MAGANG')->count();
            $filterCounts['clients'] = $regularRows->filter(fn ($row) => in_array($row->participant_type, ['KLIEN_UMKM', 'CLIENT'], true))->count();
            $filterCounts['lecturers'] = $regularRows->filter(fn ($row) => in_array($row->participant_type, ['DOSEN', 'LECTURER', 'SUPERVISOR'], true))->count();

            $conversations = $regularRows->filter(function ($row): bool {
                return match ($this->filter) {
                    'companies' => in_array($row->participant_type, ['REKRUTER', 'RECRUITER', 'COMPANY'], true),
                    'internships' => $row->participant_type === 'MITRA_MAGANG',
                    'clients' => in_array($row->participant_type, ['KLIEN_UMKM', 'CLIENT'], true),
                    'lecturers' => in_array($row->participant_type, ['DOSEN', 'LECTURER', 'SUPERVISOR'], true),
                    default => true,
                };
            });

            if ($this->search !== '') {
                $term = mb_strtolower(trim($this->search));
                $conversations = $conversations->filter(function ($row) use ($term): bool {
                    return str_contains(mb_strtolower($row->display_name), $term)
                        || str_contains(mb_strtolower($row->organization_name), $term)
                        || str_contains(mb_strtolower((string) $row->context_label), $term)
                        || str_contains(mb_strtolower((string) $row->last_message), $term);
                });
            }

            if ($this->selectedConversation) {
                $selected = $allRows->firstWhere('id_conversation', $this->selectedConversation);
                if ($selected) {
                    $threadQuery = DB::table('messages as m')
                        ->join('users as u', 'u.id_user', '=', 'm.id_user')
                        ->where('m.id_conversation', $this->selectedConversation)
                        ->orderBy('m.sent_at')
                        ->orderBy('m.id_message');
                    if ($this->showAttachmentsOnly) {
                        $threadQuery->whereNotNull('m.attachment_url');
                    }
                    $thread = $threadQuery->get([
                        'm.id_message', 'm.id_user', 'm.message', 'm.attachment_url',
                        'm.sent_at', 'm.read_at', 'u.full_name', 'u.role as sender_role',
                    ])->map(function ($message): object {
                        $message->initial = collect(preg_split('/\s+/', trim((string) $message->full_name)))
                            ->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
                        $message->profile_photo_url = StakeholderAvatar::urlForUser($message->id_user, $message->sender_role ?? null);
                        $message->profile_url = StakeholderAvatar::profileUrlForUser($message->id_user, $message->sender_role ?? null);
                        return $message;
                    });
                }
            }

            $contactQuery = DB::table('users as u')
                ->leftJoin('students as s', 's.id_user', '=', 'u.id_user')
                ->leftJoin('companies as co', 'co.id_user', '=', 'u.id_user')
                ->leftJoin('clients as cl', 'cl.id_user', '=', 'u.id_user')
                ->whereIn('u.role', ['STUDENT', 'COMPANY', 'CLIENT'])
                ->where('u.id_user', '<>', $client['user_id']);

            $contactTerm = trim($this->contactSearch);
            if ($contactTerm !== '') {
                $contactQuery->where(function ($query) use ($contactTerm): void {
                    $like = '%'.$contactTerm.'%';
                    $query->where('u.full_name', 'like', $like)
                        ->orWhere('u.email', 'like', $like)
                        ->orWhere('s.name', 'like', $like)
                        ->orWhere('s.student_number', 'like', $like)
                        ->orWhere('co.company_name', 'like', $like)
                        ->orWhere('cl.client_name', 'like', $like);
                });
            }

            $contacts = $contactQuery
                ->orderBy('u.full_name')
                ->limit(60)
                ->get(['u.id_user', 'u.full_name', 'u.email', 'u.role', 's.name as student_name', 's.student_number', 'co.company_name', 'cl.client_name'])
                ->map(function ($contact) {
                    $contact->label = match ($contact->role) {
                        'STUDENT' => $contact->student_name ?: $contact->full_name,
                        'COMPANY' => $contact->company_name ?: $contact->full_name,
                        'CLIENT' => $contact->client_name ?: $contact->full_name,
                        default => $contact->full_name,
                    };
                    $contact->role_label = match ($contact->role) {
                        'STUDENT' => 'Mahasiswa', 'COMPANY' => 'Perusahaan', 'CLIENT' => 'Klien', default => 'Pengguna',
                    };
                    $contact->organization = match ($contact->role) {
                        'STUDENT' => 'POLAR'.($contact->student_number ? ' • '.$contact->student_number : ''),
                        'COMPANY' => $contact->company_name ?: 'Mitra POLAR',
                        'CLIENT' => $contact->client_name ?: 'Klien POLAR',
                        default => '',
                    };
                    $contact->profile_photo_url = StakeholderAvatar::urlForUser($contact->id_user, $contact->role);
                    $contact->profile_url = StakeholderAvatar::profileUrlForUser($contact->id_user, $contact->role);
                    return $contact;
                });
        }

        $chatReady = $this->chatAvailable();
        return view('livewire.client.messages', compact(
            'client', 'conversations', 'thread', 'selected', 'contacts', 'chatReady',
            'unreadTotal', 'filterCounts', 'customerServiceUnread'
        ))->layout('layouts.client', [
            'activeMenu' => 'messages',
            'pageTitle' => 'Pesan & Diskusi',
            'clientData' => $client ?? [],
        ]);
    }
}
