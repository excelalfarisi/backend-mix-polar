<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FreelanceMarketplaceDeliveryController extends Controller
{
    public function download(int $delivery): StreamedResponse
    {
        $record = DB::table('student_freelance_marketplace_deliveries as d')
            ->join('student_freelance_marketplace_orders as o', 'o.id_marketplace_order', '=', 'd.marketplace_order_id')
            ->where('d.id_delivery', $delivery)
            ->first([
                'd.submission_file_path',
                'd.submission_file_name',
                'o.seller_student_id',
                'o.buyer_type',
                'o.buyer_student_id',
                'o.buyer_company_id',
                'o.buyer_client_id',
                'o.order_code',
            ]);

        abort_unless($record && filled($record->submission_file_path), 404, 'File hasil pekerjaan tidak ditemukan.');
        abort_unless($this->mayAccess($record), 403, 'Kamu tidak memiliki izin mengunduh hasil pesanan ini.');
        abort_unless(Storage::disk('local')->exists($record->submission_file_path), 404, 'File hasil sudah tidak tersedia.');

        $downloadName = trim((string) $record->submission_file_name) ?: basename($record->submission_file_path);
        return Storage::disk('local')->download($record->submission_file_path, $downloadName);
    }

    private function mayAccess(object $order): bool
    {
        $user = Auth::user();
        $role = strtoupper((string) ($user->role ?? ''));
        $userId = $user ? (int) ($user->id_user ?? $user->getAuthIdentifier()) : null;

        // Match the existing local demo-user fallback used by the marketplace.
        if (! $userId && app()->environment('local')) {
            $role = strtoupper((string) request()->query('as', ''));
            if (! in_array($role, ['STUDENT', 'COMPANY', 'CLIENT'], true)) {
                return false;
            }
            $email = match ($role) {
                'STUDENT' => config('polar.demo_student_email', 'demo.student@polar.test'),
                'CLIENT' => config('polar.demo_client_email', 'demo.project.pahawang@polar.test'),
                default => config('polar.demo_company_email', 'demo.company.telkom@polar.test'),
            };
            $userId = DB::table('users')->where('email', $email)->where('role', $role)->value('id_user');
        }

        if (! $userId) return false;

        if ($role === 'STUDENT') {
            $studentId = DB::table('students')->where('id_user', $userId)->value('id_student');
            return $studentId !== null && (
                (string) $studentId === (string) $order->seller_student_id
                || ($order->buyer_type === 'STUDENT' && (string) $studentId === (string) ($order->buyer_student_id ?? ''))
            );
        }

        if ($role === 'COMPANY' && $order->buyer_type === 'COMPANY') {
            $companyId = DB::table('companies')->where('id_user', $userId)->value('id_company');
            return $companyId !== null && (string) $companyId === (string) ($order->buyer_company_id ?? '');
        }

        if ($role === 'CLIENT' && $order->buyer_type === 'CLIENT') {
            $clientId = DB::table('clients')->where('id_user', $userId)->value('id_client');
            return $clientId !== null && (string) $clientId === (string) ($order->buyer_client_id ?? '');
        }

        return false;
    }
}
