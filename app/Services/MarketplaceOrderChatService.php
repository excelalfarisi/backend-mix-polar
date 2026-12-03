<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

class MarketplaceOrderChatService
{
    /**
     * Create (or reopen) a private conversation for one marketplace order.
     * Only the buyer and the student who owns the service may open it.
     */
    public function ensureConversation(int $orderId, int $currentUserId): int
    {
        foreach (['student_freelance_marketplace_orders', 'students', 'users', 'conversations', 'conversation_participants', 'messages'] as $table) {
            abort_unless(Schema::hasTable($table), 503, 'Fitur chat pesanan belum siap. Jalankan php artisan migrate terlebih dahulu.');
        }

        $order = DB::table('student_freelance_marketplace_orders')
            ->where('id_marketplace_order', $orderId)
            ->first();
        abort_unless($order, 404, 'Pesanan freelance tidak ditemukan.');

        $seller = DB::table('students as s')
            ->join('users as u', 'u.id_user', '=', 's.id_user')
            ->where('s.id_student', (string) $order->seller_student_id)
            ->first(['s.id_student', 's.name', 's.student_number', 'u.id_user', 'u.full_name', 'u.role']);
        abort_unless($seller, 404, 'Akun mahasiswa penyedia jasa tidak ditemukan.');

        $buyer = $this->resolveBuyer($order);
        abort_unless($buyer, 404, 'Akun pemesan tidak ditemukan.');

        $sellerUserId = (int) $seller->id_user;
        $buyerUserId = (int) $buyer['id_user'];
        abort_unless(
            $currentUserId === $sellerUserId || $currentUserId === $buyerUserId,
            403,
            'Hanya pemesan dan mahasiswa penyedia jasa yang dapat membuka chat pesanan ini.'
        );

        return DB::transaction(function () use ($order, $seller, $buyer, $sellerUserId, $buyerUserId): int {
            $conversation = null;

            if (Schema::hasColumn('conversations', 'context_type') && Schema::hasColumn('conversations', 'context_id')) {
                $conversation = DB::table('conversations')
                    ->where('context_type', 'FREELANCE_ORDER')
                    ->where('context_id', $order->id_marketplace_order)
                    ->lockForUpdate()
                    ->first();
            } else {
                // Older installations can still reuse the pair's existing private thread.
                $conversationId = DB::table('conversation_participants as mine')
                    ->join('conversation_participants as other', 'other.id_conversation', '=', 'mine.id_conversation')
                    ->where('mine.id_user', $sellerUserId)
                    ->where('other.id_user', $buyerUserId)
                    ->value('mine.id_conversation');
                if ($conversationId) {
                    $conversation = DB::table('conversations')->where('id_conversation', $conversationId)->first();
                }
            }

            if (! $conversation) {
                $conversationValues = [
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('conversations', 'context_type')) {
                    $conversationValues['context_type'] = 'FREELANCE_ORDER';
                }
                if (Schema::hasColumn('conversations', 'context_id')) {
                    $conversationValues['context_id'] = (int) $order->id_marketplace_order;
                }
                if (Schema::hasColumn('conversations', 'context_label')) {
                    $conversationValues['context_label'] = mb_substr(trim((string) $order->order_code.' · '.(string) $order->service_title), 0, 180);
                }
                $conversationValues = $this->onlyExistingColumns('conversations', $conversationValues);
                $conversationId = (int) DB::table('conversations')->insertGetId($conversationValues, 'id_conversation');
            } else {
                $conversationId = (int) $conversation->id_conversation;
            }

            $participants = [
                [
                    'id_user' => $sellerUserId,
                    'participant_type' => 'STUDENT',
                    'display_name' => $seller->name ?: $seller->full_name ?: 'Mahasiswa POLAR',
                    'organization_name' => 'Mahasiswa POLAR'.($seller->student_number ? ' • '.$seller->student_number : ''),
                    'avatar_label' => $this->initials((string) ($seller->name ?: $seller->full_name)),
                    'is_primary_contact' => 0,
                ],
                [
                    'id_user' => $buyerUserId,
                    'participant_type' => $buyer['participant_type'],
                    'display_name' => $buyer['display_name'],
                    'organization_name' => $buyer['organization_name'],
                    'avatar_label' => $this->initials($buyer['display_name']),
                    'is_primary_contact' => 1,
                ],
            ];

            foreach ($participants as $participant) {
                $where = ['id_conversation' => $conversationId, 'id_user' => (int) $participant['id_user']];
                $exists = DB::table('conversation_participants')->where($where)->exists();
                $values = $participant + ['updated_at' => now()];
                if (! $exists) {
                    $values['created_at'] = now();
                }
                DB::table('conversation_participants')->updateOrInsert(
                    $where,
                    $this->onlyExistingColumns('conversation_participants', $values)
                );
            }

            DB::table('conversations')->where('id_conversation', $conversationId)->update(
                $this->onlyExistingColumns('conversations', ['updated_at' => now()])
            );

            return $conversationId;
        });
    }


    /**
     * Open a private conversation for a legacy freelance order stored in `orders`.
     * This complements student-service marketplace orders so both order screens
     * always provide a direct chat entry point.
     */
    public function ensureLegacyOrderConversation(int $orderId, int $currentUserId): int
    {
        foreach (['orders', 'students', 'clients', 'users', 'conversations', 'conversation_participants', 'messages'] as $table) {
            abort_unless(Schema::hasTable($table), 503, 'Fitur chat pesanan belum siap. Jalankan php artisan migrate terlebih dahulu.');
        }

        $order = DB::table('orders as o')
            ->leftJoin('customer_offers as offer', 'offer.id_offer', '=', 'o.id_offer')
            ->leftJoin('gigs as gig', 'gig.id_gig', '=', 'o.id_gig')
            ->where('o.id_order', $orderId)
            ->first([
                'o.id_order', 'o.id_student', 'o.id_client',
                DB::raw("COALESCE(offer.title, gig.title, CONCAT('Pesanan freelance #', o.id_order)) AS order_title"),
            ]);
        abort_unless($order, 404, 'Pesanan freelance tidak ditemukan.');

        $seller = DB::table('students as s')
            ->join('users as u', 'u.id_user', '=', 's.id_user')
            ->where('s.id_student', (string) $order->id_student)
            ->first(['s.id_student', 's.name', 's.student_number', 'u.id_user', 'u.full_name']);
        abort_unless($seller, 404, 'Akun mahasiswa penyedia jasa tidak ditemukan.');

        $buyer = DB::table('clients as c')
            ->join('users as u', 'u.id_user', '=', 'c.id_user')
            ->where('c.id_client', $order->id_client)
            ->first(['c.client_name', 'u.id_user', 'u.full_name']);
        abort_unless($buyer, 404, 'Akun klien pemesan tidak ditemukan.');

        $sellerUserId = (int) $seller->id_user;
        $buyerUserId = (int) $buyer->id_user;
        abort_unless(
            $currentUserId === $sellerUserId || $currentUserId === $buyerUserId,
            403,
            'Hanya mahasiswa penyedia jasa dan klien pemesan yang dapat membuka chat pesanan ini.'
        );

        $sellerName = (string) ($seller->name ?: $seller->full_name ?: 'Mahasiswa POLAR');
        $buyerName = (string) ($buyer->client_name ?: $buyer->full_name ?: 'Klien POLAR');

        return $this->persistPairConversation(
            'LEGACY_FREELANCE_ORDER',
            $orderId,
            'Pesanan #'.$orderId.' · '.(string) $order->order_title,
            $sellerUserId,
            $buyerUserId,
            [
                'id_user' => $sellerUserId,
                'participant_type' => 'STUDENT',
                'display_name' => $sellerName,
                'organization_name' => 'Mahasiswa POLAR'.($seller->student_number ? ' • '.$seller->student_number : ''),
                'avatar_label' => $this->initials($sellerName),
                'is_primary_contact' => 0,
            ],
            [
                'id_user' => $buyerUserId,
                'participant_type' => 'KLIEN_UMKM',
                'display_name' => $buyerName,
                'organization_name' => $buyerName,
                'avatar_label' => $this->initials($buyerName),
                'is_primary_contact' => 1,
            ]
        );
    }

    private function persistPairConversation(
        string $contextType,
        int $contextId,
        string $contextLabel,
        int $firstUserId,
        int $secondUserId,
        array $firstParticipant,
        array $secondParticipant
    ): int {
        return DB::transaction(function () use ($contextType, $contextId, $contextLabel, $firstUserId, $secondUserId, $firstParticipant, $secondParticipant): int {
            $conversation = null;
            if (Schema::hasColumn('conversations', 'context_type') && Schema::hasColumn('conversations', 'context_id')) {
                $conversation = DB::table('conversations')
                    ->where('context_type', $contextType)
                    ->where('context_id', $contextId)
                    ->lockForUpdate()
                    ->first();
            } else {
                $conversationId = DB::table('conversation_participants as mine')
                    ->join('conversation_participants as other', 'other.id_conversation', '=', 'mine.id_conversation')
                    ->where('mine.id_user', $firstUserId)
                    ->where('other.id_user', $secondUserId)
                    ->value('mine.id_conversation');
                if ($conversationId) {
                    $conversation = DB::table('conversations')->where('id_conversation', $conversationId)->first();
                }
            }

            if ($conversation) {
                $conversationId = (int) $conversation->id_conversation;
            } else {
                $conversationValues = ['created_at' => now(), 'updated_at' => now()];
                if (Schema::hasColumn('conversations', 'context_type')) $conversationValues['context_type'] = $contextType;
                if (Schema::hasColumn('conversations', 'context_id')) $conversationValues['context_id'] = $contextId;
                if (Schema::hasColumn('conversations', 'context_label')) $conversationValues['context_label'] = mb_substr($contextLabel, 0, 180);
                $conversationId = (int) DB::table('conversations')->insertGetId(
                    $this->onlyExistingColumns('conversations', $conversationValues),
                    'id_conversation'
                );
            }

            foreach ([$firstParticipant, $secondParticipant] as $participant) {
                $where = ['id_conversation' => $conversationId, 'id_user' => (int) $participant['id_user']];
                $exists = DB::table('conversation_participants')->where($where)->exists();
                $values = $participant + ['updated_at' => now()];
                if (! $exists) $values['created_at'] = now();
                DB::table('conversation_participants')->updateOrInsert(
                    $where,
                    $this->onlyExistingColumns('conversation_participants', $values)
                );
            }

            DB::table('conversations')->where('id_conversation', $conversationId)->update(
                $this->onlyExistingColumns('conversations', ['updated_at' => now()])
            );

            return $conversationId;
        }, 3);
    }

    private function resolveBuyer(object $order): ?array
    {
        $type = strtoupper((string) ($order->buyer_type ?? ''));

        if ($type === 'CLIENT' && ! empty($order->buyer_client_id) && Schema::hasTable('clients')) {
            $row = DB::table('clients as c')
                ->join('users as u', 'u.id_user', '=', 'c.id_user')
                ->where('c.id_client', $order->buyer_client_id)
                ->first(['c.client_name', 'u.id_user', 'u.full_name']);
            if ($row) {
                $name = (string) ($row->client_name ?: $row->full_name ?: 'Klien POLAR');
                return ['id_user' => (int) $row->id_user, 'participant_type' => 'KLIEN_UMKM', 'display_name' => $name, 'organization_name' => $name];
            }
        }

        if ($type === 'COMPANY' && ! empty($order->buyer_company_id) && Schema::hasTable('companies')) {
            $row = DB::table('companies as c')
                ->join('users as u', 'u.id_user', '=', 'c.id_user')
                ->where('c.id_company', $order->buyer_company_id)
                ->first(['c.company_name', 'u.id_user', 'u.full_name']);
            if ($row) {
                $name = (string) ($row->company_name ?: $row->full_name ?: 'Perusahaan POLAR');
                return ['id_user' => (int) $row->id_user, 'participant_type' => 'MITRA_MAGANG', 'display_name' => $name, 'organization_name' => $name];
            }
        }

        if ($type === 'STUDENT' && ! empty($order->buyer_student_id)) {
            $row = DB::table('students as s')
                ->join('users as u', 'u.id_user', '=', 's.id_user')
                ->where('s.id_student', (string) $order->buyer_student_id)
                ->first(['s.name', 's.student_number', 'u.id_user', 'u.full_name']);
            if ($row) {
                $name = (string) ($row->name ?: $row->full_name ?: 'Mahasiswa POLAR');
                return ['id_user' => (int) $row->id_user, 'participant_type' => 'STUDENT', 'display_name' => $name, 'organization_name' => 'Mahasiswa POLAR'.($row->student_number ? ' • '.$row->student_number : '')];
            }
        }

        return null;
    }

    private function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        return collect($parts)->filter()->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'PL';
    }

    private function onlyExistingColumns(string $table, array $values): array
    {
        $columns = array_flip(Schema::getColumnListing($table));
        return array_intersect_key($values, $columns);
    }
}
