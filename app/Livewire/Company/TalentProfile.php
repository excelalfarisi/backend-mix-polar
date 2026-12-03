<?php

namespace App\Livewire\Company;

use App\Support\CompanyAccountPhoto;
use App\Support\CompanyLogoUrl;
use App\Support\StudentProfilePhoto;
use App\Services\StudentPublicProfileData;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class TalentProfile extends Component
{
    public string $studentId;
    public string $activeTab = 'portfolio';
    public string $search = '';
    public string $notice = '';
    private ?int $companyId = null;
    private ?int $companyUserId = null;
    private array $companyData = [];

    public function mount(string $student): void
    {
        $this->studentId = $student;
        $this->resolveCompany();
        abort_unless(DB::table('students')->where('id_student', $this->studentId)->exists(), 404);
    }

    private function resolveCompany(): void
    {
        abort_unless(Schema::hasTable('companies') && Schema::hasTable('users'), 503);
        $userId = null;
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'COMPANY', 403);
            $userId = (int) ($user->id_user ?? $user->getAuthIdentifier());
        } elseif (app()->environment('local')) {
            $userId = DB::table('users')->where('email', config('polar.demo_company_email', 'demo.company.telkom@polar.test'))->where('role', 'COMPANY')->value('id_user');
        }
        abort_unless($userId, 403, 'Silakan masuk menggunakan akun perusahaan.');
        $company = DB::table('companies as c')->join('users as u', 'u.id_user', '=', 'c.id_user')
            ->where('c.id_user', $userId)->first(['c.id_company', 'c.company_name', 'c.address', 'c.logo', 'c.updated_at', 'u.full_name as pic_name']);
        abort_unless($company, 403, 'Profil perusahaan belum terdaftar.');
        $this->companyId = (int) $company->id_company;
        $this->companyUserId = $userId;
        $picPhotoPath = Schema::hasTable('company_account_profiles')
            ? DB::table('company_account_profiles')->where('id_company', $this->companyId)->where('id_user', $userId)->value('profile_photo')
            : null;
        $verification = Schema::hasTable('company_verifications')
            ? DB::table('company_verifications')->where('id_company', $this->companyId)->orderByDesc('id_verification')->value('verification_status')
            : null;
        $this->companyData = [
            'id' => $this->companyId,
            'user_id' => $userId,
            'name' => (string) $company->company_name,
            'address' => (string) ($company->address ?? ''),
            'logo' => $company->logo,
            'logo_url' => CompanyLogoUrl::make($company->logo ?? null, $this->companyId, $company->updated_at ?? null),
            'pic_photo_url' => CompanyAccountPhoto::url($picPhotoPath, $this->companyId, $userId),
            'pic_name' => (string) ($company->pic_name ?? 'PIC Perusahaan'),
            'verification_status' => (string) ($verification ?? 'BELUM DIVERIFIKASI'),
            'verified' => $verification === 'APPROVED',
        ];
    }

    private function ensureCompany(): void
    {
        if (! $this->companyId || $this->companyData === []) $this->resolveCompany();
    }

    public function setTab(string $tab): void
    {
        abort_unless(in_array($tab, ['portfolio', 'skills', 'history', 'documents'], true), 422);
        $this->activeTab = $tab;
    }

    public function toggleSaved(): void
    {
        $this->ensureCompany();
        abort_unless(Schema::hasTable('company_saved_talents'), 503, 'Jalankan migration Pencarian Talenta terlebih dahulu.');
        $query = DB::table('company_saved_talents')->where('id_company', $this->companyId)->where('id_student', $this->studentId);
        if ($query->exists()) {
            $query->delete();
            $this->notice = 'Kandidat dihapus dari daftar tersimpan.';
        } else {
            DB::table('company_saved_talents')->insert(['id_company' => $this->companyId, 'id_student' => $this->studentId, 'created_at' => now()]);
            $this->notice = 'Kandidat berhasil disimpan.';
        }
    }

    public function startChat(): void
    {
        $this->ensureCompany();
        if (! Schema::hasTable('conversations') || ! Schema::hasTable('conversation_participants')) {
            $this->notice = 'Fitur chat belum aktif. Import database/polar_messages_support.sql terlebih dahulu.';
            return;
        }
        $student = DB::table('students as s')->join('users as u', 'u.id_user', '=', 's.id_user')
            ->where('s.id_student', $this->studentId)->where('u.role', 'STUDENT')->first(['s.id_student', 's.id_user', 's.name', 'u.full_name', 'u.email']);
        abort_unless($student, 404);
        $partnerId = (int) $student->id_user;

        $existing = DB::table('conversation_participants as mine')
            ->join('conversation_participants as other', 'other.id_conversation', '=', 'mine.id_conversation')
            ->where('mine.id_user', $this->companyUserId)->where('other.id_user', $partnerId)
            ->value('mine.id_conversation');

        if ($existing) {
            $conversationId = (int) $existing;
        } else {
            $conversationId = DB::transaction(function () use ($student, $partnerId): int {
                $now = now();
                $conversationColumns = Schema::getColumnListing('conversations');
                $conversation = ['created_at' => $now, 'updated_at' => $now];
                if (in_array('context_type', $conversationColumns, true)) $conversation['context_type'] = 'TALENT';
                if (in_array('context_id', $conversationColumns, true) && is_numeric($this->studentId)) $conversation['context_id'] = (int) $this->studentId;
                if (in_array('context_label', $conversationColumns, true)) $conversation['context_label'] = 'Pencarian Talenta · '.($student->full_name ?: $student->name);
                $id = (int) DB::table('conversations')->insertGetId($conversation);
                $companyName = (string) ($this->companyData['name'] ?? 'Mitra POLAR');
                DB::table('conversation_participants')->insert([
                    ['id_conversation' => $id, 'id_user' => $this->companyUserId, 'participant_type' => 'RECRUITER', 'display_name' => $this->companyData['pic_name'], 'organization_name' => $companyName, 'avatar_label' => 'HR', 'is_primary_contact' => 1, 'created_at' => $now, 'updated_at' => $now],
                    ['id_conversation' => $id, 'id_user' => $partnerId, 'participant_type' => 'STUDENT', 'display_name' => $student->full_name ?: $student->name, 'organization_name' => 'Mahasiswa POLAR', 'avatar_label' => 'ST', 'is_primary_contact' => 0, 'created_at' => $now, 'updated_at' => $now],
                ]);
                return $id;
            });
        }

        session()->put('polar.company.selected_conversation', $conversationId);
        $this->redirect(route('company.messages'), navigate: true);
    }

    private function firstValue(array $row, array $keys): string
    {
        foreach ($keys as $key) if (isset($row[$key]) && trim((string) $row[$key]) !== '') return trim((string) $row[$key]);
        return '';
    }

    private function studentData(): array
    {
        $this->ensureCompany();
        $query = DB::table('students as s')->join('users as u', 'u.id_user', '=', 's.id_user')
            ->where('s.id_student', $this->studentId)->where('u.role', 'STUDENT');
        $record = $query->first();
        abort_unless($record, 404, 'Profil mahasiswa tidak ditemukan.');
        $row = (array) $record;
        $profile = Schema::hasTable('student_profile_details') ? DB::table('student_profile_details')->where('id_student', $this->studentId)->first() : null;
        $documents = Schema::hasTable('student_documents') ? DB::table('student_documents')->where('id_student', $this->studentId)->orderBy('document_type')->get() : collect();
        $portfolios = Schema::hasTable('student_portfolios')
            ? DB::table('student_portfolios')->where('id_student', $this->studentId)->where('publication_status', 'PUBLISHED')->orderByDesc('updated_at')->get()
            : collect();
        $skills = collect();
        if (Schema::hasTable('student_skills') && Schema::hasTable('skills')) {
            $skills = DB::table('student_skills as ss')->join('skills as sk', 'sk.id_skill', '=', 'ss.id_skill')
                ->where('ss.id_student', $this->studentId)->orderBy('sk.name')->get(['sk.name']);
        }
        $techSkills = collect($portfolios)->flatMap(fn ($item) => preg_split('/[,;\n]+/', (string) ($item->tech_stack ?? '')))
            ->map(fn ($item) => trim($item))->filter()->unique()->values();
        $skillNames = $skills->pluck('name')->merge($techSkills)->filter()->unique()->values();
        $scoreValues = $portfolios->pluck('review_score')->filter(fn ($value) => $value !== null)->map(fn ($value) => (float) $value);
        $cvDocument = $documents->first(fn ($doc) => strtoupper((string) $doc->document_type) === 'CV');
        $transcript = $documents->filter(fn ($doc) => str_contains(strtoupper((string) $doc->document_type), 'TRANSKRIP') || str_contains(strtoupper((string) $doc->document_type), 'AKADEMIK'));

        $partnerships = collect();
        if (Schema::hasTable('customer_offers') && Schema::hasColumn('customer_offers', 'id_student')) {
            $historyQuery = DB::table('customer_offers as offer')->where('offer.id_student', $this->studentId);
            if (Schema::hasTable('clients')) $historyQuery->leftJoin('clients as client', 'client.id_client', '=', 'offer.id_client')->addSelect('client.client_name');
            else $historyQuery->addSelect(DB::raw('NULL as client_name'));
            $partnerships = $historyQuery->orderByDesc('offer.created_at')->limit(20)->get([
                'offer.id_offer', 'offer.title', 'offer.status', 'offer.price', 'offer.created_at', 'client_name',
            ]);
        }

        $student = [
            'id' => $this->studentId,
            'name' => (string) (($record->full_name ?? '') ?: ($record->name ?? 'Mahasiswa POLAR')),
            'npm' => $this->firstValue($row, ['student_number']) ?: 'Belum tersedia',
            'program' => $this->firstValue($row, ['program_study', 'study_program', 'program_name', 'prodi', 'major']),
            'semester' => $this->firstValue($row, ['semester', 'current_semester', 'semester_number', 'semester_label']),
            'ipk' => $this->firstValue($row, ['ipk', 'gpa', 'grade_point_average']),
            'advisor' => $this->firstValue($row, ['advisor_name', 'academic_advisor', 'dosen_pa', 'lecturer_name']),
            'email' => (string) ($record->email ?? ''),
            'phone' => $this->firstValue($row, ['phone']),
            'whatsapp' => (string) ($profile->whatsapp_number ?? ''),
            'industry_email' => (string) ($profile->industry_email ?? ''),
            'domicile' => (string) ($profile->domicile ?? ''),
            'bio' => (string) (($profile->bio ?? '') ?: ($record->bio ?? '')),
            'photo' => (string) ($record->profile_photo ?? ''),
            'photo_url' => StudentProfilePhoto::url($record->profile_photo ?? null, $this->studentId),
            'cv' => (string) (($record->cv_url ?? '') ?: ($cvDocument->file_url ?? '')),
            'cv_document' => $cvDocument,
            'portfolio_count' => $portfolios->count(),
            'portfolio_score' => $scoreValues->isNotEmpty() ? round($scoreValues->avg(), 1) : null,
            'verified_docs' => $documents->filter(fn ($doc) => in_array(strtoupper((string) $doc->verification_status), ['VERIFIED', 'APPROVED', 'DEMO'], true))->count(),
        ];
        $isSaved = Schema::hasTable('company_saved_talents') && DB::table('company_saved_talents')->where('id_company', $this->companyId)->where('id_student', $this->studentId)->exists();

        return compact('student', 'portfolios', 'documents', 'transcript', 'skillNames', 'partnerships', 'isSaved');
    }

    public function render()
    {
        $this->ensureCompany();
        $data = app(StudentPublicProfileData::class)->build($this->studentId);
        $data['showCompanyActions'] = true;
        $data['isSaved'] = Schema::hasTable('company_saved_talents')
            && DB::table('company_saved_talents')
                ->where('id_company', $this->companyId)
                ->where('id_student', $this->studentId)
                ->exists();
        $data['notice'] = $this->notice;

        return view('livewire.shared.student-public-profile', $data)->layout('layouts.company', [
            'activeMenu' => 'talent',
            'pageTitle' => 'Profil Talenta',
            'companyData' => $this->companyData,
        ]);
    }
}
