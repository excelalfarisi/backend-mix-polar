<?php

namespace App\Http\Controllers\Api\V1\Chat;

use App\Http\Controllers\Api\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ChatController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        $userId = (int) $request->user()->id_user;
        $perPage = min(max((int) $request->integer('per_page', 30), 1), 100);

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
                DB::raw('(SELECT m.message FROM messages m WHERE m.id_conversation = c.id_conversation ORDER BY m.sent_at DESC, m.id_message DESC LIMIT 1) as last_message'),
                DB::raw('(SELECT m.sent_at FROM messages m WHERE m.id_conversation = c.id_conversation ORDER BY m.sent_at DESC, m.id_message DESC LIMIT 1) as last_message_at'),
                DB::raw("(SELECT COUNT(*) FROM messages m WHERE m.id_conversation = c.id_conversation AND m.id_user <> {$userId} AND m.read_at IS NULL) as unread_count"),
            ])
            ->orderByDesc('c.updated_at')
            ->paginate($perPage);

        return $this->collection($paginator, 'Daftar percakapan');
    }

    public function start(Request $request): JsonResponse
    {
        $user = $request->user();
        $userId = (int) $user->id_user;

        $validated = $request->validate([
            'recipient_id' => ['nullable', 'integer'],
            'student_id' => ['nullable', 'integer'],
            'context_type' => ['nullable', 'string', 'max:50'],
            'context_id' => ['nullable', 'integer'],
            'context_label' => ['nullable', 'string', 'max:255'],
        ]);

        $partnerUserId = isset($validated['recipient_id']) ? (int) $validated['recipient_id'] : null;
        if (! $partnerUserId && isset($validated['student_id'])) {
            $partnerUserId = (int) (DB::table('students')->where('id_student', (int) $validated['student_id'])->value('id_user') ?? 0);
        }

        if (! $partnerUserId || $partnerUserId === $userId) {
            return response()->json(['success' => false, 'message' => 'Penerima percakapan tidak valid.', 'errors' => (object) []], 422);
        }

        $partner = DB::table('users')->where('id_user', $partnerUserId)->first(['id_user', 'full_name', 'role']);
        if (! $partner) {
            return response()->json(['success' => false, 'message' => 'Pengguna tujuan tidak ditemukan.', 'errors' => (object) []], 404);
        }

        $existing = DB::table('conversation_participants as mine')
            ->join('conversation_participants as other', 'other.id_conversation', '=', 'mine.id_conversation')
            ->where('mine.id_user', $userId)
            ->where('other.id_user', $partnerUserId)
            ->value('mine.id_conversation');

        if ($existing) {
            return $this->success([
                'id_conversation' => (int) $existing,
                'is_new' => false,
                'partner' => $partner,
            ], 'Percakapan ditemukan');
        }

        $now = now();
        $mineOrg = match (strtoupper((string) $user->role)) {
            'COMPANY' => (string) (DB::table('companies')->where('id_user', $userId)->value('company_name') ?: 'Perusahaan Mitra POLAR'),
            'CLIENT' => 'Klien POLAR',
            'STUDENT' => 'Mahasiswa POLAR',
            default => 'POLAR',
        };
        $partnerOrg = match (strtoupper((string) $partner->role)) {
            'COMPANY' => (string) (DB::table('companies')->where('id_user', $partnerUserId)->value('company_name') ?: 'Perusahaan Mitra POLAR'),
            'CLIENT' => 'Klien POLAR',
            'STUDENT' => 'Mahasiswa POLAR',
            default => 'POLAR',
        };

        $conversationId = DB::transaction(function () use ($user, $userId, $partner, $partnerUserId, $mineOrg, $partnerOrg, $validated, $now): int {
            $conversationColumns = Schema::getColumnListing('conversations');
            $row = ['created_at' => $now, 'updated_at' => $now];
            if (in_array('context_type', $conversationColumns, true)) {
                $row['context_type'] = $validated['context_type'] ?? 'DIRECT';
            }
            if (in_array('context_id', $conversationColumns, true) && isset($validated['context_id'])) {
                $row['context_id'] = (int) $validated['context_id'];
            }
            if (in_array('context_label', $conversationColumns, true)) {
                $row['context_label'] = $validated['context_label'] ?? ('Percakapan · '.$partner->full_name);
            }
            $id = (int) DB::table('conversations')->insertGetId($row);

            DB::table('conversation_participants')->insert([
                [
                    'id_conversation' => $id,
                    'id_user' => $userId,
                    'participant_type' => strtoupper((string) $user->role) === 'COMPANY' ? 'RECRUITER' : strtoupper((string) $user->role),
                    'display_name' => $user->full_name,
                    'organization_name' => $mineOrg,
                    'avatar_label' => strtoupper(substr((string) $user->full_name, 0, 2) ?: 'PL'),
                    'is_primary_contact' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'id_conversation' => $id,
                    'id_user' => $partnerUserId,
                    'participant_type' => strtoupper((string) $partner->role) === 'COMPANY' ? 'RECRUITER' : strtoupper((string) $partner->role),
                    'display_name' => $partner->full_name,
                    'organization_name' => $partnerOrg,
                    'avatar_label' => strtoupper(substr((string) $partner->full_name, 0, 2) ?: 'PL'),
                    'is_primary_contact' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);

            return $id;
        });

        return $this->success([
            'id_conversation' => $conversationId,
            'is_new' => true,
            'partner' => $partner,
        ], 'Percakapan dibuat', 201);
    }

    public function markRead(Request $request, int $conversation): JsonResponse
    {
        $userId = (int) $request->user()->id_user;
        $this->assertAccess($conversation, $userId);

        DB::table('messages')->where('id_conversation', $conversation)->where('id_user', '<>', $userId)->whereNull('read_at')->update(['read_at' => now()]);
        DB::table('conversation_participants')->where('id_conversation', $conversation)->where('id_user', $userId)->update(['last_read_at' => now(), 'updated_at' => now()]);

        return $this->success(null, 'Percakapan ditandai telah dibaca');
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
