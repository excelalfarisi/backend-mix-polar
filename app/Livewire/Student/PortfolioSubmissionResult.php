<?php

namespace App\Livewire\Student;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortfolioSubmissionResult extends Component
{
    // Do not name this property $portfolio: Livewire maps the route parameter
    // {portfolio} to matching public properties before mount(), causing a type error.
    public array $portfolioData = [];
    public array $student = [];
    public string $resultType = 'submitted';
    public string $submittedAt = '';
    public bool $coverAvailable = false;

    public function mount(int $portfolio, string $type): void
    {
        abort_unless(in_array($type, ['submitted', 'updated'], true), 404);
        $this->resultType = $type;

        $student = $this->currentStudent();
        abort_unless($student, 403);

        $record = DB::table('student_portfolios')
            ->where('id_portfolio', $portfolio)
            ->where('id_student', (string) $student->id_student)
            ->where('publication_status', 'PUBLISHED')
            ->first();
        abort_unless($record, 404);

        $this->portfolioData = (array) $record;
        $this->submittedAt = (string) ($record->updated_at ?? $record->created_at);
        $this->coverAvailable = ! empty($record->thumbnail_path)
            && Storage::disk('local')->exists($record->thumbnail_path);

        $user = DB::table('users')->where('id_user', $student->id_user)->first();
        $this->student = [
            'name' => (string) (($user->full_name ?? null) ?: ($student->name ?? 'Mahasiswa POLAR')),
            'student_number' => (string) ($student->student_number ?? 'Belum tersedia'),
        ];
    }

    public function downloadReport(): StreamedResponse
    {
        $student = $this->currentStudent();
        abort_unless($student, 403);

        $record = DB::table('student_portfolios')
            ->where('id_portfolio', (int) ($this->portfolioData['id_portfolio'] ?? 0))
            ->where('id_student', (string) $student->id_student)
            ->where('publication_status', 'PUBLISHED')
            ->first();
        abort_unless($record, 404);

        $path = $record->report_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }

    private function currentStudent(): ?object
    {
        $userId = null;
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'STUDENT', 403);
            $userId = $user->id_user ?? $user->getAuthIdentifier();
        } elseif (app()->environment('local')) {
            $userId = DB::table('users')
                ->where('email', config('polar.demo_student_email', 'demo.student@polar.test'))
                ->value('id_user');
        }

        return $userId
            ? DB::table('students')->where('id_user', $userId)->first()
            : null;
    }

    public function render()
    {
        return view('livewire.student.portfolio-submission-result')
            ->layout('layouts.student', ['activeMenu' => 'account', 'pageTitle' => $this->resultType === 'updated' ? 'Pembaruan Portofolio' : 'Portofolio Terbit']);
    }
}
