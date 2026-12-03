<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FreelanceDisputeEvidenceController
{
    public function show(int $evidence): BinaryFileResponse
    {
        $user = Auth::user();
        abort_unless($user && ($user->role ?? null) === 'ADMIN', 403);
        abort_unless(DB::table('admins')->where('id_user', (int) ($user->id_user ?? $user->getAuthIdentifier()))->exists(), 403);
        $record = DB::table('student_freelance_marketplace_dispute_evidence')->where('id_evidence', $evidence)->first();
        abort_unless($record && $record->file_path && Storage::disk('local')->exists($record->file_path), 404);
        return response()->file(Storage::disk('local')->path($record->file_path), [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=120',
        ]);
    }
}
