<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ResolvesAdmin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class StudentDetail extends Component
{
    use ResolvesAdmin;

    public string $studentId = '';
    public array $student = [];
    public array $documents = [];
    public array $portfolios = [];
    public array $skills = [];

    public function mount(string $studentId): void
    {
        $this->requireAdmin();
        abort_unless(Schema::hasTable('students') && Schema::hasTable('users'), 404);

        $record = DB::table('students')->where('id_student', $studentId)->first();
        abort_unless($record, 404, 'Data mahasiswa tidak ditemukan.');
        $this->studentId = (string) $record->id_student;
        $user = DB::table('users')->where('id_user', $record->id_user)->first();
        $profile = Schema::hasTable('student_profile_details')
            ? DB::table('student_profile_details')->where('id_student', $this->studentId)->first()
            : null;
        $row = (array) $record;
        $this->student = [
            'id' => $this->studentId,
            'name' => (string) (($user->full_name ?? null) ?: ($record->name ?? 'Mahasiswa POLAR')),
            'npm' => (string) ($record->student_number ?? 'Belum tersedia'),
            'email' => (string) ($user->email ?? '—'),
            'phone' => (string) ($record->phone ?? $user->phone ?? '—'),
            'program' => $this->firstValue($row, ['program_study', 'study_program', 'program_name', 'prodi', 'major', 'department', 'student_major']),
            'semester' => $this->firstValue($row, ['semester_label', 'semester', 'current_semester', 'semester_number', 'semester_level']),
            'cohort' => $this->firstValue($row, ['cohort', 'angkatan', 'entry_year', 'admission_year', 'year_of_entry']),
            'ipk' => $this->firstValue($row, ['ipk', 'gpa', 'grade_point_average']),
            'sks' => $this->firstValue($row, ['completed_sks', 'total_sks', 'sks_completed', 'sks']),
            'advisor' => $this->firstValue($row, ['advisor_name', 'academic_advisor', 'dosen_pa', 'lecturer_name']),
            'academic_status' => $this->firstValue($row, ['academic_status', 'status_akademik', 'student_status']) ?: 'Data akademik tercatat',
            'domicile' => (string) ($profile->domicile ?? '—'),
            'bio' => (string) ($profile->bio ?? $record->bio ?? ''),
            'whatsapp' => (string) ($profile->whatsapp_number ?? ''),
            'cv_url' => (string) ($record->cv_url ?? ''),
        ];

        $this->loadDocuments($record);
        $this->loadPortfolios();
        $this->loadSkills();
    }

    private function firstValue(array $row, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && trim((string) $row[$key]) !== '') return trim((string) $row[$key]);
        }
        return '';
    }

    private function loadDocuments(object $record): void
    {
        $items = collect();
        if (Schema::hasTable('student_documents')) {
            $query = DB::table('student_documents')->where('id_student', $this->studentId);
            if (Schema::hasColumn('student_documents', 'created_at')) $query->orderByDesc('created_at');
            elseif (Schema::hasColumn('student_documents', 'id_student_document')) $query->orderByDesc('id_student_document');
            $items = $query->get();
        }

        $hasCvDocument = $items->contains(fn ($doc) => strtoupper((string) ($doc->document_type ?? '')) === 'CV');
        if (! $hasCvDocument && ! empty($record->cv_url)) {
            $items->prepend((object) [
                'id_student_document' => null,
                'document_type' => 'CV',
                'file_name' => 'Curriculum Vitae (CV)',
                'file_url' => $record->cv_url,
                'verification_status' => 'TERCATAT',
                'verification_note' => null,
                'verified_at' => null,
                'created_at' => null,
            ]);
        }

        $this->documents = $items->map(function ($doc): array {
            $type = strtoupper((string) ($doc->document_type ?? 'DOKUMEN'));
            $label = match (true) {
                str_contains($type, 'TRANSCRIPT'), str_contains($type, 'TRANSKRIP') => 'Transkrip Akademik',
                str_contains($type, 'RECOMMEND'), str_contains($type, 'REKOMEND') => 'Surat Rekomendasi',
                str_contains($type, 'INTEGRITY'), str_contains($type, 'PAKTA') => 'Pakta Integritas',
                str_contains($type, 'CERT'), str_contains($type, 'SERTIF') => 'Sertifikat Kompetensi',
                $type === 'CV' => 'Curriculum Vitae (CV)',
                default => ucwords(strtolower(str_replace(['_', '-'], ' ', $type))),
            };
            $status = strtoupper((string) ($doc->verification_status ?? 'PENDING'));
            return [
                'id' => $doc->id_student_document ?? null,
                'type' => $type,
                'label' => $label,
                'name' => (string) ($doc->file_name ?? $label),
                'file_url' => (string) ($doc->file_url ?? ''),
                'status' => $status,
                'note' => (string) ($doc->verification_note ?? ''),
                'verified_at' => $doc->verified_at ?? null,
                'created_at' => $doc->created_at ?? null,
            ];
        })->values()->all();
    }

    private function loadPortfolios(): void
    {
        if (! Schema::hasTable('student_portfolios')) return;
        $query = DB::table('student_portfolios')->where('id_student', $this->studentId);
        if (Schema::hasColumn('student_portfolios', 'updated_at')) $query->orderByDesc('updated_at');
        elseif (Schema::hasColumn('student_portfolios', 'created_at')) $query->orderByDesc('created_at');
        $rows = $query->get();

        $mediaCounts = collect();
        if ($rows->isNotEmpty() && Schema::hasTable('student_portfolio_media') && Schema::hasColumn('student_portfolio_media', 'id_portfolio')) {
            $portfolioIds = $rows->pluck('id_portfolio')->all();
            $mediaCounts = DB::table('student_portfolio_media')->whereIn('id_portfolio', $portfolioIds)->selectRaw('id_portfolio, COUNT(*) as total')->groupBy('id_portfolio')->pluck('total', 'id_portfolio');
        }
        $this->portfolios = $rows->map(function ($row) use ($mediaCounts): array {
            return [
                'id' => (int) $row->id_portfolio,
                'title' => (string) ($row->title ?? 'Portofolio Mahasiswa'),
                'category' => (string) ($row->category ?? 'Portofolio'),
                'execution_type' => (string) ($row->execution_type ?? ''),
                'client_name' => (string) ($row->client_name ?? ''),
                'period' => (string) ($row->period_label ?? ''),
                'summary' => (string) ($row->summary ?? ''),
                'tech_stack' => collect(preg_split('/[,;\n]+/', (string) ($row->tech_stack ?? '')))->map(fn ($v) => trim($v))->filter()->take(6)->values()->all(),
                'figma_url' => (string) ($row->figma_url ?? ''),
                'github_url' => (string) ($row->github_url ?? ''),
                'demo_url' => (string) ($row->demo_url ?? ''),
                'report_path' => (string) ($row->report_path ?? ''),
                'publication_status' => strtoupper((string) ($row->publication_status ?? 'DRAFT')),
                'review_score' => $row->review_score ?? null,
                'media_count' => (int) ($mediaCounts[$row->id_portfolio] ?? 0),
            ];
        })->values()->all();
    }

    private function loadSkills(): void
    {
        if (! Schema::hasTable('student_skills') || ! Schema::hasTable('skills')) return;
        if (! Schema::hasColumn('student_skills', 'id_student') || ! Schema::hasColumn('student_skills', 'id_skill') || ! Schema::hasColumn('skills', 'id_skill')) return;
        $nameColumn = Schema::hasColumn('skills', 'name') ? 'name' : (Schema::hasColumn('skills', 'skill_name') ? 'skill_name' : null);
        if (! $nameColumn) return;
        $this->skills = DB::table('student_skills as ss')->join('skills as sk', 'sk.id_skill', '=', 'ss.id_skill')
            ->where('ss.id_student', $this->studentId)->orderBy('sk.'.$nameColumn)->limit(30)->pluck('sk.'.$nameColumn)->map(fn ($v) => (string) $v)->all();
    }

    public function render()
    {
        $admin = $this->requireAdmin();
        return view('livewire.admin.student-detail')
            ->layout('layouts.admin', [
                'activeMenu' => 'mahasiswa-alumni',
                'pageTitle' => 'Berkas Akademik & Portofolio Mahasiswa',
                'adminUser' => $admin,
            ]);
    }
}
