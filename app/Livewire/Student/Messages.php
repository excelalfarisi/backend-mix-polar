<?php

namespace App\Livewire\Student;

use App\Support\StakeholderAvatar;
use App\Services\PolarCustomerService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class Messages extends Component
{
    use WithFileUploads;

    public ?int $selectedConversation = null;
    public string $search = '';
    public string $draft = '';
    public string $activeFilter = 'Semua';
    public $attachment = null;
    public bool $showNewMessage = false;
    public ?int $newContactUserId = null;
    public string $contactSearch = '';

    private function currentUserId(): ?int
    {
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'STUDENT', 403);

            return (int) $user->getAuthIdentifier();
        }

        // Fallback hanya untuk development lokal sebelum halaman login POLAR dibuat.
        if (app()->environment('local')) {
            $id = DB::table('users')
                ->where('email', config('polar.demo_student_email', 'demo.student@polar.test'))
                ->where('role', 'STUDENT')
                ->value('id_user');

            return $id ? (int) $id : null;
        }

        return null;
    }

    public function mount(): void
    {
        $userId = $this->currentUserId();
        if (! $userId) {
            return;
        }

        $preferredConversation = session()->pull('polar.student.selected_conversation') ?: request()->query('conversation');
        if ($preferredConversation && $this->participantQuery((int) $preferredConversation, $userId)->exists()) {
            $this->selectedConversation = (int) $preferredConversation;
            $this->markConversationRead($this->selectedConversation, $userId);
        }
    }

    private function participantQuery(int $conversationId, int $userId)
    {
        return DB::table('conversation_participants')
            ->where('id_conversation', $conversationId)
            ->where('id_user', $userId);
    }

    private function assertConversationAccess(int $conversationId, int $userId): void
    {
        abort_unless(
            $this->participantQuery($conversationId, $userId)->exists(),
            403,
            'Kamu tidak memiliki akses ke percakapan ini.'
        );
    }

    private function markConversationRead(int $conversationId, int $userId): void
    {
        $this->assertConversationAccess($conversationId, $userId);

        DB::table('messages')
            ->where('id_conversation', $conversationId)
            ->where('id_user', '<>', $userId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $this->participantQuery($conversationId, $userId)->update([
            'last_read_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function conversationListQuery(int $userId)
    {
        $latestMessage = DB::table('messages as latest')
            ->select('latest.message')
            ->whereColumn('latest.id_conversation', 'c.id_conversation')
            ->orderByDesc('latest.sent_at')
            ->orderByDesc('latest.id_message')
            ->limit(1);

        $latestSentAt = DB::table('messages as latest_time')
            ->select('latest_time.sent_at')
            ->whereColumn('latest_time.id_conversation', 'c.id_conversation')
            ->orderByDesc('latest_time.sent_at')
            ->orderByDesc('latest_time.id_message')
            ->limit(1);

        $unreadCount = DB::table('messages as unread')
            ->selectRaw('COUNT(*)')
            ->whereColumn('unread.id_conversation', 'c.id_conversation')
            ->where('unread.id_user', '<>', $userId)
            ->whereNull('unread.read_at');

        return DB::table('conversations as c')
            ->join('conversation_participants as mine', 'mine.id_conversation', '=', 'c.id_conversation')
            ->join('conversation_participants as other', function ($join) {
                $join->on('other.id_conversation', '=', 'c.id_conversation')
                    ->whereColumn('other.id_user', '<>', 'mine.id_user');
            })
            ->join('users as partner', 'partner.id_user', '=', 'other.id_user')
            ->where('mine.id_user', $userId)
            ->select([
                'c.id_conversation',
                'c.context_type',
                'c.context_id',
                'c.context_label',
                'other.id_user as partner_user_id',
                'other.participant_type',
                'other.display_name',
                'other.organization_name',
                'other.avatar_label',
                'partner.full_name as partner_full_name',
                'partner.role as partner_role',
            ])
            ->selectSub($latestMessage, 'last_message')
            ->selectSub($latestSentAt, 'last_message_at')
            ->selectSub($unreadCount, 'unread_count')
            ->orderByDesc('last_message_at')
            ->orderByDesc('c.updated_at');
    }

    public function selectConversation(int $id): void
    {
        $userId = $this->currentUserId();
        abort_unless($userId, 403);
        $this->assertConversationAccess($id, $userId);

        $this->selectedConversation = $id;
        $this->markConversationRead($id, $userId);
        $this->resetValidation();
    }

    public function backToInbox(): void
    {
        $this->selectedConversation = null;
        $this->draft = '';
        $this->attachment = null;
        $this->resetValidation();
    }

    public function setFilter(string $filter): void
    {
        $allowed = ['Semua', 'Perusahaan', 'Mitra Magang', 'Klien UMKM'];
        if (in_array($filter, $allowed, true)) {
            $this->activeFilter = $filter;
        }
    }

    public function refreshMessages(): void
    {
        $userId = $this->currentUserId();
        if ($userId && $this->selectedConversation) {
            $this->markConversationRead($this->selectedConversation, $userId);
        }
    }

    public function appendEmoji(string $emoji): void
    {
        $allowed = ['🙂', '😊', '👍', '🙏', '🎉', '✅'];
        if (in_array($emoji, $allowed, true)) {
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
        $userId = $this->currentUserId();
        abort_unless($userId, 403);

        if (! $this->selectedConversation) {
            $this->addError('draft', 'Pilih percakapan terlebih dahulu.');
            return;
        }

        $this->assertConversationAccess($this->selectedConversation, $userId);

        $text = trim($this->draft);
        if ($text === '' && ! $this->attachment) {
            $this->addError('draft', 'Tulis pesan atau lampirkan file terlebih dahulu.');
            return;
        }

        if ($text !== '') {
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

        DB::transaction(function () use ($userId, $text, $attachmentUrl) {
            $now = now();
            DB::table('messages')->insert([
                'id_conversation' => $this->selectedConversation,
                'id_user' => $userId,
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
                ->where('id_user', '<>', $userId)
                ->pluck('id_user');

            foreach ($recipients as $recipientId) {
                $recipientRole = strtoupper((string) DB::table('users')->where('id_user', $recipientId)->value('role'));
                $conversationUrl = match ($recipientRole) {
                    'STUDENT' => route('student.messages', ['conversation' => $this->selectedConversation], false),
                    'CLIENT' => route('client.messages', ['conversation' => $this->selectedConversation], false),
                    'COMPANY' => route('company.messages', ['conversation' => $this->selectedConversation], false),
                    default => null,
                };
                $notification = [
                    'id_user' => $recipientId,
                    'title' => 'Pesan baru diterima',
                    'message' => 'Kamu menerima pesan baru melalui ruang percakapan POLAR.',
                    'type' => 'NEW_MESSAGE',
                    'action_url' => $conversationUrl,
                    'is_read' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $notification = array_intersect_key($notification, array_flip(Schema::getColumnListing('notifications')));
                DB::table('notifications')->insert($notification);
            }
        });

        $this->draft = '';
        $this->attachment = null;
        $this->resetValidation();
    }

    public function render()
    {
        $userId = $this->currentUserId();
        $conversations = collect();
        $currentMessages = collect();
        $selected = null;
        $unreadTotal = 0;
        $customerServiceUnread = 0;

        if ($userId) {
            $query = $this->conversationListQuery($userId);
            $query->where(function ($where): void {
                $where->whereNull('c.context_type')->orWhere('c.context_type', '<>', 'CUSTOMER_SERVICE');
            });

            if ($this->activeFilter === 'Perusahaan') {
                $query->whereIn('other.participant_type', ['MITRA_MAGANG', 'REKRUTER', 'RECRUITER']);
            } elseif ($this->activeFilter === 'Mitra Magang') {
                $query->where('other.participant_type', 'MITRA_MAGANG');
            } elseif ($this->activeFilter === 'Klien UMKM') {
                $query->where('other.participant_type', 'KLIEN_UMKM');
            }

            $term = trim($this->search);
            if ($term !== '') {
                $query->where(function ($where) use ($term) {
                    $where->where('other.display_name', 'like', '%'.$term.'%')
                        ->orWhere('other.organization_name', 'like', '%'.$term.'%')
                        ->orWhere('partner.full_name', 'like', '%'.$term.'%');
                });
            }

            $conversations = $query->get()->map(function ($row) {
                $row->display_name = $row->display_name ?: $row->partner_full_name;
                $row->tag = match ($row->participant_type) {
                    'MITRA_MAGANG' => 'MITRA MAGANG',
                    'REKRUTER', 'RECRUITER' => 'REKRUTER',
                    'KLIEN_UMKM' => 'KLIEN UMKM',
                    'REKAN' => 'REKAN',
                    'DOSEN' => 'DOSEN',
                    'SUPPORT' => 'POLAR SUPPORT',
                    default => strtoupper(str_replace('_', ' ', $row->participant_type)),
                };
                $row->initial = $row->avatar_label ?: collect(preg_split('/\s+/', trim($row->display_name)))
                    ->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
                $row->profile_photo_url = StakeholderAvatar::urlForUser($row->partner_user_id ?? null, $row->partner_role ?? null);
                $row->profile_url = StakeholderAvatar::profileUrlForUser($row->partner_user_id ?? null, $row->partner_role ?? null);
                $row->preview = $row->last_message ?: 'Mulai percakapan ini.';
                $row->time_label = $row->last_message_at
                    ? \Carbon\Carbon::parse($row->last_message_at)->format('H:i')
                    : 'Baru';
                $row->unread_count = (int) $row->unread_count;
                return $row;
            })->values();

            $unreadTotal = (int) DB::table('messages as m')
                ->join('conversation_participants as cp', 'cp.id_conversation', '=', 'm.id_conversation')
                ->where('cp.id_user', $userId)
                ->where('m.id_user', '<>', $userId)
                ->whereNull('m.read_at')
                ->count();

            $customerServiceConversationId = DB::table('conversations as c')
                ->join('conversation_participants as cp', 'cp.id_conversation', '=', 'c.id_conversation')
                ->where('c.context_type', 'CUSTOMER_SERVICE')
                ->where('cp.id_user', $userId)
                ->value('c.id_conversation');
            $customerServiceUnread = $customerServiceConversationId
                ? (int) DB::table('messages')->where('id_conversation', $customerServiceConversationId)->where('id_user', '<>', $userId)->whereNull('read_at')->count()
                : 0;

            if ($this->selectedConversation && $this->participantQuery($this->selectedConversation, $userId)->exists()) {
                $selected = $this->conversationListQuery($userId)
                    ->where('c.id_conversation', $this->selectedConversation)
                    ->first();
                if ($selected) {
                    $selected->display_name = ($selected->context_type ?? null) === 'CUSTOMER_SERVICE'
                        ? 'CS POLAR'
                        : ($selected->display_name ?: $selected->partner_full_name);
                    $selected->tag = ($selected->context_type ?? null) === 'CUSTOMER_SERVICE' ? 'CUSTOMER SERVICE' : match ($selected->participant_type) {
                        'MITRA_MAGANG' => 'MITRA MAGANG', 'REKRUTER', 'RECRUITER' => 'REKRUTER',
                        'KLIEN_UMKM' => 'KLIEN UMKM', 'REKAN' => 'REKAN',
                        'DOSEN' => 'DOSEN', 'SUPPORT' => 'CUSTOMER SERVICE',
                        default => strtoupper(str_replace('_', ' ', $selected->participant_type)),
                    };
                    $selected->organization_name = ($selected->context_type ?? null) === 'CUSTOMER_SERVICE'
                        ? 'Customer Service Politeknik Negeri Lampung'
                        : $selected->organization_name;
                    $selected->initial = ($selected->context_type ?? null) === 'CUSTOMER_SERVICE' ? 'CS' : ($selected->avatar_label ?: collect(preg_split('/\\s+/', trim($selected->display_name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode(''));
                    $selected->profile_photo_url = ($selected->context_type ?? null) === 'CUSTOMER_SERVICE' ? null : StakeholderAvatar::urlForUser($selected->partner_user_id ?? null, $selected->partner_role ?? null);
                    $selected->profile_url = ($selected->context_type ?? null) === 'CUSTOMER_SERVICE' ? null : StakeholderAvatar::profileUrlForUser($selected->partner_user_id ?? null, $selected->partner_role ?? null);
                }
                $currentMessages = DB::table('messages as m')
                    ->join('users as sender', 'sender.id_user', '=', 'm.id_user')
                    ->leftJoin('conversation_participants as sender_participant', function ($join) {
                        $join->on('sender_participant.id_conversation', '=', 'm.id_conversation')
                            ->on('sender_participant.id_user', '=', 'm.id_user');
                    })
                    ->where('m.id_conversation', $this->selectedConversation)
                    ->orderBy('m.sent_at')
                    ->orderBy('m.id_message')
                    ->get([
                        'm.id_message',
                        'm.id_user',
                        'm.message',
                        'm.attachment_url',
                        'm.sent_at',
                        'm.read_at',
                        'sender.full_name as sender_full_name',
                        'sender.role as sender_role',
                        'sender_participant.avatar_label as sender_avatar',
                    ])
                    ->map(function ($message) use ($userId) {
                        $message->is_mine = (int) $message->id_user === $userId;
                        $message->sender_label = $message->is_mine ? 'Saya' : $message->sender_full_name;
                        $message->initial = $message->sender_avatar ?: collect(preg_split('/\s+/', trim($message->sender_full_name)))
                            ->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
                        $message->profile_photo_url = StakeholderAvatar::urlForUser($message->id_user, $message->sender_role ?? null);
                        $message->profile_url = StakeholderAvatar::profileUrlForUser($message->id_user, $message->sender_role ?? null);
                        return $message;
                    });
            }
        }

        $availableContacts = collect();
        if ($userId && $this->showNewMessage) {
            $contactQuery = DB::table('users as u')
                ->leftJoin('students as s', 's.id_user', '=', 'u.id_user')
                ->leftJoin('companies as co', 'co.id_user', '=', 'u.id_user')
                ->leftJoin('clients as cl', 'cl.id_user', '=', 'u.id_user')
                ->whereIn('u.role', ['STUDENT', 'COMPANY', 'CLIENT'])
                ->where('u.id_user', '<>', $userId);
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
            $availableContacts = $contactQuery->orderBy('u.full_name')->limit(60)->get([
                'u.id_user', 'u.full_name', 'u.email', 'u.role',
                's.name as student_name', 's.student_number', 'co.company_name', 'cl.client_name',
            ])->map(function ($contact) {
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

        return view('livewire.student.messages', [
            'conversations' => $conversations,
            'selected' => $selected,
            'currentMessages' => $currentMessages,
            'unreadTotal' => $unreadTotal,
            'customerServiceUnread' => $customerServiceUnread,
            'availableContacts' => $availableContacts,
            'hasCurrentUser' => (bool) $userId,
            'currentUserName' => $userId ? (string) DB::table('users')->where('id_user', $userId)->value('full_name') : 'Mahasiswa',
            'currentUserPhotoUrl' => StakeholderAvatar::urlForUser($userId, 'STUDENT'),
            'currentUserProfileUrl' => StakeholderAvatar::profileUrlForUser($userId, 'STUDENT'),
        ])->layout('layouts.student', [
            'activeMenu' => 'messages',
            'pageTitle' => 'Pesan & Diskusi',
        ]);
    }

    public function openCustomerService(): void
    {
        $userId = $this->currentUserId();
        abort_unless($userId, 403);

        try {
            $conversationId = PolarCustomerService::ensureConversationForUser($userId);
        } catch (\RuntimeException $exception) {
            $this->addError('draft', $exception->getMessage());
            return;
        }

        $this->selectedConversation = $conversationId;
        $this->showNewMessage = false;
        $this->search = '';
        $this->markConversationRead($conversationId, $userId);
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
    }

    public function startConversation(?int $contactUserId = null): void
    {
        if ($contactUserId !== null) {
            $this->newContactUserId = $contactUserId;
        }

        $userId = $this->currentUserId();
        abort_unless($userId, 403);
        $this->validate(['newContactUserId' => ['required', 'integer', 'exists:users,id_user']]);

        $contact = DB::table('users as u')
            ->leftJoin('students as s', 's.id_user', '=', 'u.id_user')
            ->leftJoin('companies as co', 'co.id_user', '=', 'u.id_user')
            ->leftJoin('clients as cl', 'cl.id_user', '=', 'u.id_user')
            ->where('u.id_user', $this->newContactUserId)
            ->whereIn('u.role', ['STUDENT', 'COMPANY', 'CLIENT'])
            ->where('u.id_user', '<>', $userId)
            ->first([
                'u.id_user', 'u.full_name', 'u.role',
                's.name as student_name', 's.student_number', 'co.company_name', 'cl.client_name',
            ]);

        if (! $contact) {
            $this->addError('newContactUserId', 'Kontak tidak tersedia untuk memulai percakapan.');
            return;
        }

        $role = strtoupper((string) $contact->role);
        $partnerType = match ($role) {
            'STUDENT' => 'REKAN', 'COMPANY' => 'MITRA_MAGANG', 'CLIENT' => 'KLIEN_UMKM', default => 'SUPPORT',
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

        $existingConversationId = DB::table('conversation_participants as mine')
            ->join('conversation_participants as other', 'other.id_conversation', '=', 'mine.id_conversation')
            ->where('mine.id_user', $userId)
            ->where('other.id_user', $contact->id_user)
            ->value('mine.id_conversation');

        if ($existingConversationId) {
            $conversationId = (int) $existingConversationId;
        } else {
            $conversationId = DB::transaction(function () use ($userId, $contact, $partnerType, $partnerName, $partnerOrganization) {
                $now = now();
                $conversationData = ['created_at' => $now, 'updated_at' => $now];
                if (\Illuminate\Support\Facades\Schema::hasColumn('conversations', 'context_type')) $conversationData['context_type'] = 'STUDENT_CHAT';
                if (\Illuminate\Support\Facades\Schema::hasColumn('conversations', 'context_id')) $conversationData['context_id'] = null;
                if (\Illuminate\Support\Facades\Schema::hasColumn('conversations', 'context_label')) $conversationData['context_label'] = 'Diskusi antar pengguna POLAR';
                $id = DB::table('conversations')->insertGetId($conversationData);
                $currentName = DB::table('users')->where('id_user', $userId)->value('full_name') ?: 'Mahasiswa POLAR';
                $partnerInitial = collect(preg_split('/\s+/', trim((string) $partnerName)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');

                DB::table('conversation_participants')->insert([
                    [
                        'id_conversation' => $id, 'id_user' => $userId, 'participant_type' => 'STUDENT',
                        'display_name' => $currentName, 'organization_name' => 'Mahasiswa POLAR', 'avatar_label' => 'ST',
                        'is_primary_contact' => 0, 'created_at' => $now, 'updated_at' => $now,
                    ],
                    [
                        'id_conversation' => $id, 'id_user' => (int) $contact->id_user, 'participant_type' => $partnerType,
                        'display_name' => $partnerName, 'organization_name' => $partnerOrganization,
                        'avatar_label' => $partnerInitial ?: 'PL', 'is_primary_contact' => 1,
                        'created_at' => $now, 'updated_at' => $now,
                    ],
                ]);
                return (int) $id;
            });
        }

        $this->selectedConversation = $conversationId;
        $this->showNewMessage = false;
        $this->newContactUserId = null;
        $this->contactSearch = '';
        $this->markConversationRead($conversationId, $userId);
    }

}
