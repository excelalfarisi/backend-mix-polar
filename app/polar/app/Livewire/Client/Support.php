<?php

namespace App\Livewire\Client;

use App\Livewire\Client\Concerns\ResolvesClient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Str;

class Support extends Component
{
    use ResolvesClient;
    use WithFileUploads;

    public string $activeTab = 'history';
    public string $filter = 'all';
    public string $category = '';
    public string $subject = '';
    public string $chronology = '';
    public string $impact = '';
    public ?int $orderId = null;
    public $attachment = null;
    public ?int $expandedTicketId = null;
    public string $notice = '';
    public ?string $createdTicketCode = null;

    private const CATEGORIES = [
        'Pesanan & Jasa Freelance',
        'Pembayaran & Escrow',
        'Komunikasi & Akun',
        'Administrasi & Kemitraan',
        'Lainnya',
    ];

    public function openForm(): void
    {
        $this->resetValidation();
        $this->activeTab = 'create';
        $this->notice = '';
    }

    public function openHistory(): void
    {
        $this->activeTab = 'history';
        $this->resetValidation();
    }

    public function setFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'processing', 'resolved'], true)) {
            $this->filter = $filter;
        }
    }

    public function toggleDetails(int $ticketId): void
    {
        $client = $this->clientContext();
        abort_unless($client, 403);
        abort_unless(Schema::hasTable('client_support_tickets'), 503);
        abort_unless(DB::table('client_support_tickets')->where('id_client_ticket', $ticketId)->where('id_client', $client['id'])->exists(), 404);
        $this->expandedTicketId = $this->expandedTicketId === $ticketId ? null : $ticketId;
    }

    public function submitReport(): void
    {
        $client = $this->clientContext();
        abort_unless($client, 403);
        abort_unless(Schema::hasTable('client_support_tickets'), 503, 'Tabel laporan klien belum tersedia. Jalankan php artisan migrate.');

        $validated = $this->validate([
            'category' => ['required', Rule::in(self::CATEGORIES)],
            'subject' => ['required', 'string', 'min:8', 'max:180'],
            'chronology' => ['required', 'string', 'min:20', 'max:8000'],
            'impact' => ['nullable', 'string', 'max:3000'],
            'orderId' => ['nullable', 'integer'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,png,jpg,jpeg,doc,docx', 'max:10240'],
        ]);

        if ($this->orderId && Schema::hasTable('orders')) {
            $belongs = DB::table('orders')->where('id_order', $this->orderId)->where('id_client', $client['id'])->exists();
            if (! $belongs) {
                $this->addError('orderId', 'Pesanan yang dipilih tidak sesuai dengan akun klien ini.');
                return;
            }
        }

        $ticketCode = 'TKT-KLIEN-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        $storedPath = null;
        try {
            if ($this->attachment) {
                $storedPath = $this->attachment->store('client-support/'.$client['id'], 'local');
            }

            DB::transaction(function () use ($client, $validated, $ticketCode, $storedPath): void {
                $sharedIssueId = null;
                if (Schema::hasTable('issue_reports')) {
                    $shared = [
                        'id_user' => $client['user_id'],
                        'description' => trim($validated['subject'])."\n\n".trim($validated['chronology']),
                        'status' => 'OPEN',
                    ];
                    if (Schema::hasColumn('issue_reports', 'created_at')) $shared['created_at'] = now();
                    if (Schema::hasColumn('issue_reports', 'updated_at')) $shared['updated_at'] = now();
                    $sharedIssueId = DB::table('issue_reports')->insertGetId($shared, 'id_issue_report');
                }

                $payload = [
                    'id_client' => $client['id'],
                    'id_user' => $client['user_id'],
                    'ticket_code' => $ticketCode,
                    'category' => $validated['category'],
                    'subject' => trim($validated['subject']),
                    'chronology' => trim($validated['chronology']),
                    'impact' => trim((string) ($validated['impact'] ?? '')) ?: null,
                    'id_order' => $validated['orderId'] ?? null,
                    'attachment_path' => $storedPath,
                    'attachment_name' => $this->attachment?->getClientOriginalName(),
                    'status' => 'OPEN',
                    'priority' => 'NORMAL',
                    'response_due_at' => now()->addHours(24),
                    'id_issue_report' => $sharedIssueId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                DB::table('client_support_tickets')->insert($payload);
            });
        } catch (\Throwable $e) {
            if ($storedPath) Storage::disk('local')->delete($storedPath);
            report($e);
            $this->addError('submit', 'Laporan belum berhasil disimpan. Periksa log Laravel atau hubungi administrator.');
            return;
        }

        $this->createdTicketCode = $ticketCode;
        $this->reset(['category', 'subject', 'chronology', 'impact', 'orderId', 'attachment']);
        $this->resetValidation();
        $this->activeTab = 'success';
    }

    public function backAfterSuccess(): void
    {
        $this->activeTab = 'history';
        $this->filter = 'all';
        $this->expandedTicketId = null;
    }

    public function render()
    {
        $client = $this->clientContext();
        $tableReady = Schema::hasTable('client_support_tickets');
        $reports = collect();
        $orders = collect();
        $stats = ['all' => 0, 'processing' => 0, 'resolved' => 0];

        if ($client && $tableReady) {
            $base = DB::table('client_support_tickets')->where('id_client', $client['id']);
            $stats = [
                'all' => (clone $base)->count(),
                'processing' => (clone $base)->whereIn('status', ['IN_PROGRESS', 'PROCESSING', 'UNDER_REVIEW'])->count(),
                'resolved' => (clone $base)->whereIn('status', ['RESOLVED', 'CLOSED'])->count(),
            ];
            $query = DB::table('client_support_tickets')->where('id_client', $client['id']);
            if ($this->filter === 'processing') $query->whereIn('status', ['IN_PROGRESS', 'PROCESSING', 'UNDER_REVIEW']);
            elseif ($this->filter === 'resolved') $query->whereIn('status', ['RESOLVED', 'CLOSED']);
            $reports = $query->orderByDesc('created_at')->limit(100)->get();

            if (Schema::hasTable('orders')) {
                $orders = DB::table('orders')->where('id_client', $client['id'])->orderByDesc('created_at')->limit(100)->get(['id_order', 'status', 'price']);
            }
        }

        return view('livewire.client.support', compact('client', 'tableReady', 'reports', 'stats', 'orders'))
            ->layout('layouts.client', ['activeMenu' => 'support', 'pageTitle' => 'Bantuan & Laporan', 'clientData' => $client ?? []]);
    }
}
