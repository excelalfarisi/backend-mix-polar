<?php

namespace App\Livewire\Student;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortfolioSubmissionResult extends Component
{
    public array $portfolio = [];
    public array $student = [];
    public string $resultType = 'submitted';
    public int $versionNumber = 1;
    public ?int $revisionId = null;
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
            ->first();
        abort_unless($record, 404);

        if ($type === 'submitted') {
            abort_unless($record->publication_status === 'PENDING_REVIEW', 404);
        } else {
            abort_unless(Schema::hasTable('student_portfolio_revisions'), 404);
            $revision = DB::table('student_portfolio_revisions')
                ->where('id_portfolio', $portfolio)
                ->where('status', 'PENDING_REVIEW')
                ->orderByDesc('version_number')
                ->first();
            abort_unless($revision, 404);
            $this->versionNumber = (int) $revision->version_number;
            $this->revisionId = (int) $revision->id_revision;
            $payload = json_decode((string) $revision->payload, true) ?: [];
            $this->portfolio = array_merge((array) $record, $payload);
            $this->portfolio['id_portfolio'] = (int) $record->id_portfolio;
            $this->submittedAt = (string) $revision->created_at;
        }

        if ($type === 'submitted') {
            $this->portfolio = (array) $record;
            $this->submittedAt = (string) ($record->updated_at ?? $record->created_at);
        }
        $this->coverAvailable = ! empty($this->portfolio['thumbnail_path'])
            && Storage::disk('local')->exists($this->portfolio['thumbnail_path']);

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
            ->where('id_portfolio', (int) ($this->portfolio['id_portfolio'] ?? 0))
            ->where('id_student', (string) $student->id_student)
            ->first();
        abort_unless($record, 404);

        $path = $record->report_path;
        if ($this->resultType === 'updated' && $this->revisionId && Schema::hasTable('student_portfolio_revisions')) {
            $revision = DB::table('student_portfolio_revisions')
                ->where('id_revision', $this->revisionId)
                ->where('id_portfolio', $record->id_portfolio)
                ->where('status', 'PENDING_REVIEW')
                ->first();
            abort_unless($revision, 404);
            $payload = json_decode((string) $revision->payload, true) ?: [];
            $path = $payload['report_path'] ?? $path;
        }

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
            ->layout('layouts.student', ['activeMenu' => 'account', 'pageTitle' => $this->resultType === 'updated' ? 'Pembaruan Portofolio' : 'Publikasi Portofolio']);
    }
}
