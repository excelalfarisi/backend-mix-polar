<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentPortfolioAssetController
{
    public function thumbnail(int $portfolio): BinaryFileResponse
    {
        $record = DB::table('student_portfolios')->where('id_portfolio', $portfolio)->first();
        abort_unless($record && $record->thumbnail_path, 404);
        $this->authorizePrivateOrPublished($record);

        return $this->imageResponse($record->thumbnail_path);
    }

    public function report(int $portfolio): StreamedResponse
    {
        $record = DB::table('student_portfolios')
            ->where('id_portfolio', $portfolio)
            ->where('publication_status', 'PUBLISHED')
            ->first();
        abort_unless($record && $record->report_path && Storage::disk('local')->exists($record->report_path), 404);

        return Storage::disk('local')->download($record->report_path, basename($record->report_path));
    }

    public function revisionThumbnail(int $portfolio, int $revision): BinaryFileResponse
    {
        $record = DB::table('student_portfolios')->where('id_portfolio', $portfolio)->first();
        abort_unless($record, 404);
        $studentId = $this->currentStudentId();
        abort_unless($studentId !== null && (string) $studentId === (string) $record->id_student, 403);

        $revisionRow = DB::table('student_portfolio_revisions')
            ->where('id_revision', $revision)
            ->where('id_portfolio', $portfolio)
            ->first();
        abort_unless($revisionRow && $revisionRow->status === 'PENDING_REVIEW', 404);

        $payload = json_decode((string) $revisionRow->payload, true) ?: [];
        abort_unless(! empty($payload['thumbnail_path']), 404);

        return $this->imageResponse($payload['thumbnail_path']);
    }

    public function media(int $portfolio, int $media): BinaryFileResponse
    {
        abort_unless(Schema::hasTable('student_portfolio_media'), 404);
        abort_unless(DB::table('student_portfolios')->where('id_portfolio', $portfolio)->exists(), 404);
        $record = DB::table('student_portfolios')->where('id_portfolio', $portfolio)->first();
        $item = DB::table('student_portfolio_media')
            ->where('id_media', $media)
            ->where('id_portfolio', $portfolio)
            ->first();
        abort_unless($item, 404);
        $this->authorizePrivateOrPublished($record);

        return $this->imageResponse($item->media_path);
    }

    private function authorizePrivateOrPublished(object $portfolio): void
    {
        if ($portfolio->publication_status === 'PUBLISHED') {
            return;
        }

        $studentId = $this->currentStudentId();
        abort_unless($studentId !== null && (string) $studentId === (string) $portfolio->id_student, 403);
    }

    private function currentStudentId(): ?string
    {
        $userId = null;
        if (Auth::check()) {
            $user = Auth::user();
            if (($user->role ?? null) !== 'STUDENT') {
                return null;
            }
            $userId = $user->id_user ?? $user->getAuthIdentifier();
        } elseif (app()->environment('local')) {
            $userId = DB::table('users')
                ->where('email', config('polar.demo_student_email', 'demo.student@polar.test'))
                ->value('id_user');
        }

        if (! $userId) {
            return null;
        }

        $studentId = DB::table('students')->where('id_user', $userId)->value('id_student');
        return $studentId !== null ? (string) $studentId : null;
    }

    private function imageResponse(string $path): BinaryFileResponse
    {
        abort_unless(Storage::disk('local')->exists($path), 404);
        $absolutePath = Storage::disk('local')->path($path);
        $mime = mime_content_type($absolutePath) ?: 'application/octet-stream';
        abort_unless(str_starts_with($mime, 'image/'), 404);

        return response()->file($absolutePath, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
