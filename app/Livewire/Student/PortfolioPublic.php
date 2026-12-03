<?php

namespace App\Livewire\Student;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class PortfolioPublic extends Component
{
    public array $portfolioData = [];
    public array $student = [];
    public array $gallery = [];
    public array $techStack = [];
    public int $publishedCount = 0;
    public bool $coverAvailable = false;

    public function mount(int $portfolio): void
    {
        abort_unless(Schema::hasTable('student_portfolios'), 404);

        $record = DB::table('student_portfolios')
            ->where('id_portfolio', $portfolio)
            ->where('publication_status', 'PUBLISHED')
            ->first();

        abort_unless($record, 404);
        $this->portfolioData = (array) $record;
        $this->coverAvailable = ! empty($record->thumbnail_path)
            && Storage::disk('local')->exists($record->thumbnail_path);

        $student = DB::table('students')->where('id_student', $record->id_student)->first();
        $user = $student
            ? DB::table('users')->where('id_user', $student->id_user)->first()
            : null;
        $profile = Schema::hasTable('student_profile_details')
            ? DB::table('student_profile_details')->where('id_student', $record->id_student)->first()
            : null;

        $studentData = (array) ($student ?? []);
        $this->student = [
            'id_student' => (string) $record->id_student,
            'name' => (string) (($user->full_name ?? null) ?: ($student->name ?? 'Mahasiswa POLAR')),
            'student_number' => (string) ($student->student_number ?? 'Belum tersedia'),
            'program' => $this->firstValue($studentData, ['program_study', 'study_program', 'program_name', 'prodi', 'major']),
            'semester' => $this->firstValue($studentData, ['semester_label', 'semester', 'current_semester', 'semester_number']),
            'ipk' => $this->firstValue($studentData, ['ipk', 'gpa', 'grade_point_average']),
            'advisor' => $this->firstValue($studentData, ['advisor_name', 'academic_advisor', 'dosen_pa', 'lecturer_name']),
            'bio' => (string) ($profile->bio ?? ''),
        ];

        $this->techStack = collect(preg_split('/[,;\n]+/', (string) ($record->tech_stack ?? '')))
            ->map(fn ($item) => trim($item))
            ->filter()
            ->values()
            ->all();

        if (Schema::hasTable('student_portfolio_media')) {
            $this->gallery = DB::table('student_portfolio_media')
                ->where('id_portfolio', $portfolio)
                ->orderBy('sort_order')
                ->get()
                ->filter(fn ($item) => $item->media_path && Storage::disk('local')->exists($item->media_path))
                ->map(fn ($item) => (array) $item)
                ->all();
        }

        $this->publishedCount = DB::table('student_portfolios')
            ->where('id_student', $record->id_student)
            ->where('publication_status', 'PUBLISHED')
            ->count();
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
        return view('livewire.student.portfolio-public')
            ->layout('layouts.student', ['activeMenu' => 'account', 'pageTitle' => 'Portofolio Publik']);
    }
}
