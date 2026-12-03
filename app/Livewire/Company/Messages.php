<?php

namespace App\Livewire\Company;

use App\Services\PolarCustomerService;
use App\Support\StakeholderAvatar;
use App\Support\CompanyAccountPhoto;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class Messages extends Component
{
    use WithFileUploads;

    public ?int $selectedConversation = null;
    public string $search = '';
    public string $draft = '';
    public string $chatFilter = 'all';
    public $attachment = null;
    public bool $showNewMessage = false;
    public ?int $newContactUserId = null;
    public string $contactSearch = '';

    private function currentCompanyUserId(): ?int
    {
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'COMPANY', 403, 'Halaman chat ini hanya untuk akun perusahaan.');

            return (int) ($user->id_user ?? $user->getAuthIdentifier());
        }

        if (app()->environment('local')) {
            $id = DB::table('users')
                ->where('email', config('polar.demo_company_email', 'demo.company.telkom@polar.test'))
                ->where('role', 'COMPANY')
                ->value('id_user');

            return $id ? (int) $id : null;
        }

        return null;
    }

    private function companyData(?int $userId): array
    {
        if (! $userId || ! Schema::hasTable('companies')) {
            return [];
        }

        $query = DB::table('companies as c')
            ->join('users as u', 'u.id_user', '=', 'c.id_user')
            ->where('c.id_user', $userId);

        $company = $query->first([
            'c.id_company', 'c.company_name', 'c.address', 'c.logo',
            'u.full_name as pic_name', 'u.email as pic_email',
        ]);

        if (! $company) {
            return [];
        }

        $accountPhoto = Schema::hasTable('company_account_profiles')
            ? DB::table('company_account_profiles')->where('id_company', $company->id_company)->where('id_user', $userId)->value('profile_photo')
            : null;

        return [
            'id' => (int) $company->id_company,
            'user_id' => $userId,
            'pic_photo_url' => CompanyAccountPhoto::url($accountPhoto, $company->id_company, $userId),
            'name' => (string) $company->company_name,
            'address' => (string) ($company->address ?? ''),
            'logo' => $company->logo,
            'pic_name' => (string) ($company->pic_name ?: 'PIC Perusahaan'),
            'pic_email' => (string) ($company->pic_email ?? ''),
            'verified' => false,
            'verification_status' => 'Mitra POLAR',
        ];
    }

    private function participantQuery(int $conversationId, int $userId)
    {
        return DB::table('conversation_participants')
            ->where('id_conversation', $conversationId)
            ->where('id_user', $userId);
    }

    private function chatTablesAvailable(): bool
    {
        return Schema::hasTable('conversations')
            && Schema::hasTable('conversation_participants')
            && Schema::hasTable('messages');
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

    public function mount(): void
    {
        $userId = $this->currentCompanyUserId();
        if (! $userId || ! $this->chatTablesAvailable()) {
            return;
        }

        $preferredConversation = session()->pull('polar.company.selected_conversation') ?: request()->query('conversation');
        if ($preferredConversation && $this->participantQuery((int) $preferredConversation, $userId)->exists()) {
            $this->selectedConversation = (int) $preferredConversation;
        }

        if ($this->selectedConversation) {
            $this->markConversationRead($this->selectedConversation, $userId);
        }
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
            ->when(Schema::hasColumn('conversations', 'context_type'), fn ($query) => $query->addSelect('c.context_type'), fn ($query) => $query->addSelect(DB::raw('NULL as context_type')))
            ->when(Schema::hasColumn('conversations', 'context_label'), fn ($query) => $query->addSelect('c.context_label'), fn ($query) => $query->addSelect(DB::raw('NULL as context_label')))
            ->orderByDesc('last_message_at')
            ->orderByDesc('c.updated_at');
    }

    private function decorateConversation(object $row): object
    {
        if (($row->context_type ?? null) === 'CUSTOMER_SERVICE') {
            $row->display_name = 'CS POLAR';
            $row->organization_name = 'Customer Service Politeknik Negeri Lampung';
            $row->tag = 'CUSTOMER SERVICE';
            $row->initial = 'CS';
            $row->preview = $row->last_message ?: 'Chat langsung dengan Admin POLAR.';
            $row->unread_count = (int) $row->unread_count;
            return $row;
        }
        $row->display_name = $row->display_name ?: $row->partner_full_name;
        $row->tag = match ($row->participant_type) {
            'STUDENT' => 'MAHASISWA POLINELA',
            'MITRA_MAGANG' => 'MITRA PERUSAHAAN',
            'REKRUTER', 'RECRUITER' => 'REKRUTER',
            'KLIEN_UMKM', 'CLIENT' => 'KLIEN UMKM',
            'COMPANY' => 'PERUSAHAAN',
            'DOSEN' => 'DOSEN',
            'SUPPORT' => 'POLAR SUPPORT',
            default => strtoupper(str_replace('_', ' ', (string) $row->participant_type)),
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
    }

    public function openCustomerService(): void
    {
        $userId = $this->currentCompanyUserId();
        abort_unless($userId, 403);
        abort_unless($this->chatTablesAvailable(), 503, 'Tabel percakapan belum tersedia.');

        try {
            $conversationId = PolarCustomerService::ensureConversationForUser($userId);
        } catch (\RuntimeException $exception) {
            $this->addError('draft', $exception->getMessage());
            return;
        }

        $this->selectedConversation = $conversationId;
        $this->chatFilter = 'all';
        $this->search = '';
        $this->showNewMessage = false;
        $this->markConversationRead($conversationId, $userId);
        $this->resetValidation();
    }

    public function selectConversation(int $id): void
    {
        $userId = $this->currentCompanyUserId();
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

    public function setChatFilter(string $filter): void
    {
        abort_unless(in_array($filter, ['all', 'unread', 'students'], true), 422);
        $this->chatFilter = $filter;
    }

    /** Refreshes the complete inbox and current thread on the 2-second Livewire poll. */
    public function refreshChat(): void
    {
        $userId = $this->currentCompanyUserId();
        if ($userId && $this->selectedConversation && $this->chatTablesAvailable()) {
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
        $userId = $this->currentCompanyUserId();
        abort_unless($userId, 403);
        abort_unless($this->chatTablesAvailable(), 503, 'Tabel percakapan belum tersedia. Import database/polar_messages_support.sql terlebih dahulu.');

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

        DB::transaction(function () use ($userId, $text, $attachmentUrl): void {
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

            if (Schema::hasTable('notifications')) {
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
                        'title' => 'Pesan baru dari perusahaan',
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
            }
        });

        $this->draft = '';
        $this->attachment = null;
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

        $userId = $this->currentCompanyUserId();
        abort_unless($userId, 403);
        abort_unless($this->chatTablesAvailable(), 503, 'Tabel percakapan belum tersedia. Import database/polar_messages_support.sql terlebih dahulu.');

        $this->validate([
            'newContactUserId' => ['required', 'integer', 'exists:users,id_user'],
        ], [
            'newContactUserId.required' => 'Pilih kontak terlebih dahulu.',
        ]);

        $contact = DB::table('users as u')
            ->leftJoin('students as s', 's.id_user', '=', 'u.id_user')
            ->leftJoin('companies as co', 'co.id_user', '=', 'u.id_user')
            ->leftJoin('clients as cl', 'cl.id_user', '=', 'u.id_user')
            ->where('u.id_user', $this->newContactUserId)
            ->whereIn('u.role', ['STUDENT', 'COMPANY', 'CLIENT'])
            ->where('u.id_user', '<>', $userId)
            ->first([
                'u.id_user', 'u.full_name', 'u.email', 'u.role',
                's.name as student_name', 's.student_number',
                'co.company_name', 'cl.client_name',
            ]);

        if (! $contact) {
            $this->addError('newContactUserId', 'Kontak tidak tersedia untuk memulai percakapan.');
            return;
        }

        $role = strtoupper((string) $contact->role);
        $partnerType = match ($role) {
            'STUDENT' => 'STUDENT', 'COMPANY' => 'MITRA_MAGANG', 'CLIENT' => 'KLIEN_UMKM', default => 'SUPPORT',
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
            $company = $this->companyData($userId);
            $conversationId = DB::transaction(function () use ($userId, $contact, $company, $partnerType, $partnerName, $partnerOrganization): int {
                $now = now();
                $conversationData = ['created_at' => $now, 'updated_at' => $now];
                if (Schema::hasColumn('conversations', 'context_type')) $conversationData['context_type'] = 'COMPANY_CHAT';
                if (Schema::hasColumn('conversations', 'context_id')) $conversationData['context_id'] = null;
                if (Schema::hasColumn('conversations', 'context_label')) $conversationData['context_label'] = 'Komunikasi perusahaan dengan '.strtolower($partnerType === 'STUDENT' ? 'mahasiswa' : ($partnerType === 'MITRA_MAGANG' ? 'perusahaan' : 'klien'));
                $id = (int) DB::table('conversations')->insertGetId($conversationData);
                $companyName = (string) ($company['name'] ?? 'Perusahaan POLAR');
                $picName = (string) ($company['pic_name'] ?? 'PIC Perusahaan');
                $companyInitial = collect(preg_split('/\s+/', trim($companyName)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
                $partnerInitial = collect(preg_split('/\s+/', trim((string) $partnerName)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');

                DB::table('conversation_participants')->insert([
                    [
                        'id_conversation' => $id, 'id_user' => $userId, 'participant_type' => 'RECRUITER',
                        'display_name' => $picName, 'organization_name' => $companyName,
                        'avatar_label' => $companyInitial ?: 'CO', 'is_primary_contact' => 1,
                        'created_at' => $now, 'updated_at' => $now,
                    ],
                    [
                        'id_conversation' => $id, 'id_user' => (int) $contact->id_user, 'participant_type' => $partnerType,
                        'display_name' => $partnerName, 'organization_name' => $partnerOrganization,
                        'avatar_label' => $partnerInitial ?: 'PL', 'is_primary_contact' => 0,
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
        $this->markConversationRead($conversationId, $userId);
        $this->resetValidation();
    }

    public function render()
    {
        $userId = $this->currentCompanyUserId();
        $companyData = $this->companyData($userId);
        $conversations = collect();
        $currentMessages = collect();
        $selected = null;
        $unreadTotal = 0;
        $tablesAvailable = $this->chatTablesAvailable();
        $customerServiceUnread = 0;

        if ($userId && $tablesAvailable) {
            $query = $this->conversationListQuery($userId);
            if (Schema::hasColumn('conversations', 'context_type')) {
                $query->where(function ($where): void { $where->whereNull('c.context_type')->orWhere('c.context_type', '<>', 'CUSTOMER_SERVICE'); });
            }

            if ($this->chatFilter === 'students') {
                $query->where('other.participant_type', 'STUDENT');
            } elseif ($this->chatFilter === 'unread') {
                $query->whereExists(function ($where) {
                    $where->selectRaw('1')
                        ->from('messages as unread_filter')
                        ->whereColumn('unread_filter.id_conversation', 'c.id_conversation')
                        ->where('unread_filter.id_user', '<>', $this->currentCompanyUserId())
                        ->whereNull('unread_filter.read_at');
                });
            }

            $term = trim($this->search);
            if ($term !== '') {
                $query->where(function ($where) use ($term): void {
                    $where->where('other.display_name', 'like', '%'.$term.'%')
                        ->orWhere('other.organization_name', 'like', '%'.$term.'%')
                        ->orWhere('partner.full_name', 'like', '%'.$term.'%');
                    if (Schema::hasColumn('conversations', 'context_label')) {
                        $where->orWhere('c.context_label', 'like', '%'.$term.'%');
                    }
                });
            }

            $conversations = $query->limit(100)->get()->map(fn ($row) => $this->decorateConversation($row));

            $unreadTotal = (int) DB::table('messages as m')
                ->join('conversation_participants as cp', 'cp.id_conversation', '=', 'm.id_conversation')
                ->where('cp.id_user', $userId)
                ->where('m.id_user', '<>', $userId)
                ->whereNull('m.read_at')
                ->count();

            if (Schema::hasColumn('conversations', 'context_type')) {
                $customerServiceConversationId = DB::table('conversations as c')
                    ->join('conversation_participants as cp', 'cp.id_conversation', '=', 'c.id_conversation')
                    ->where('c.context_type', 'CUSTOMER_SERVICE')->where('cp.id_user', $userId)
                    ->value('c.id_conversation');
                $customerServiceUnread = $customerServiceConversationId
                    ? (int) DB::table('messages')->where('id_conversation', $customerServiceConversationId)->where('id_user', '<>', $userId)->whereNull('read_at')->count()
                    : 0;
            }

            if ($this->selectedConversation && $this->participantQuery($this->selectedConversation, $userId)->exists()) {
                $selected = $this->conversationListQuery($userId)
                    ->where('c.id_conversation', $this->selectedConversation)
                    ->first();

                if ($selected) {
                    $selected = $this->decorateConversation($selected);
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
                        'm.id_message', 'm.id_user', 'm.message', 'm.attachment_url',
                        'm.sent_at', 'm.read_at', 'sender.full_name as sender_full_name',
                        'sender.role as sender_role',
                        'sender_participant.avatar_label as sender_avatar',
                    ])
                    ->map(function ($message) use ($userId) {
                        $message->is_mine = (int) $message->id_user === $userId;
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

        return view('livewire.company.messages', [
            'conversations' => $conversations,
            'selected' => $selected,
            'currentMessages' => $currentMessages,
            'unreadTotal' => $unreadTotal,
            'customerServiceUnread' => $customerServiceUnread,
            'availableContacts' => $availableContacts,
            'hasCurrentUser' => (bool) $userId,
            'tablesAvailable' => $tablesAvailable,
            'companyData' => $companyData,
            'currentUserName' => $companyData['pic_name'] ?? 'PIC Perusahaan',
            'currentUserPhotoUrl' => StakeholderAvatar::urlForUser($userId, 'COMPANY'),
            'currentUserProfileUrl' => StakeholderAvatar::profileUrlForUser($userId, 'COMPANY'),
        ])->layout('layouts.company', [
            'activeMenu' => 'messages',
            'pageTitle' => 'Chat / Pesan',
            'companyData' => $companyData,
        ]);
    }
}
