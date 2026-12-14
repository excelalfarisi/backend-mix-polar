<?php

namespace App\Http\Controllers\Api\V1\Shared;

use App\Http\Controllers\Api\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);
        if (! Schema::hasTable('notifications')) {
            return $this->success([], 'Data notifikasi');
        }

        $paginator = DB::table('notifications')
            ->where('id_user', $request->user()->id_user)
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        return $this->collection($paginator, 'Data notifikasi');
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $count = 0;
        if (Schema::hasTable('notifications') && Schema::hasColumn('notifications', 'is_read')) {
            $count = (int) DB::table('notifications')
                ->where('id_user', $request->user()->id_user)
                ->where('is_read', 0)
                ->count();
        }

        return $this->success(['unread_count' => $count], 'Jumlah notifikasi belum dibaca');
    }

    public function markRead(Request $request, int $notification): JsonResponse
    {
        if (! Schema::hasTable('notifications')) {
            return response()->json(['success' => false, 'message' => 'Notifikasi tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $idColumn = $this->notificationIdColumn();
        if (! $idColumn) {
            return response()->json(['success' => false, 'message' => 'Notifikasi tidak didukung.', 'errors' => (object) []], 404);
        }

        $updates = ['is_read' => 1];
        if (Schema::hasColumn('notifications', 'read_at')) {
            $updates['read_at'] = now();
        }

        $updated = DB::table('notifications')
            ->where($idColumn, $notification)
            ->where('id_user', $request->user()->id_user)
            ->update($updates);

        if (! $updated) {
            return response()->json(['success' => false, 'message' => 'Notifikasi tidak ditemukan.', 'errors' => (object) []], 404);
        }

        return $this->success(null, 'Notifikasi ditandai dibaca');
    }

    public function markAllRead(Request $request): JsonResponse
    {
        if (Schema::hasTable('notifications') && Schema::hasColumn('notifications', 'is_read')) {
            $updates = ['is_read' => 1];
            if (Schema::hasColumn('notifications', 'read_at')) {
                $updates['read_at'] = now();
            }
            DB::table('notifications')->where('id_user', $request->user()->id_user)->update($updates);
        }

        return $this->success(null, 'Seluruh notifikasi ditandai dibaca');
    }

    private function notificationIdColumn(): ?string
    {
        foreach (['id_notification', 'notification_id', 'id'] as $column) {
            if (Schema::hasColumn('notifications', $column)) {
                return $column;
            }
        }

        return null;
    }
}
