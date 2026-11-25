<?php

namespace App\Livewire\Student;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class Account extends Component
{
    public string $activeTab = 'orders';
    public string $notice = '';
    public string $noticeType = 'info';

    // Editable profile fields.
    public string $fullName = '';
    public string $whatsappNumber = '';
    public string $industryEmail = '';
    public string $domicile = '';
    public string $bio = '';

    // Read-only identity / academic fields.
    public string $campusEmail = '';
    public string $studentNumber = '';
    public string $programStudy = '';
    public string $institution = '';
    public string $academicStatus = '';
    public string $semesterLabel = '';
    public string $advisorName = '';
    public bool $profileReady = false;

    public function mount(): void
    {
        $this->loadProfile();
    }

    public function setTab(string $tab): void
    {
        if (! in_array($tab, ['orders', 'profile', 'portfolio', 'help'], true)) {
            return;
        }

        $this->activeTab = $tab;

        if ($tab === 'profile') {
            $this->loadProfile();
        }
    }

    public function showNotice(string $message): void
    {
        $this->notice = $message;
        $this->noticeType = 'info';
    }

    /**
     * Reloads the local POLAR profile and academic snapshot.
     * This does not claim to call an external SIAKAD service.
     */
    public function refreshAcademicData(): void
    {
        $this->loadProfile();
        $this->notice = 'Data profil dan akademik dimuat ulang dari database POLAR. Integrasi API SIAKAD resmi belum diaktifkan.';
        $this->noticeType = 'info';
    }

    public function saveProfile(): void
    {
        $student = $this->currentStudent();

        if (! $student) {
            $this->notice = 'Data mahasiswa untuk akun ini belum ditemukan. Periksa relasi users dan students.';
            $this->noticeType = 'error';
            return;
        }

        if (! Schema::hasTable('student_profile_details')) {
            $this->notice = 'Tabel student_profile_details belum tersedia. Jalankan SQL pendukung atau migration dari paket ini terlebih dahulu.';
            $this->noticeType = 'error';
            return;
        }

        $validated = $this->validate([
            'fullName' => ['required', 'string', 'min:3', 'max:120'],
            'whatsappNumber' => ['required', 'string', 'max:25', 'regex:/^\\+?[0-9][0-9\\s().-]{7,22}$/'],
            'industryEmail' => ['nullable', 'email:rfc', 'max:191'],
            'domicile' => ['required', 'string', 'min:3', 'max:180'],
            'bio' => ['nullable', 'string', 'max:600'],
        ], [
            'fullName.required' => 'Nama lengkap wajib diisi.',
            'fullName.min' => 'Nama lengkap minimal 3 karakter.',
            'whatsappNumber.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsappNumber.regex' => 'Format nomor WhatsApp belum benar. Gunakan angka dan boleh diawali +62.',
            'industryEmail.email' => 'Email kontak industri harus berupa alamat email yang valid.',
            'domicile.required' => 'Domisili wajib diisi.',
            'bio.max' => 'Bio maksimal 600 karakter.',
        ]);

        $userId = (int) $student->id_user;
        $studentId = (string) $student->id_student;

        DB::transaction(function () use ($validated, $userId, $studentId): void {
            if (Schema::hasColumn('users', 'full_name')) {
                DB::table('users')->where('id_user', $userId)->update([
                    'full_name' => trim($validated['fullName']),
                ]);
            }

            if (Schema::hasColumn('students', 'name')) {
                DB::table('students')->where('id_student', $studentId)->update([
                    'name' => trim($validated['fullName']),
                ]);
            }

            $profileValues = [
                'whatsapp_number' => trim($validated['whatsappNumber']),
                'industry_email' => filled($validated['industryEmail']) ? trim($validated['industryEmail']) : null,
                'domicile' => trim($validated['domicile']),
                'bio' => filled($validated['bio']) ? trim($validated['bio']) : null,
                'updated_at' => now(),
            ];

            $profileExists = DB::table('student_profile_details')
                ->where('id_student', $studentId)
                ->exists();

            if ($profileExists) {
                DB::table('student_profile_details')
                    ->where('id_student', $studentId)
                    ->update($profileValues);
            } else {
                DB::table('student_profile_details')->insert($profileValues + [
                    'id_student' => $studentId,
                    'created_at' => now(),
                ]);
            }
        });

        $this->resetValidation();
        $this->loadProfile();
        $this->notice = 'Perubahan informasi profil berhasil disimpan.';
        $this->noticeType = 'success';
    }

    private function currentStudent(): ?object
    {
        $userId = null;

        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'STUDENT', 403);
            $userId = $user->getAuthIdentifier();
        } elseif (app()->environment('local')) {
            $demoEmail = config('polar.demo_student_email', 'demo.student@polar.test');
            $userId = DB::table('users')->where('email', $demoEmail)->value('id_user');
        }

        if (! $userId) {
            return null;
        }

        return DB::table('students')
            ->where('id_user', $userId)
            ->first();
    }

    private function loadProfile(): void
    {
        $student = $this->currentStudent();
        $this->profileReady = false;

        if (! $student) {
            $this->fullName = '';
            $this->campusEmail = '';
            $this->studentNumber = '';
            $this->programStudy = '';
            $this->institution = '';
            $this->academicStatus = '';
            $this->semesterLabel = '';
            $this->advisorName = '';
            $this->whatsappNumber = '';
            $this->industryEmail = '';
            $this->domicile = '';
            $this->bio = '';
            return;
        }

        $user = DB::table('users')->where('id_user', $student->id_user)->first();
        $detail = Schema::hasTable('student_profile_details')
            ? DB::table('student_profile_details')->where('id_student', (string) $student->id_student)->first()
            : null;

        $studentData = (array) $student;
        $this->fullName = (string) (($user->full_name ?? null) ?: ($student->name ?? ''));
        $this->campusEmail = (string) ($user->email ?? '');
        $this->studentNumber = (string) ($student->student_number ?? '');
        $this->programStudy = $this->firstValue($studentData, ['program_study', 'study_program', 'program_name', 'prodi', 'major']);
        $this->institution = $this->firstValue($studentData, ['institution', 'institution_name', 'university', 'campus_name']) ?: 'Politeknik Negeri Lampung';
        $this->academicStatus = $this->firstValue($studentData, ['academic_status', 'status_akademik', 'student_status']) ?: 'Data akademik tercatat';
        $semester = $this->firstValue($studentData, ['semester', 'current_semester', 'semester_number']);
        $this->semesterLabel = $semester !== '' ? 'Semester '.$semester : $this->firstValue($studentData, ['semester_label']);
        $this->advisorName = $this->firstValue($studentData, ['advisor_name', 'academic_advisor', 'dosen_pa', 'lecturer_name']);

        $this->whatsappNumber = (string) ($detail->whatsapp_number ?? '');
        $this->industryEmail = (string) ($detail->industry_email ?? '');
        $this->domicile = (string) ($detail->domicile ?? '');
        $this->bio = (string) ($detail->bio ?? '');
        $this->profileReady = true;
    }

    private function firstValue(array $row, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && trim((string) $row[$key]) !== '') {
                return trim((string) $row[$key]);
            }
        }

        return '';
    }

    public function render()
    {
        return view('livewire.student.account')
            ->layout('layouts.student', ['activeMenu' => 'account', 'pageTitle' => 'Menu & Akun']);
    }
}
