<?php

namespace App\Http\Controllers\Api\V1\Chat;

use App\Http\Controllers\Api\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ChatController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id_user;
        $perPage = min(max((int) $request->integer('per_page', 15), 1), 100);

        $paginator = DB::table('conversations as c')
            ->join('conversation_participants as mine', 'mine.id_conversation', '=', 'c.id_conversation')
            ->join('conversation_participants as other', function ($join): void {
                $join->on('other.id_conversation', '=', 'c.id_conversation')->whereColumn('other.id_user', '<>', 'mine.id_user');
            })
            ->join('users as partner', 'partner.id_user', '=', 'other.id_user')
            ->where('mine.id_user', $userId)
            ->select([
                'c.id_conversation', 'c.context_type', 'c.context_id', 'c.context_label', 'c.updated_at',
                'other.id_user as partner_user_id', 'other.display_name', 'other.organization_name',
                'partner.full_name as partner_full_name', 'partner.role as partner_role',
            ])
            ->orderByDesc('c.updated_at')
            ->paginate($perPage);

        return $this->collection($paginator, 'Daftar percakapan');
    }

    public function messages(Request $request, int $conversation): JsonResponse
    {
        $userId = (int) $request->user()->id_user;
        $this->assertAccess($conversation, $userId);

        $perPage = min(max((int) $request->integer('per_page', 30), 1), 100);
        $paginator = DB::table('messages')
            ->where('id_conversation', $conversation)
            ->orderByDesc('sent_at')
            ->orderByDesc('id_message')
            ->paginate($perPage);

        DB::table('messages')->where('id_conversation', $conversation)->where('id_user', '<>', $userId)->whereNull('read_at')->update(['read_at' => now()]);
        DB::table('conversation_participants')->where('id_conversation', $conversation)->where('id_user', $userId)->update(['last_read_at' => now(), 'updated_at' => now()]);

        return $this->collection($paginator, 'Riwayat pesan');
    }

    public function send(Request $request, int $conversation): JsonResponse
    {
        $userId = (int) $request->user()->id_user;
        $this->assertAccess($conversation, $userId);

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,doc,docx,xls,xlsx,png,jpg,jpeg,zip', 'max:10240'],
        ]);

        $text = trim((string) ($validated['message'] ?? ''));
        if ($text === '' && ! $request->hasFile('attachment')) {
            return response()->json(['success' => false, 'message' => 'Pesan atau lampiran diperlukan.', 'errors' => (object) []], 422);
        }

        $attachmentPath = null;
        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $file = $validated['attachment'];
            $attachmentName = $file->getClientOriginalName();
            $path = $file->storePublicly('polar-message-attachments', 'public');
            $attachmentPath = Storage::disk('public')->url($path);
        }

        $messageId = (int) DB::table('messages')->insertGetId([
            'id_conversation' => $conversation,
            'id_user' => $userId,
            'message' => $text !== '' ? $text : 'Lampiran',
            'attachment_url' => $attachmentPath,
            'sent_at' => now(),
            'read_at' => null,
        ], 'id_message');

        DB::table('conversations')->where('id_conversation', $conversation)->update(['updated_at' => now()]);

        return $this->success(DB::table('messages')->where('id_message', $messageId)->first(), 'Pesan terkirim', 201);
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id_user;
        $conversationIds = DB::table('conversation_participants')->where('id_user', $userId)->pluck('id_conversation');
        $count = DB::table('messages')->whereIn('id_conversation', $conversationIds)->where('id_user', '<>', $userId)->whereNull('read_at')->count();

        return $this->success(['unread_count' => $count], 'Jumlah pesan belum dibaca');
    }

    private function assertAccess(int $conversation, int $userId): void
    {
        abort_unless(DB::table('conversation_participants')->where('id_conversation', $conversation)->where('id_user', $userId)->exists(), 403, 'Anda tidak memiliki akses ke percakapan ini.');
    }
}
