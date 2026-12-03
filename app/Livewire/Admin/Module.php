<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ResolvesAdmin;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;
use Livewire\WithPagination;

class Module extends Component
{
    use ResolvesAdmin;
    use WithPagination;

    public string $section = '';
    public string $search = '';
    public ?string $rejectTargetType = null;
    public ?int $rejectTargetId = null;
    public string $rejectionReason = '';

    private array $modules = [
        'aktivitas-terbaru' => ['title' => 'Aktivitas Terbaru & Log Audit Sistem', 'description' => 'Jejak aktivitas terbaru yang dihimpun dari perubahan data dan log tindakan administrator.'],
        'notifikasi-sistem' => ['title' => 'Pusat Notifikasi & Peringatan Sistem', 'description' => 'Pemantauan notifikasi yang tercatat untuk seluruh pengguna POLAR.'],
        'mahasiswa-alumni' => ['title' => 'Mahasiswa', 'description' => 'Kelola akun mahasiswa yang terdaftar di ekosistem POLAR.'],
        'mitra-perusahaan' => ['title' => 'Direktori Mitra Industri & MBKM', 'description' => 'Data perusahaan, status verifikasi, profil industri, serta dokumen legalitas mitra.'],
        'laporan-komplain' => ['title' => 'Pusat Eskalasi & Resolusi Komplain', 'description' => 'Laporan dari mahasiswa, perusahaan, dan klien yang masuk ke database POLAR.'],
        'data-administrator' => ['title' => 'Data Administrator', 'description' => 'Akun yang memiliki role ADMIN dan tercatat pada tabel admins.'],
    ];

    public function mount(string $section): void
    {
        $this->requireAdmin();
        abort_unless(array_key_exists($section, $this->modules), 404);
        $this->section = $section;
        $this->search = (string) request()->query('q', '');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }


    public function approveCompany(int $companyId): void
    {
        $this->requireAdmin();
        abort_unless($this->section === 'mitra-perusahaan', 403);

        try {
            $companyName = $this->reviewCompanyVerification($companyId, 'APPROVED');
            session()->flash('admin-module-notice', 'Akun perusahaan '.$companyName.' berhasil disetujui dan dapat login.');
            session()->forget('admin-module-error');
            $this->resetPage();
        } catch (\Throwable $exception) {
            report($exception);
            session()->flash('admin-module-error', 'Persetujuan belum berhasil. Muat ulang halaman dan periksa status terbaru. Jika masih gagal, periksa storage/logs/laravel.log.');
        }
    }


    public function startReject(string $type, int $id): void
    {
        $this->requireAdmin();
        abort_unless($type === 'company' && $this->section === 'mitra-perusahaan', 403);
        $this->rejectTargetType = $type;
        $this->rejectTargetId = $id;
        $this->rejectionReason = '';
    }

    public function cancelReject(): void
    {
        $this->requireAdmin();
        $this->rejectTargetType = null;
        $this->rejectTargetId = null;
        $this->rejectionReason = '';
    }

    public function submitRejection(): void
    {
        $this->requireAdmin();
        abort_unless($this->section === 'mitra-perusahaan', 403);
        $validated = $this->validate(['rejectionReason' => ['required', 'string', 'min:8', 'max:2000']]);
        $reason = trim($validated['rejectionReason']);
        abort_unless($this->rejectTargetType === 'company' && $this->rejectTargetId, 422);

        try {
            $companyName = $this->reviewCompanyVerification($this->rejectTargetId, 'REJECTED', $reason);
            session()->flash('admin-module-notice', 'Pendaftaran perusahaan '.$companyName.' ditolak dan alasan pemeriksaan telah dicatat.');
            session()->forget('admin-module-error');
        } catch (\Throwable $exception) {
            report($exception);
            session()->flash('admin-module-error', 'Penolakan belum berhasil disimpan. Periksa status terbaru atau storage/logs/laravel.log.');
            return;
        }

        $this->cancelReject();
    }

    public function render()
    {
        $admin = $this->requireAdmin();
        $definition = $this->modules[$this->section] ?? ['title' => 'Admin POLAR', 'description' => ''];
        [$rows, $columns, $summary, $note] = $this->buildModuleData();
        return view('livewire.admin.module', [
            'heading' => $definition['title'],
            'description' => $definition['description'],
            'rows' => $rows,
            'columns' => $columns,
            'summary' => $summary,
            'note' => $note,
        ])->layout('layouts.admin', [
            'activeMenu' => $this->section,
            'pageTitle' => $definition['title'],
            'adminUser' => $admin,
        ]);
    }

    private function buildModuleData(): array
    {
        return match ($this->section) {
            'aktivitas-terbaru' => $this->activityData(),
            'notifikasi-sistem' => $this->notificationData(),
            'mahasiswa-alumni' => $this->studentData(),
            'mitra-perusahaan' => $this->companyData(),
            'laporan-komplain' => $this->reportData(),
            'data-administrator' => $this->administratorData(),
            default => [collect(), [], [], ''],
        };
    }

    private function activityData(): array
    {
        $items = collect();

        if (Schema::hasTable('admin_activity_logs')) {
            $items = $items->merge(DB::table('admin_activity_logs as l')
                ->leftJoin('users as u', 'u.id_user', '=', 'l.admin_user_id')
                ->orderByDesc('l.created_at')->limit(50)
                ->get(['l.module', 'l.event_type', 'l.description', 'l.created_at', 'u.full_name as actor'])
                ->map(fn ($r) => (object) ['module' => $r->module, 'event' => $r->event_type, 'description' => $r->description, 'actor' => $r->actor ?: 'Admin POLAR', 'created_at' => $r->created_at]));
        }

        if (Schema::hasTable('users')) {
            $items = $items->merge(DB::table('users')->orderByDesc('created_at')->limit(12)
                ->get(['full_name', 'role', 'created_at'])
                ->map(fn ($r) => (object) ['module' => 'Pengguna', 'event' => 'PENDAFTARAN', 'description' => $r->full_name.' membuat akun '.$r->role.'.', 'actor' => $r->full_name, 'created_at' => $r->created_at]));
        }
        if (Schema::hasTable('jobs') && Schema::hasTable('companies')) {
            $items = $items->merge(DB::table('jobs as j')->join('companies as c', 'c.id_company', '=', 'j.id_company')
                ->orderByDesc('j.created_at')->limit(12)->get(['j.title', 'j.status', 'j.created_at', 'c.company_name'])
                ->map(fn ($r) => (object) ['module' => 'Lowongan', 'event' => strtoupper((string) $r->status), 'description' => $r->company_name.' menambahkan lowongan '.$r->title.'.', 'actor' => $r->company_name, 'created_at' => $r->created_at]));
        }
        if (Schema::hasTable('orders') && Schema::hasTable('clients')) {
            $items = $items->merge(DB::table('orders as o')->join('clients as c', 'c.id_client', '=', 'o.id_client')
                ->orderByDesc('o.created_at')->limit(12)->get(['o.id_order', 'o.status', 'o.price', 'o.created_at', 'c.client_name'])
                ->map(fn ($r) => (object) ['module' => 'Proyek', 'event' => strtoupper((string) $r->status), 'description' => $r->client_name.' membuat pesanan #PRJ-'.$r->id_order.' senilai Rp '.number_format((float) $r->price, 0, ',', '.').'.', 'actor' => $r->client_name, 'created_at' => $r->created_at]));
        }

        $filtered = $this->filterCollection($items, ['module', 'event', 'description', 'actor']);
        $filtered = $filtered->sortByDesc(fn ($r) => strtotime((string) $r->created_at))->values();
        return [$this->paginateCollection($filtered), [
            ['label' => 'Waktu', 'key' => 'created_at'], ['label' => 'Modul', 'key' => 'module'], ['label' => 'Aktivitas', 'key' => 'description'], ['label' => 'Aktor / Sumber', 'key' => 'actor'], ['label' => 'Status', 'key' => 'event'],
        ], [['label' => 'Entri aktivitas', 'value' => $filtered->count()]], 'Aktivitas pendaftaran, lowongan, dan pesanan ditampilkan dari timestamp data yang tersedia. Log tindakan Admin akan tercatat setelah migrasi admin_activity_logs dijalankan.'];
    }

    private function notificationData(): array
    {
        if (!Schema::hasTable('notifications')) return [collect(), [], [], 'Tabel notifications belum tersedia.'];
        $query = DB::table('notifications as n')->leftJoin('users as u', 'u.id_user', '=', 'n.id_user')
            ->select(['n.id_notification', 'n.title', 'n.message', 'n.type', 'n.is_read', 'n.created_at', 'u.full_name', 'u.role', 'u.email'])
            ->selectRaw("CASE WHEN n.is_read = 1 THEN 'Dibaca' ELSE 'Belum dibaca' END as read_label")
            ->orderByDesc('n.created_at');
        if ($this->search !== '') $query->where(fn ($q) => $q->where('n.title', 'like', '%'.$this->search.'%')->orWhere('n.message', 'like', '%'.$this->search.'%')->orWhere('u.full_name', 'like', '%'.$this->search.'%'));
        $total = (clone $query)->count();
        $unread = DB::table('notifications')->where('is_read', 0)->count();
        return [$query->paginate(15), [
            ['label' => 'Tanggal', 'key' => 'created_at'], ['label' => 'Notifikasi', 'key' => 'title'], ['label' => 'Pesan', 'key' => 'message'], ['label' => 'Penerima', 'key' => 'full_name'], ['label' => 'Role', 'key' => 'role'], ['label' => 'Jenis', 'key' => 'type'], ['label' => 'Status', 'key' => 'read_label'],
        ], [['label' => 'Total notifikasi', 'value' => $total], ['label' => 'Belum dibaca', 'value' => $unread]], 'Pusat ini menampilkan notifikasi yang tersimpan untuk seluruh penerima. Admin tidak mengubah status baca milik akun mahasiswa/perusahaan/klien.' ];
    }

    private function studentData(): array
    {
        if (!Schema::hasTable('students')) return [collect(), [], [], 'Tabel students belum tersedia.'];
        $query = DB::table('students as s')->join('users as u', 'u.id_user', '=', 's.id_user')
            ->leftJoinSub(DB::table('student_portfolios')->selectRaw('id_student, COUNT(*) as portfolio_count')->groupBy('id_student'), 'pf', function ($join) {
                $join->on('pf.id_student', '=', DB::raw('CAST(s.id_student AS CHAR)'));
            })
            ->select(['s.id_student', 's.name', 's.student_number', 's.phone', 's.created_at', 'u.email', 'u.full_name', 'pf.portfolio_count'])
            ->orderByDesc('s.created_at');
        if ($this->search !== '') $query->where(fn ($q) => $q->where('s.name', 'like', '%'.$this->search.'%')->orWhere('s.student_number', 'like', '%'.$this->search.'%')->orWhere('u.email', 'like', '%'.$this->search.'%'));
        $total = (clone $query)->count();
        return [$query->paginate(15), [
            ['label' => 'ID', 'key' => 'id_student'], ['label' => 'Mahasiswa', 'key' => 'name'], ['label' => 'NIM', 'key' => 'student_number'], ['label' => 'Email', 'key' => 'email'], ['label' => 'Telepon', 'key' => 'phone'], ['label' => 'Portofolio', 'key' => 'portfolio_count'], ['label' => 'Terdaftar', 'key' => 'created_at'],
        ], [['label' => 'Mahasiswa terdaftar', 'value' => $total]], 'Data berasal dari tabel students dan users. Jumlah portofolio dihitung dari student_portfolios berdasarkan id_student.' ];
    }

    private function companyData(): array
    {
        if (!Schema::hasTable('companies')) return [collect(), [], [], 'Tabel companies belum tersedia.'];
        $query = DB::table('companies as c')->join('users as u', 'u.id_user', '=', 'c.id_user');
        if (Schema::hasTable('company_profile_details')) {
            $query->leftJoin('company_profile_details as p', 'p.id_company', '=', 'c.id_company');
        }
        if (Schema::hasTable('company_verifications')) {
            $latestVerification = DB::table('company_verifications')->selectRaw('id_company, MAX(id_verification) as latest_id')->groupBy('id_company');
            $query->leftJoinSub($latestVerification, 'lv', fn ($join) => $join->on('lv.id_company', '=', 'c.id_company'))
                ->leftJoin('company_verifications as v', 'v.id_verification', '=', 'lv.latest_id');
        }
        if (Schema::hasTable('company_legal_documents')) {
            $query->leftJoinSub(DB::table('company_legal_documents')->selectRaw('id_company, COUNT(*) as document_count')->groupBy('id_company'), 'docs', fn ($join) => $join->on('docs.id_company', '=', 'c.id_company'));
        }
        $query->select([
            'c.id_company', 'c.company_name', 'c.address', 'c.phone', 'c.website', 'c.created_at',
            'u.full_name as pic_name', 'u.email',
            Schema::hasTable('company_profile_details') && Schema::hasColumn('company_profile_details', 'industry_sector') ? 'p.industry_sector' : DB::raw('NULL as industry_sector'),
            Schema::hasTable('company_profile_details') && Schema::hasColumn('company_profile_details', 'ownership_type') ? 'p.ownership_type' : DB::raw('NULL as ownership_type'),
            Schema::hasTable('company_verifications') ? DB::raw("COALESCE(v.verification_status, 'PENDING') as verification_status") : DB::raw("'UNVERIFIED' as verification_status"),
            Schema::hasTable('company_legal_documents') ? 'docs.document_count' : DB::raw('0 as document_count'),
        ])->orderByDesc('c.created_at');
        if ($this->search !== '') $query->where(fn ($q) => $q->where('c.company_name', 'like', '%'.$this->search.'%')->orWhere('u.full_name', 'like', '%'.$this->search.'%')->orWhere('u.email', 'like', '%'.$this->search.'%')->orWhere('c.address', 'like', '%'.$this->search.'%'));
        $total = (clone $query)->count();
        return [$query->paginate(15), [
            ['label' => 'ID', 'key' => 'id_company'], ['label' => 'Perusahaan', 'key' => 'company_name'], ['label' => 'Domisili', 'key' => 'address'], ['label' => 'PIC', 'key' => 'pic_name'], ['label' => 'Email', 'key' => 'email'], ['label' => 'Bidang Industri', 'key' => 'industry_sector'], ['label' => 'Dokumen', 'key' => 'document_count'], ['label' => 'Status Legalitas', 'key' => 'verification_status'],
        ], [['label' => 'Mitra terdaftar', 'value' => $total]], 'Status legalitas diambil dari catatan verifikasi terbaru pada company_verifications.' ];
    }

    private function reportData(): array
    {
        $items = collect();
        if (Schema::hasTable('student_issue_reports')) {
            $items = $items->merge(DB::table('student_issue_reports as r')->leftJoin('students as s', function ($join) {
                $join->on('s.student_number', '=', 'r.id_student')->orOn(DB::raw('CAST(s.id_student AS CHAR)'), '=', 'r.id_student');
            })->orderByDesc('r.created_at')->limit(100)->get(['r.ticket_code', 'r.category', 'r.subject', 'r.chronology', 'r.status', 'r.priority', 'r.created_at', 's.name as reporter', 'r.id_order'])
                ->map(fn ($r) => (object) ['ticket' => $r->ticket_code, 'category' => $r->category, 'subject' => $r->subject, 'description' => $r->chronology, 'status' => $r->status, 'priority' => $r->priority, 'created_at' => $r->created_at, 'reporter' => $r->reporter ?: 'Mahasiswa', 'source' => 'Mahasiswa', 'reference' => $r->id_order ? 'Order #'.$r->id_order : '—']));
        }
        if (Schema::hasTable('company_issue_reports')) {
            $items = $items->merge(DB::table('company_issue_reports as r')->join('companies as c', 'c.id_company', '=', 'r.id_company')->orderByDesc('r.created_at')->limit(100)->get(['r.ticket_code', 'r.category', 'r.subject', 'r.chronology', 'r.status', 'r.priority', 'r.created_at', 'c.company_name', 'r.id_job'])
                ->map(fn ($r) => (object) ['ticket' => $r->ticket_code, 'category' => $r->category, 'subject' => $r->subject, 'description' => $r->chronology, 'status' => $r->status, 'priority' => $r->priority, 'created_at' => $r->created_at, 'reporter' => $r->company_name, 'source' => 'Perusahaan', 'reference' => $r->id_job ? 'Job #'.$r->id_job : '—']));
        }
        if (Schema::hasTable('client_support_tickets')) {
            $items = $items->merge(DB::table('client_support_tickets as r')->join('clients as c', 'c.id_client', '=', 'r.id_client')->orderByDesc('r.created_at')->limit(100)->get(['r.ticket_code', 'r.category', 'r.subject', 'r.chronology', 'r.status', 'r.priority', 'r.created_at', 'c.client_name', 'r.id_order'])
                ->map(fn ($r) => (object) ['ticket' => $r->ticket_code, 'category' => $r->category, 'subject' => $r->subject, 'description' => $r->chronology, 'status' => $r->status, 'priority' => $r->priority, 'created_at' => $r->created_at, 'reporter' => $r->client_name, 'source' => 'Klien', 'reference' => $r->id_order ? 'Order #'.$r->id_order : '—']));
        }
        if (Schema::hasTable('issue_reports')) {
            $linkedReportIds = collect();
            foreach (['company_issue_reports', 'client_support_tickets'] as $sourceTable) {
                if (Schema::hasTable($sourceTable) && Schema::hasColumn($sourceTable, 'id_issue_report')) {
                    $linkedReportIds = $linkedReportIds->merge(DB::table($sourceTable)->whereNotNull('id_issue_report')->pluck('id_issue_report'));
                }
            }
            $generalReports = DB::table('issue_reports as r')->leftJoin('users as u', 'u.id_user', '=', 'r.id_user');
            if ($linkedReportIds->isNotEmpty()) $generalReports->whereNotIn('r.id_issue_report', $linkedReportIds->unique()->values());
            $items = $items->merge($generalReports->orderByDesc('r.created_at')->limit(100)->get(['r.id_issue_report', 'r.description', 'r.status', 'r.created_at', 'u.full_name', 'u.role'])
                ->map(fn ($r) => (object) ['ticket' => 'ISS-'.$r->id_issue_report, 'category' => 'Laporan umum', 'subject' => 'Laporan pengguna', 'description' => $r->description, 'status' => $r->status, 'priority' => 'NORMAL', 'created_at' => $r->created_at, 'reporter' => $r->full_name ?: 'Pengguna', 'source' => $r->role ?: 'Umum', 'reference' => '—']));
        }
        $items = $this->filterCollection($items, ['ticket', 'category', 'subject', 'description', 'reporter', 'source', 'status']);
        $items = $items->sortByDesc(fn ($r) => strtotime((string) $r->created_at))->values();
        $open = $items->filter(fn ($r) => !in_array(strtoupper((string) $r->status), ['RESOLVED', 'CLOSED', 'COMPLETED'], true))->count();
        return [$this->paginateCollection($items), [
            ['label' => 'Tiket', 'key' => 'ticket'], ['label' => 'Kategori', 'key' => 'category'], ['label' => 'Subjek', 'key' => 'subject'], ['label' => 'Pelapor', 'key' => 'reporter'], ['label' => 'Sumber', 'key' => 'source'], ['label' => 'Prioritas', 'key' => 'priority'], ['label' => 'Status', 'key' => 'status'], ['label' => 'Dibuat', 'key' => 'created_at'],
        ], [['label' => 'Total tiket', 'value' => $items->count()], ['label' => 'Belum selesai', 'value' => $open]], 'Laporan dihimpun dari student_issue_reports, company_issue_reports, client_support_tickets, dan issue_reports tanpa menggandakan record antar tabel.'];
    }

    private function administratorData(): array
    {
        if (!Schema::hasTable('admins')) return [collect(), [], [], 'Tabel admins belum tersedia.'];
        $query = DB::table('admins as a')->join('users as u', 'u.id_user', '=', 'a.id_user')
            ->select(['a.id_admin', 'a.id_user', 'u.full_name', 'u.email', 'u.phone', 'u.created_at', 'a.created_at as admin_since'])
            ->orderBy('a.id_admin');
        if ($this->search !== '') $query->where(fn ($q) => $q->where('u.full_name', 'like', '%'.$this->search.'%')->orWhere('u.email', 'like', '%'.$this->search.'%'));
        $total = (clone $query)->count();
        return [$query->paginate(15), [
            ['label' => 'ID Admin', 'key' => 'id_admin'], ['label' => 'ID User', 'key' => 'id_user'], ['label' => 'Nama', 'key' => 'full_name'], ['label' => 'Email', 'key' => 'email'], ['label' => 'Telepon', 'key' => 'phone'], ['label' => 'Terdaftar', 'key' => 'admin_since'],
        ], [['label' => 'Administrator', 'value' => $total]], 'Data administrator berasal dari tabel admins yang terhubung ke users.' ];
    }

    private function filterCollection(Collection $items, array $keys): Collection
    {
        if ($this->search === '') return $items;
        $needle = mb_strtolower($this->search);
        return $items->filter(function ($item) use ($keys, $needle) {
            foreach ($keys as $key) {
                if (str_contains(mb_strtolower((string) data_get($item, $key)), $needle)) return true;
            }
            return false;
        })->values();
    }

    private function paginateCollection(Collection $items): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        $perPage = 15;
        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }
}
