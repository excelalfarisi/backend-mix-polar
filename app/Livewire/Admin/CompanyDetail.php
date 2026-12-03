<?php

namespace App\Livewire\Admin;

use App\Livewire\Admin\Concerns\ResolvesAdmin;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;

class CompanyDetail extends Component
{
    use ResolvesAdmin;

    public string $companyId = '';
    public array $company = [];
    public array $legalDocuments = [];
    public array $programs = [];

    public function mount(string $id): void
    {
        $this->requireAdmin();
        abort_unless(Schema::hasTable('companies'), 404, 'Tabel perusahaan tidak tersedia.');
        abort_unless(Schema::hasColumn('companies', 'id_company') && Schema::hasColumn('companies', 'company_name'), 503, 'Struktur tabel companies belum lengkap.');

        $query = DB::table('companies as c');
        $hasUserJoin = Schema::hasTable('users')
            && Schema::hasColumn('companies', 'id_user')
            && Schema::hasColumn('users', 'id_user');
        if ($hasUserJoin) {
            $query->leftJoin('users as u', 'u.id_user', '=', 'c.id_user');
        }

        $select = ['c.id_company', 'c.company_name'];
        foreach (['id_user', 'address', 'phone', 'website', 'logo', 'description', 'created_at'] as $column) {
            if (Schema::hasColumn('companies', $column)) $select[] = 'c.'.$column;
        }
        if ($hasUserJoin && Schema::hasColumn('users', 'full_name')) $select[] = 'u.full_name as pic_name';
        if ($hasUserJoin && Schema::hasColumn('users', 'email')) $select[] = 'u.email as pic_email';
        if ($hasUserJoin && Schema::hasColumn('users', 'phone')) $select[] = 'u.phone as user_phone';

        $record = $query->where('c.id_company', $id)->first($select);
        abort_unless($record, 404, 'Perusahaan tidak ditemukan.');
        $this->companyId = (string) $record->id_company;

        $profile = Schema::hasTable('company_profile_details')
            && Schema::hasColumn('company_profile_details', 'id_company')
            ? DB::table('company_profile_details')->where('id_company', $id)->first()
            : null;

        $verification = null;
        $verifiedBy = '';
        if (Schema::hasTable('company_verifications') && Schema::hasColumn('company_verifications', 'id_company')) {
            $verificationQuery = DB::table('company_verifications')->where('id_company', $id);
            if (Schema::hasColumn('company_verifications', 'id_verification')) {
                $verificationQuery->orderByDesc('id_verification');
            } elseif (Schema::hasColumn('company_verifications', 'verified_at')) {
                $verificationQuery->orderByDesc('verified_at');
            }
            $verification = $verificationQuery->first();

            if ($verification && isset($verification->verified_by) && $verification->verified_by !== null && $verification->verified_by !== '') {
                $verifiedBy = (string) $verification->verified_by;
                if (is_numeric($verification->verified_by) && Schema::hasTable('users')
                    && Schema::hasColumn('users', 'id_user') && Schema::hasColumn('users', 'full_name')) {
                    $verifiedBy = (string) (DB::table('users')->where('id_user', $verification->verified_by)->value('full_name') ?: $verifiedBy);
                }
            }
        }

        $ownership = (string) ($profile->ownership_type ?? '');
        $status = strtoupper((string) ($verification->verification_status ?? 'BELUM DIVERIFIKASI'));
        $this->company = [
            'id' => (int) $record->id_company,
            'name' => (string) $record->company_name,
            'address' => (string) ($record->address ?? 'Alamat belum dicatat'),
            'phone' => (string) ($record->phone ?? $record->user_phone ?? ''),
            'website' => (string) ($record->website ?? ''),
            'logo_url' => $this->assetUrl((string) ($record->logo ?? '')),
            'description' => (string) ($record->description ?? ''),
            'pic_name' => (string) ($record->pic_name ?? 'PIC belum dicatat'),
            'pic_email' => (string) ($record->pic_email ?? ''),
            'industry' => (string) ($profile->industry_sector ?? 'Bidang industri belum dicatat'),
            'ownership' => $ownership ?: 'Jenis kepemilikan belum dicatat',
            'employee_scale' => (string) ($profile->employee_scale ?? ''),
            'operational_area' => (string) ($profile->operational_area ?? ''),
            'founded_period' => (string) ($profile->founded_period ?? ''),
            'vision' => (string) ($profile->vision ?? ''),
            'mission' => (string) ($profile->mission ?? ''),
            'work_culture' => $this->toList($profile->work_culture ?? null),
            'collaboration_focus' => $this->toList($profile->collaboration_focus ?? null),
            'verification_status' => $status,
            'verified_at' => $verification->verified_at ?? null,
            'verified_by' => $verifiedBy,
            'accreditation' => (string) ($this->firstAvailableValue($profile, ['accreditation_level', 'accreditation_status', 'accreditation']) ?? ''),
            'mou_number' => null,
            'mou_valid_until' => null,
        ];

        if (Schema::hasTable('company_legal_documents') && Schema::hasColumn('company_legal_documents', 'id_company')) {
            $docsQuery = DB::table('company_legal_documents')->where('id_company', $id);
            if (Schema::hasColumn('company_legal_documents', 'document_type')) $docsQuery->orderBy('document_type');
            $docs = $docsQuery->get();
            $this->legalDocuments = $docs->map(function ($doc): array {
                $url = (string) ($doc->document_url ?? '');
                return [
                    'id' => $doc->id_company_document ?? null,
                    'type' => (string) ($doc->document_type ?? 'Dokumen legalitas'),
                    'number' => (string) ($doc->document_number ?? ''),
                    'status' => strtoupper((string) ($doc->verification_status ?? 'PENDING')),
                    'valid_until' => $doc->valid_until ?? null,
                    'url' => !empty($doc->id_company_document) ? route('company.legal-documents.show', ['company' => $id, 'document' => $doc->id_company_document], false) : null,
                ];
            })->all();

            $mou = collect($this->legalDocuments)->first(function (array $doc): bool {
                $type = Str::lower($doc['type']);
                return Str::contains($type, ['mou', 'nota kesepahaman', 'perjanjian kerja sama', 'pks']);
            });
            $this->company['mou_number'] = $mou['number'] ?? null;
            $this->company['mou_valid_until'] = $mou['valid_until'] ?? null;
        }

        $this->programs = $this->loadPrograms((int) $id);
    }

    private function loadPrograms(int $companyId): array
    {
        if (! Schema::hasTable('jobs')
            || ! Schema::hasColumn('jobs', 'id_job')
            || ! Schema::hasColumn('jobs', 'id_company')) {
            return [];
        }

        $query = DB::table('jobs as j')->where('j.id_company', $companyId);
        $hasJobDetails = Schema::hasTable('job_details')
            && Schema::hasColumn('job_details', 'id_job');
        if ($hasJobDetails) {
            $query->leftJoin('job_details as d', 'd.id_job', '=', 'j.id_job');
        }

        $select = ['j.id_job'];
        foreach (['title', 'status', 'description', 'requirements', 'location', 'job_type', 'salary_min', 'salary_max', 'deadline', 'id_job_category'] as $column) {
            if (Schema::hasColumn('jobs', $column)) $select[] = 'j.'.$column;
        }
        $jobDetailColumns = [
            'quota_students', 'internship_duration', 'internship_period', 'placement_address',
            'conversion_sks', 'benefits', 'responsibilities', 'recommended_majors',
            'required_competencies', 'preferred_competencies', 'work_model', 'employment_type',
            'contract_duration', 'baak_review_status', 'mentor_name', 'industry_mentor_name',
            'mentor_title', 'lecturer_name', 'academic_advisor', 'supervisor_name', 'supervisor_title',
        ];
        if ($hasJobDetails) {
            foreach ($jobDetailColumns as $column) {
                if (Schema::hasColumn('job_details', $column)) $select[] = 'd.'.$column;
            }
        }

        $hasCategory = Schema::hasTable('job_categories')
            && Schema::hasColumn('jobs', 'id_job_category')
            && Schema::hasColumn('job_categories', 'id_job_category')
            && Schema::hasColumn('job_categories', 'name');
        if ($hasCategory) {
            $query->leftJoin('job_categories as jc', 'jc.id_job_category', '=', 'j.id_job_category');
            $select[] = 'jc.name as category_name';
        }

        if (Schema::hasColumn('jobs', 'created_at')) $query->orderByDesc('j.created_at');
        else $query->orderByDesc('j.id_job');

        return $query->limit(12)->get($select)->map(function ($job): array {
            $mentorName = (string) ($job->mentor_name ?? $job->industry_mentor_name ?? $job->supervisor_name ?? '');
            $mentorTitle = (string) ($job->mentor_title ?? $job->supervisor_title ?? '');
            $lecturerName = (string) ($job->lecturer_name ?? $job->academic_advisor ?? '');

            return [
                'id' => (int) $job->id_job,
                'title' => (string) ($job->title ?? 'Program kerja sama'),
                'status' => strtoupper((string) ($job->status ?? '—')),
                'description' => (string) ($job->description ?? $job->requirements ?? ''),
                'location' => (string) ($job->placement_address ?? $job->location ?? ''),
                'job_type' => (string) ($job->job_type ?? ''),
                'category_name' => (string) ($job->category_name ?? ''),
                'salary_min' => $job->salary_min ?? null,
                'salary_max' => $job->salary_max ?? null,
                'deadline' => $job->deadline ?? null,
                'quota' => $job->quota_students ?? null,
                'duration' => (string) ($job->internship_duration ?? $job->contract_duration ?? ''),
                'period' => (string) ($job->internship_period ?? ''),
                'sks' => $job->conversion_sks ?? null,
                'work_model' => (string) ($job->work_model ?? ''),
                'employment_type' => (string) ($job->employment_type ?? ''),
                'baak_status' => strtoupper((string) ($job->baak_review_status ?? '')),
                'recommended_majors' => $this->toList($job->recommended_majors ?? null),
                'required_competencies' => $this->toList($job->required_competencies ?? null),
                'preferred_competencies' => $this->toList($job->preferred_competencies ?? null),
                'responsibilities' => $this->toList($job->responsibilities ?? null),
                'benefits' => $this->toList($job->benefits ?? null),
                'mentor_name' => $mentorName,
                'mentor_title' => $mentorTitle,
                'lecturer_name' => $lecturerName,
            ];
        })->all();
    }

    private function toList(mixed $value): array
    {
        if (is_array($value)) return array_values(array_filter($value, fn ($item) => is_scalar($item) && trim((string) $item) !== ''));
        if ($value === null || $value === '') return [];
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return array_values(array_filter($decoded, fn ($item) => is_scalar($item) && trim((string) $item) !== ''));
            }
            return array_values(array_filter(array_map('trim', preg_split('/[,;\n]+/', $value) ?: []), fn ($item) => $item !== ''));
        }
        return is_scalar($value) ? [(string) $value] : [];
    }

    private function firstAvailableValue(?object $record, array $columns): mixed
    {
        if (! $record) return null;
        foreach ($columns as $column) {
            if (isset($record->{$column}) && $record->{$column} !== '') return $record->{$column};
        }
        return null;
    }

    private function assetUrl(string $value): string
    {
        if ($value === '') return '';
        if (Str::startsWith($value, ['https://', 'http://'])) return $value;
        return Storage::disk('public')->url(ltrim($value, '/'));
    }

    public function render()
    {
        $admin = $this->requireAdmin();
        return view('livewire.admin.company-detail')
            ->layout('layouts.admin', [
                'activeMenu' => 'mitra-perusahaan',
                'pageTitle' => 'Detail Mitra Perusahaan',
                'adminUser' => $admin,
            ]);
    }
}
