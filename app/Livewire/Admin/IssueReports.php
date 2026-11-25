<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ResolvesAdmin;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithPagination;

class IssueReports extends Component
{
    use ResolvesAdmin;
    use WithPagination;

    public string $search = '';
    public string $statusFilter = 'ALL';
    public string $sourceFilter = 'ALL';
    public string $priorityFilter = 'ALL';
    public ?string $selectedTicketCode = null;
    public ?string $selectedSourceType = null;
    public array $selectedReport = [];
    public string $activeTab = 'overview';
    public string $responseMessage = '';
    public string $priorityDraft = 'NORMAL';

    protected string $paginationTheme = 'tailwind';

    private const STATUS_FILTERS = ['ALL', 'OPEN', 'IN_PROGRESS', 'RESOLVED'];
    private const SOURCE_FILTERS = ['ALL', 'STUDENT', 'COMPANY', 'CLIENT', 'GENERAL'];
    private const PRIORITIES = ['HIGH', 'NORMAL', 'LOW'];

    public function mount(): void
    {
        $this->requireAdmin();
        $status = strtoupper((string) request()->query('status', 'ALL'));
        $source = strtoupper((string) request()->query('source', 'ALL'));
        $priority = strtoupper((string) request()->query('priority', 'ALL'));
        $this->statusFilter = in_array($status, self::STATUS_FILTERS, true) ? $status : 'ALL';
        $this->sourceFilter = in_array($source, self::SOURCE_FILTERS, true) ? $source : 'ALL';
        $this->priorityFilter = in_array($priority, array_merge(['ALL'], self::PRIORITIES), true) ? $priority : 'ALL';
        $this->search = trim((string) request()->query('q', ''));

        $ticket = trim((string) request()->query('ticket', ''));
        $source = strtoupper(trim((string) request()->query('source', '')));
        if ($ticket !== '' && in_array($source, self::SOURCE_FILTERS, true) && $source !== 'ALL') {
            $this->openTicket($source, $ticket);
        }
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function setStatusFilter(string $filter): void
    {
        $this->requireAdmin();
        abort_unless(in_array($filter, self::STATUS_FILTERS, true), 422);
        $this->statusFilter = $filter;
        $this->resetPage();
    }

    public function setSourceFilter(string $filter): void
    {
        $this->requireAdmin();
        abort_unless(in_array($filter, self::SOURCE_FILTERS, true), 422);
        $this->sourceFilter = $filter;
        $this->resetPage();
    }

    public function updatedSourceFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPriorityFilter(): void
    {
        $this->resetPage();
    }

    public function setPriorityFilter(string $filter): void
    {
        $this->requireAdmin();
        abort_unless(in_array($filter, array_merge(['ALL'], self::PRIORITIES), true), 422);
        $this->priorityFilter = $filter;
        $this->resetPage();
    }

    public function openTicket(string $sourceType, string $ticketCode): void
    {
        $this->requireAdmin();
        abort_unless(in_array($sourceType, ['STUDENT', 'COMPANY', 'CLIENT', 'GENERAL'], true), 422);

        $report = $this->loadReports()->first(fn ($row) => $row->source_type === $sourceType && $row->ticket === $ticketCode);
        abort_unless($report, 404, 'Laporan tidak ditemukan.');

        $this->selectedSourceType = $sourceType;
        $this->selectedTicketCode = $ticketCode;
        $this->selectedReport = (array) $report;
        $this->priorityDraft = strtoupper((string) ($report->priority ?? 'NORMAL'));
        $this->activeTab = 'overview';
        $this->responseMessage = '';
        $this->resetValidation();
    }

    public function openReporterChat(): void
    {
        $admin = $this->requireAdmin();
        $report = $this->currentSelectedReport();
        abort_unless($report, 404, 'Laporan tidak ditemukan.');

        $reporterId = (int) ($report['user_id'] ?? 0);
        if ($reporterId < 1 || ! Schema::hasTable('users') || ! DB::table('users')->where('id_user', $reporterId)->exists()) {
            session()->flash('admin-report-notice', 'Akun pengguna pelapor belum terhubung, sehingga chat langsung belum tersedia.');
            return;
        }
        if (! Schema::hasTable('conversations') || ! Schema::hasTable('conversation_participants') || ! Schema::hasTable('messages')) {
            session()->flash('admin-report-notice', 'Fitur chat belum siap. Pastikan tabel percakapan POLAR sudah tersedia.');
            return;
        }
        if (! Schema::hasColumn('conversations', 'id_conversation')
            || ! Schema::hasColumn('conversation_participants', 'id_conversation')
            || ! Schema::hasColumn('conversation_participants', 'id_user')) {
            session()->flash('admin-report-notice', 'Struktur tabel percakapan belum lengkap.');
            return;
        }

        $adminId = (int) ($admin->id_user ?? $admin->getAuthIdentifier());
        abort_if($adminId === $reporterId, 422, 'Admin tidak dapat membuka percakapan dengan akun yang sama.');
        $ticket = (string) $report['ticket'];
        $sourceType = (string) $report['source_type'];
        $sourceId = (int) ($report['source_id'] ?? 0);

        $conversationId = DB::transaction(function () use ($adminId, $reporterId, $report, $ticket, $sourceType, $sourceId): int {
            // Reuse only a direct, two-person conversation between this Admin and reporter.
            // Do not add Admin to a conversation that contains another user's private messages.
            $twoPersonConversations = DB::table('conversation_participants')
                ->select('id_conversation')
                ->groupBy('id_conversation')
                ->havingRaw('COUNT(*) = 2');

            $existing = DB::table('conversation_participants as a')
                ->join('conversation_participants as r', 'r.id_conversation', '=', 'a.id_conversation')
                ->where('a.id_user', $adminId)
                ->where('r.id_user', $reporterId)
                ->whereIn('a.id_conversation', $twoPersonConversations)
                ->value('a.id_conversation');

            if ($existing) {
                return (int) $existing;
            }

            $now = now();
            $conversationData = ['created_at' => $now, 'updated_at' => $now];
            foreach (['context_type' => 'REPORT', 'context_id' => $sourceId, 'context_label' => 'Tiket '.$ticket] as $column => $value) {
                if (Schema::hasColumn('conversations', $column)) $conversationData[$column] = $value;
            }
            $newId = (int) DB::table('conversations')->insertGetId($conversationData);

            $reporterUser = DB::table('users')->where('id_user', $reporterId)->first(['full_name', 'role']);
            $adminUser = DB::table('users')->where('id_user', $adminId)->first(['full_name']);
            $reporterName = (string) ($report['reporter'] ?? $reporterUser->full_name ?? 'Pelapor POLAR');
            $adminName = (string) ($adminUser->full_name ?? 'Admin POLAR');
            $sourceLabel = (string) ($report['source_label'] ?? 'Pengguna POLAR');
            $reporterRole = strtoupper((string) ($reporterUser->role ?? 'OTHER'));
            $reporterType = match ($reporterRole) {
                'STUDENT' => 'STUDENT',
                'COMPANY' => 'COMPANY',
                'CLIENT' => 'CLIENT',
                default => 'OTHER',
            };

            $rows = [
                [
                    'id_conversation' => $newId, 'id_user' => $reporterId,
                    'participant_type' => $reporterType, 'display_name' => $reporterName,
                    'organization_name' => $sourceLabel, 'avatar_label' => $this->initials($reporterName),
                    'is_primary_contact' => 1, 'created_at' => $now, 'updated_at' => $now,
                ],
                [
                    'id_conversation' => $newId, 'id_user' => $adminId,
                    'participant_type' => 'ADMIN', 'display_name' => $adminName,
                    'organization_name' => 'Administrator POLAR', 'avatar_label' => $this->initials($adminName),
                    'is_primary_contact' => 0, 'created_at' => $now, 'updated_at' => $now,
                ],
            ];

            foreach ($rows as $row) {
                $filtered = [];
                foreach ($row as $column => $value) {
                    if (Schema::hasColumn('conversation_participants', $column)) $filtered[$column] = $value;
                }
                DB::table('conversation_participants')->insert($filtered);
            }

            return $newId;
        });

        $this->recordAdminActivity('Chat Pelapor', 'REPORT_CHAT_OPENED', 'Membuka chat dengan pelapor tiket '.$ticket.'.', 'issue_report', $sourceId);
        $this->redirect(route('admin.reporter-chat', [
            'conversation' => $conversationId,
            'ticket' => $ticket,
            'source' => $sourceType,
        ]), navigate: true);
    }

    private function initials(string $name): string
    {
        return collect(preg_split('/\s+/', trim($name)))
            ->filter()
            ->take(2)
            ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('') ?: 'PL';
    }

    public function switchTab(string $tab): void
    {
        $this->requireAdmin();
        abort_unless(in_array($tab, ['overview', 'response', 'history'], true), 422);
        abort_unless($this->selectedTicketCode !== null, 404);
        $this->activeTab = $tab;
    }

    public function closeDetail(): void
    {
        $this->requireAdmin();
        $this->selectedTicketCode = null;
        $this->selectedSourceType = null;
        $this->selectedReport = [];
        $this->activeTab = 'overview';
        $this->responseMessage = '';
        $this->resetValidation();
    }

    public function markInProgress(): void
    {
        $this->requireAdmin();
        $report = $this->currentSelectedReport();
        abort_unless($report, 404);

        $oldStatus = strtoupper((string) ($report['status'] ?? 'OPEN'));
        if ($this->statusBucket($oldStatus) === 'RESOLVED') {
            session()->flash('admin-report-notice', 'Laporan yang sudah selesai tidak dapat dipindahkan kembali ke proses melalui tombol ini.');
            return;
        }

        DB::transaction(function () use ($report, $oldStatus): void {
            $this->updateSourceRecord($report, ['status' => 'IN_PROGRESS', 'updated_at' => now()]);
            $this->recordReportEvent($report, 'STATUS_CHANGED', $oldStatus, 'IN_PROGRESS', null, null, 'Laporan mulai ditangani oleh Admin.');
            $this->recordAdminActivity('Laporan & Komplain', 'REPORT_IN_PROGRESS', 'Mulai menangani tiket '.$report['ticket'].'.', 'issue_report', (int) ($report['source_id'] ?? 0));
        });

        $this->refreshSelectedReport();
        session()->flash('admin-report-notice', 'Status laporan berhasil diubah menjadi Dalam Proses.');
    }

    public function updatePriority(): void
    {
        $this->requireAdmin();
        $report = $this->currentSelectedReport();
        abort_unless($report, 404);
        $this->validate(['priorityDraft' => ['required', 'in:HIGH,NORMAL,LOW']]);

        $oldPriority = strtoupper((string) ($report['priority'] ?? 'NORMAL'));
        $newPriority = strtoupper($this->priorityDraft);
        if ($oldPriority === $newPriority) {
            session()->flash('admin-report-notice', 'Prioritas tidak berubah.');
            return;
        }

        DB::transaction(function () use ($report, $oldPriority, $newPriority): void {
            $this->updateSourceRecord($report, ['priority' => $newPriority, 'updated_at' => now()]);
            $this->recordReportEvent($report, 'PRIORITY_CHANGED', null, null, $oldPriority, $newPriority, 'Prioritas tiket diperbarui oleh Admin.');
            $this->recordAdminActivity('Laporan & Komplain', 'REPORT_PRIORITY_CHANGED', 'Mengubah prioritas tiket '.$report['ticket'].' menjadi '.$newPriority.'.', 'issue_report', (int) ($report['source_id'] ?? 0));
        });

        $this->refreshSelectedReport();
        session()->flash('admin-report-notice', 'Prioritas laporan berhasil diperbarui.');
    }

    public function sendResponse(): void
    {
        $this->requireAdmin();
        $report = $this->currentSelectedReport();
        abort_unless($report, 404);

        $validated = $this->validate([
            'responseMessage' => ['required', 'string', 'min:8', 'max:2000'],
        ], [
            'responseMessage.required' => 'Tanggapan Admin wajib diisi.',
            'responseMessage.min' => 'Tanggapan minimal 8 karakter.',
            'responseMessage.max' => 'Tanggapan maksimal 2.000 karakter.',
        ]);
        $message = trim($validated['responseMessage']);
        $oldStatus = strtoupper((string) ($report['status'] ?? 'OPEN'));

        DB::transaction(function () use ($report, $message, $oldStatus): void {
            $changes = ['admin_response' => $message, 'updated_at' => now()];
            if ($this->statusBucket($oldStatus) === 'OPEN') $changes['status'] = 'IN_PROGRESS';
            $this->updateSourceRecord($report, $changes);
            $this->recordReportEvent($report, 'RESPONSE_SENT', $oldStatus, $changes['status'] ?? $oldStatus, null, null, $message);
            $this->notifyReporter($report, 'Tanggapan Admin atas '.$report['ticket'], $message, 'REPORT_ADMIN_RESPONSE');
            $this->recordAdminActivity('Laporan & Komplain', 'REPORT_RESPONSE_SENT', 'Mengirim tanggapan untuk tiket '.$report['ticket'].'.', 'issue_report', (int) ($report['source_id'] ?? 0));
        });

        $this->responseMessage = '';
        $this->activeTab = 'history';
        $this->refreshSelectedReport();
        session()->flash('admin-report-notice', 'Tanggapan berhasil disimpan dan notifikasi dikirim kepada pelapor.');
    }

    public function resolveTicket(): void
    {
        $this->requireAdmin();
        $report = $this->currentSelectedReport();
        abort_unless($report, 404);

        $oldStatus = strtoupper((string) ($report['status'] ?? 'OPEN'));
        if ($this->statusBucket($oldStatus) === 'RESOLVED') {
            session()->flash('admin-report-notice', 'Laporan ini sudah berstatus selesai.');
            return;
        }

        DB::transaction(function () use ($report, $oldStatus): void {
            $this->updateSourceRecord($report, ['status' => 'RESOLVED', 'resolved_at' => now(), 'updated_at' => now()]);
            $this->recordReportEvent($report, 'TICKET_RESOLVED', $oldStatus, 'RESOLVED', null, null, 'Laporan ditandai selesai oleh Admin POLAR.');
            $this->notifyReporter($report, 'Laporan '.$report['ticket'].' telah selesai', 'Laporan Anda telah ditandai selesai oleh Admin POLAR. Terima kasih atas informasinya.', 'REPORT_RESOLVED');
            $this->recordAdminActivity('Laporan & Komplain', 'REPORT_RESOLVED', 'Menyelesaikan tiket '.$report['ticket'].'.', 'issue_report', (int) ($report['source_id'] ?? 0));
        });

        $this->refreshSelectedReport();
        session()->flash('admin-report-notice', 'Laporan berhasil ditandai selesai.');
    }

    public function downloadAttachment()
    {
        $this->requireAdmin();
        $report = $this->currentSelectedReport();
        abort_unless($report && ! empty($report['attachment_path']), 404, 'Lampiran tidak tersedia.');

        $path = ltrim(str_replace('\\', '/', (string) $report['attachment_path']), '/');
        abort_if(str_contains($path, '../') || str_starts_with($path, '..'), 400, 'Path lampiran tidak valid.');
        abort_unless(Storage::disk('local')->exists($path), 404, 'File lampiran tidak ditemukan pada penyimpanan.');

        return Storage::disk('local')->download($path, $report['attachment_name'] ?: basename($path));
    }

    public function render()
    {
        $admin = $this->requireAdmin();
        $all = $this->loadReports();
        $stats = [
            'total' => $all->count(),
            'open' => $all->filter(fn ($row) => $this->statusBucket((string) $row->status) === 'OPEN')->count(),
            'in_progress' => $all->filter(fn ($row) => $this->statusBucket((string) $row->status) === 'IN_PROGRESS')->count(),
            'resolved' => $all->filter(fn ($row) => $this->statusBucket((string) $row->status) === 'RESOLVED')->count(),
        ];

        $filtered = $all->filter(function ($row): bool {
            if ($this->statusFilter !== 'ALL' && $this->statusBucket((string) $row->status) !== $this->statusFilter) return false;
            if ($this->sourceFilter !== 'ALL' && $row->source_type !== $this->sourceFilter) return false;
            if ($this->priorityFilter !== 'ALL' && strtoupper((string) $row->priority) !== $this->priorityFilter) return false;
            if ($this->search !== '') {
                $needle = mb_strtolower($this->search);
                $haystack = mb_strtolower(implode(' ', [
                    $row->ticket, $row->subject, $row->category, $row->reporter, $row->source_label,
                    $row->description, $row->reference, $row->status, $row->priority,
                ]));
                if (! str_contains($haystack, $needle)) return false;
            }
            return true;
        })->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 8;
        $reports = new LengthAwarePaginator(
            $filtered->forPage($page, $perPage)->values(),
            $filtered->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );

        if ($this->selectedTicketCode && $this->selectedSourceType) {
            $current = $all->first(fn ($row) => $row->source_type === $this->selectedSourceType && $row->ticket === $this->selectedTicketCode);
            if ($current) {
                $this->selectedReport = (array) $current;
            } else {
                $this->selectedTicketCode = null;
                $this->selectedSourceType = null;
                $this->selectedReport = [];
                $this->activeTab = 'overview';
            }
        }
        if (! in_array($this->activeTab, ['overview', 'response', 'history'], true)) $this->activeTab = 'overview';

        $selectedEvents = $this->selectedTicketCode ? $this->loadSelectedEvents() : collect();

        return view('livewire.admin.issue-reports', [
            'reports' => $reports,
            'stats' => $stats,
            'selectedEvents' => $selectedEvents,
            'totalFiltered' => $filtered->count(),
        ])->layout('layouts.admin', [
            'activeMenu' => 'laporan-komplain',
            'pageTitle' => 'Laporan & Komplain',
            'adminUser' => $admin,
        ]);
    }

    private function loadReports(): Collection
    {
        $items = collect();

        if (Schema::hasTable('student_issue_reports') && Schema::hasColumn('student_issue_reports', 'ticket_code')) {
            $query = DB::table('student_issue_reports as r');
            $studentJoin = false;
            if (Schema::hasTable('students') && Schema::hasColumn('student_issue_reports', 'id_student')) {
                $canJoinByNumber = Schema::hasColumn('students', 'student_number');
                $canJoinById = Schema::hasColumn('students', 'id_student');
                if ($canJoinByNumber || $canJoinById) {
                    $query->leftJoin('students as s', function ($join) use ($canJoinByNumber, $canJoinById): void {
                        if ($canJoinByNumber) $join->on('s.student_number', '=', 'r.id_student');
                        if ($canJoinById) {
                            if ($canJoinByNumber) $join->orOn(DB::raw('CAST(s.id_student AS CHAR)'), '=', 'r.id_student');
                            else $join->on(DB::raw('CAST(s.id_student AS CHAR)'), '=', 'r.id_student');
                        }
                    });
                    $studentJoin = true;
                }
            }

            $selects = ['r.*'];
            if ($studentJoin && Schema::hasColumn('students', 'name')) $selects[] = 's.name as reporter_name';
            elseif ($studentJoin && Schema::hasColumn('students', 'full_name')) $selects[] = 's.full_name as reporter_name';
            $hasStudentUser = $studentJoin && Schema::hasColumn('students', 'id_user');
            if ($hasStudentUser) $selects[] = 's.id_user as reporter_user_id';
            if ($hasStudentUser && Schema::hasTable('users') && Schema::hasColumn('users', 'id_user')) {
                $query->leftJoin('users as u', 'u.id_user', '=', 's.id_user');
                $selects[] = 'u.email as reporter_email';
            }

            foreach ($query->select($selects)->orderByDesc('r.created_at')->limit(150)->get() as $record) {
                $userId = $record->reporter_user_id ?? ($record->id_user ?? null);
                $path = $record->attachment_path ?? null;
                $items->push($this->normalizeReport(
                    'STUDENT', 'Mahasiswa', (string) ($record->ticket_code ?? 'LMR-'.$record->id_report),
                    (int) ($record->id_report ?? 0), 'id_report', $record,
                    $record->reporter_name ?? 'Mahasiswa', $record->reporter_email ?? '', $userId,
                    ! empty($record->id_order) ? 'Order #'.$record->id_order : '—', $path, null
                ));
            }
        }

        if (Schema::hasTable('company_issue_reports') && Schema::hasColumn('company_issue_reports', 'ticket_code')) {
            $query = DB::table('company_issue_reports as r');
            $selects = ['r.*'];
            if (Schema::hasTable('companies') && Schema::hasColumn('company_issue_reports', 'id_company') && Schema::hasColumn('companies', 'id_company')) {
                $query->leftJoin('companies as c', 'c.id_company', '=', 'r.id_company');
                if (Schema::hasColumn('companies', 'company_name')) $selects[] = 'c.company_name as reporter_name';
            }
            if (Schema::hasTable('users') && Schema::hasColumn('company_issue_reports', 'id_user') && Schema::hasColumn('users', 'id_user')) {
                $query->leftJoin('users as u', 'u.id_user', '=', 'r.id_user');
                if (Schema::hasColumn('users', 'email')) $selects[] = 'u.email as reporter_email';
            }
            $companyKey = Schema::hasColumn('company_issue_reports', 'id_company_report') ? 'id_company_report' : (Schema::hasColumn('company_issue_reports', 'id_report') ? 'id_report' : 'id');
            foreach ($query->select($selects)->orderByDesc('r.created_at')->limit(150)->get() as $record) {
                $items->push($this->normalizeReport(
                    'COMPANY', 'Perusahaan', (string) ($record->ticket_code ?? 'CMP-'.($record->{$companyKey} ?? '')),
                    (int) ($record->{$companyKey} ?? 0), $companyKey, $record,
                    $record->reporter_name ?? 'Mitra Perusahaan', $record->reporter_email ?? '', $record->id_user ?? null,
                    ! empty($record->id_job) ? 'Lowongan #'.$record->id_job : '—', $record->attachment_path ?? null, null
                ));
            }
        }

        if (Schema::hasTable('client_support_tickets') && Schema::hasColumn('client_support_tickets', 'ticket_code')) {
            $query = DB::table('client_support_tickets as r');
            $selects = ['r.*'];
            if (Schema::hasTable('clients') && Schema::hasColumn('client_support_tickets', 'id_client') && Schema::hasColumn('clients', 'id_client')) {
                $query->leftJoin('clients as c', 'c.id_client', '=', 'r.id_client');
                if (Schema::hasColumn('clients', 'client_name')) $selects[] = 'c.client_name as reporter_name';
            }
            if (Schema::hasTable('users') && Schema::hasColumn('client_support_tickets', 'id_user') && Schema::hasColumn('users', 'id_user')) {
                $query->leftJoin('users as u', 'u.id_user', '=', 'r.id_user');
                if (Schema::hasColumn('users', 'email')) $selects[] = 'u.email as reporter_email';
            }
            foreach ($query->select($selects)->orderByDesc('r.created_at')->limit(150)->get() as $record) {
                $items->push($this->normalizeReport(
                    'CLIENT', 'Klien', (string) ($record->ticket_code ?? 'CLT-'.($record->id_client_ticket ?? '')),
                    (int) ($record->id_client_ticket ?? 0), 'id_client_ticket', $record,
                    $record->reporter_name ?? 'Klien POLAR', $record->reporter_email ?? '', $record->id_user ?? null,
                    ! empty($record->id_order) ? 'Pesanan #'.$record->id_order : '—', $record->attachment_path ?? null, $record->attachment_name ?? null
                ));
            }
        }

        if (Schema::hasTable('issue_reports') && Schema::hasColumn('issue_reports', 'id_issue_report')) {
            $linkedIds = collect();
            foreach (['company_issue_reports', 'client_support_tickets'] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'id_issue_report')) {
                    $linkedIds = $linkedIds->merge(DB::table($table)->whereNotNull('id_issue_report')->pluck('id_issue_report'));
                }
            }
            $query = DB::table('issue_reports as r');
            $selects = ['r.*'];
            if (Schema::hasTable('users') && Schema::hasColumn('issue_reports', 'id_user') && Schema::hasColumn('users', 'id_user')) {
                $query->leftJoin('users as u', 'u.id_user', '=', 'r.id_user');
                if (Schema::hasColumn('users', 'full_name')) $selects[] = 'u.full_name as reporter_name';
                if (Schema::hasColumn('users', 'email')) $selects[] = 'u.email as reporter_email';
            }
            if ($linkedIds->isNotEmpty()) $query->whereNotIn('r.id_issue_report', $linkedIds->unique()->values());
            $orderColumn = Schema::hasColumn('issue_reports', 'created_at') ? 'r.created_at' : 'r.id_issue_report';
            foreach ($query->select($selects)->orderByDesc($orderColumn)->limit(150)->get() as $record) {
                $ticket = 'ISS-'.$record->id_issue_report;
                $items->push($this->normalizeReport(
                    'GENERAL', 'Umum', $ticket, (int) $record->id_issue_report, 'id_issue_report', $record,
                    $record->reporter_name ?? 'Pengguna POLAR', $record->reporter_email ?? '', $record->id_user ?? null,
                    '—', null, null,
                    $record->category ?? 'Laporan umum', $record->subject ?? 'Laporan pengguna', $record->description ?? ''
                ));
            }
        }

        return $items->sortByDesc(fn ($row) => strtotime((string) ($row->created_at ?? '1970-01-01')))->values();
    }

    private function normalizeReport(
        string $sourceType,
        string $sourceLabel,
        string $ticket,
        int $sourceId,
        string $sourceIdField,
        object $record,
        string $reporter,
        string $email,
        $userId,
        string $reference,
        ?string $attachmentPath,
        ?string $attachmentName,
        ?string $categoryOverride = null,
        ?string $subjectOverride = null,
        ?string $descriptionOverride = null
    ): object {
        $path = $attachmentPath ?: ($record->attachment_path ?? null);
        return (object) [
            'source_type' => $sourceType,
            'source_label' => $sourceLabel,
            'ticket' => $ticket,
            'source_id' => $sourceId,
            'source_id_field' => $sourceIdField,
            'reporter' => $reporter,
            'reporter_email' => $email,
            'user_id' => $userId ? (int) $userId : null,
            'category' => $categoryOverride ?? ($record->category ?? 'Lainnya'),
            'subject' => $subjectOverride ?? ($record->subject ?? 'Laporan pengguna'),
            'description' => $descriptionOverride ?? ($record->chronology ?? $record->description ?? 'Kronologi belum diisi.'),
            'impact' => $record->impact ?? null,
            'status' => strtoupper((string) ($record->status ?? 'OPEN')),
            'priority' => strtoupper((string) ($record->priority ?? 'NORMAL')),
            'created_at' => $record->created_at ?? $record->submitted_at ?? null,
            'response_due_at' => $record->response_due_at ?? null,
            'admin_response' => $record->admin_response ?? null,
            'resolved_at' => $record->resolved_at ?? null,
            'reference' => $reference,
            'attachment_path' => $path,
            'attachment_name' => $attachmentName ?: ($path ? basename($path) : null),
        ];
    }





    private function currentSelectedReport(): ?array
    {
        if (! $this->selectedTicketCode || ! $this->selectedSourceType) return null;
        $report = $this->loadReports()->first(fn ($row) => $row->source_type === $this->selectedSourceType && $row->ticket === $this->selectedTicketCode);
        return $report ? (array) $report : null;
    }

    private function refreshSelectedReport(): void
    {
        if (! $this->selectedTicketCode || ! $this->selectedSourceType) return;
        $report = $this->loadReports()->first(fn ($row) => $row->source_type === $this->selectedSourceType && $row->ticket === $this->selectedTicketCode);
        if ($report) $this->selectedReport = (array) $report;
    }

    private function updateSourceRecord(array $report, array $values): void
    {
        $table = $this->tableForSource((string) $report['source_type']);
        abort_unless($table && Schema::hasTable($table), 503, 'Sumber data laporan tidak tersedia.');

        $updates = [];
        foreach ($values as $column => $value) {
            if (Schema::hasColumn($table, $column)) $updates[$column] = $value;
        }
        if ($updates === []) return;

        $key = (string) ($report['source_id_field'] ?? '');
        abort_unless($key !== '' && Schema::hasColumn($table, $key), 503, 'Kolom identitas laporan tidak tersedia.');
        DB::table($table)->where($key, $report['source_id'])->update($updates);
    }

    private function tableForSource(string $sourceType): ?string
    {
        return match ($sourceType) {
            'STUDENT' => 'student_issue_reports',
            'COMPANY' => 'company_issue_reports',
            'CLIENT' => 'client_support_tickets',
            'GENERAL' => 'issue_reports',
            default => null,
        };
    }

    private function recordReportEvent(array $report, string $eventType, ?string $oldStatus, ?string $newStatus, ?string $oldPriority, ?string $newPriority, ?string $message): void
    {
        abort_unless(Schema::hasTable('admin_issue_report_events'), 503, 'Riwayat tindakan belum tersedia. Jalankan php artisan migrate terlebih dahulu.');
        DB::table('admin_issue_report_events')->insert([
            'ticket_code' => (string) $report['ticket'],
            'source_type' => (string) $report['source_type'],
            'admin_user_id' => $this->adminUserId(),
            'event_type' => $eventType,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'old_priority' => $oldPriority,
            'new_priority' => $newPriority,
            'message' => $message,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function loadSelectedEvents(): Collection
    {
        $events = collect();
        if (! Schema::hasTable('admin_issue_report_events')) return $events;
        return DB::table('admin_issue_report_events as e')
            ->leftJoin('users as u', 'u.id_user', '=', 'e.admin_user_id')
            ->where('e.ticket_code', $this->selectedTicketCode)
            ->where('e.source_type', $this->selectedSourceType)
            ->orderBy('e.created_at')
            ->get(['e.event_type', 'e.old_status', 'e.new_status', 'e.old_priority', 'e.new_priority', 'e.message', 'e.created_at', 'u.full_name as admin_name'])
            ->map(fn ($event) => (object) [
                'title' => $this->eventTitle((string) $event->event_type),
                'message' => $event->message,
                'meta' => $this->eventMeta($event),
                'created_at' => $event->created_at,
                'admin_name' => $event->admin_name ?: 'Admin POLAR',
            ]);
    }

    private function eventTitle(string $eventType): string
    {
        return match ($eventType) {
            'STATUS_CHANGED' => 'Status laporan diperbarui',
            'PRIORITY_CHANGED' => 'Prioritas laporan diubah',
            'RESPONSE_SENT' => 'Tanggapan Admin dikirim',
            'TICKET_RESOLVED' => 'Laporan diselesaikan',
            default => 'Aktivitas Admin',
        };
    }

    private function eventMeta(object $event): string
    {
        if ($event->event_type === 'STATUS_CHANGED' || $event->event_type === 'TICKET_RESOLVED') {
            return trim((string) $event->old_status.' → '.(string) $event->new_status, ' →');
        }
        if ($event->event_type === 'PRIORITY_CHANGED') {
            return trim((string) $event->old_priority.' → '.(string) $event->new_priority, ' →');
        }
        return 'Dicatat pada riwayat tiket';
    }

    private function notifyReporter(array $report, string $title, string $message, string $type): void
    {
        $userId = (int) ($report['user_id'] ?? 0);
        if ($userId < 1 || ! Schema::hasTable('notifications')) return;
        foreach (['id_user', 'title', 'message', 'type', 'is_read', 'created_at', 'updated_at'] as $column) {
            if (! Schema::hasColumn('notifications', $column)) return;
        }
        DB::table('notifications')->insert([
            'id_user' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'is_read' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function statusBucket(string $status): string
    {
        $status = strtoupper(trim($status));
        if (in_array($status, ['RESOLVED', 'CLOSED', 'COMPLETED', 'DONE'], true)) return 'RESOLVED';
        if (in_array($status, ['IN_PROGRESS', 'PROCESSING', 'UNDER_REVIEW', 'IN_REVIEW', 'ON_PROGRESS'], true)) return 'IN_PROGRESS';
        return 'OPEN';
    }
}
