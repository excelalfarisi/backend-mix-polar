<?php

namespace App\Livewire\Student;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class PortfolioCollection extends Component
{
    public array $student = [];
    public array $portfolios = [];
    public int $publishedCount = 0;
    public ?float $averageReviewScore = null;

    public function mount(string $student): void
    {
        abort_unless(Schema::hasTable('student_portfolios'), 404);

        $studentRecord = DB::table('students')->where('id_student', $student)->first();
        abort_unless($studentRecord, 404);

        $user = DB::table('users')->where('id_user', $studentRecord->id_user)->first();
        $profile = Schema::hasTable('student_profile_details')
            ? DB::table('student_profile_details')->where('id_student', $student)->first()
            : null;

        $studentData = (array) $studentRecord;
        $this->student = [
            'id_student' => (string) $studentRecord->id_student,
            'name' => (string) (($user->full_name ?? null) ?: ($studentRecord->name ?? 'Mahasiswa POLAR')),
            'student_number' => (string) ($studentRecord->student_number ?? 'Belum tersedia'),
            'program' => $this->firstValue($studentData, ['program_study', 'study_program', 'program_name', 'prodi', 'major']),
            'bio' => (string) ($profile->bio ?? ''),
        ];

        $rows = DB::table('student_portfolios')
            ->where('id_student', $student)
            ->where('publication_status', 'PUBLISHED')
            ->orderByDesc('updated_at')
            ->orderByDesc('created_at')
            ->get();

        abort_unless($rows->isNotEmpty(), 404);

        $this->publishedCount = $rows->count();
        $scores = $rows->pluck('review_score')->filter(fn ($score) => $score !== null);
        $this->averageReviewScore = $scores->isNotEmpty() ? (float) $scores->avg() : null;

        $this->portfolios = $rows->map(function ($row): array {
            $data = (array) $row;
            $data['thumbnail_available'] = ! empty($row->thumbnail_path)
                && Storage::disk('local')->exists($row->thumbnail_path);
            $data['technologies'] = collect(preg_split('/[,;\n]+/', (string) ($row->tech_stack ?? '')))
                ->map(fn ($item) => trim($item))->filter()->take(5)->values()->all();
            return $data;
        })->all();
    }

    private function firstValue(array $row, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && trim((string) $row[$key]) !== '') return trim((string) $row[$key]);
        }
        return '';
    }

    public function render()
    {
        return view('livewire.student.portfolio-collection')
            ->layout('layouts.student', ['activeMenu' => 'account', 'pageTitle' => 'Semua Portofolio Mahasiswa']);
    }
}
