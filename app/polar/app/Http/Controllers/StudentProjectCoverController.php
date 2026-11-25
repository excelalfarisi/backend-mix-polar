<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class StudentProjectCoverController
{
    public function show(int $order)
    {
        abort_unless(Schema::hasTable('order_project_cover_media'), 404);

        $userId = null;
        if (Auth::check()) {
            $user = Auth::user();
            abort_unless(($user->role ?? null) === 'STUDENT', 403);
            $userId = $user->id_user ?? $user->getAuthIdentifier();
        } elseif (app()->environment('local')) {
            $userId = DB::table('users')
                ->where('email', config('polar.demo_student_email', 'demo.student@polar.test'))
                ->where('role', 'STUDENT')
                ->value('id_user');
        }

        abort_unless($userId, 403);
        $studentId = DB::table('students')->where('id_user', $userId)->value('id_student');
        abort_unless($studentId, 403);

        $ownsOrder = DB::table('orders')
            ->where('id_order', $order)
            ->where('id_student', $studentId)
            ->exists();
        abort_unless($ownsOrder, 404);

        $cover = DB::table('order_project_cover_media')
            ->where('id_order', $order)
            ->where('id_student', (string) $studentId)
            ->first();
        abort_unless($cover && $cover->image_path && Storage::disk('local')->exists($cover->image_path), 404);

        $absolutePath = Storage::disk('local')->path($cover->image_path);
        $mime = mime_content_type($absolutePath) ?: 'application/octet-stream';
        abort_unless(str_starts_with($mime, 'image/'), 404);

        return response()->file($absolutePath, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
