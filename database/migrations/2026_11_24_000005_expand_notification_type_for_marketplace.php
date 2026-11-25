<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications') || ! Schema::hasColumn('notifications', 'type')) {
            return;
        }

        // Existing POLAR databases may predate the marketplace and use a short
        // VARCHAR or ENUM for notifications.type. Marketplace event keys such as
        // FREELANCE_MARKETPLACE_REQUESTED need at least 80 characters.
        if (DB::connection()->getDriverName() === 'mysql') {
            $column = DB::selectOne(
                <<<'SQL'
                SELECT
                    DATA_TYPE AS data_type,
                    CHARACTER_MAXIMUM_LENGTH AS max_length,
                    IS_NULLABLE AS is_nullable,
                    COLUMN_DEFAULT AS column_default,
                    CHARACTER_SET_NAME AS character_set_name,
                    COLLATION_NAME AS collation_name,
                    COLUMN_COMMENT AS column_comment
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = ?
                  AND COLUMN_NAME = ?
                LIMIT 1
                SQL,
                ['notifications', 'type']
            );

            if ($column) {
                $dataType = strtolower((string) $column->data_type);
                $maxLength = (int) ($column->max_length ?? 0);
                $alreadyLargeEnough = in_array($dataType, ['text', 'mediumtext', 'longtext'], true)
                    || ($dataType === 'varchar' && $maxLength >= 80);

                if (! $alreadyLargeEnough) {
                    $pdo = DB::connection()->getPdo();
                    $charset = preg_match('/^[A-Za-z0-9_]+$/', (string) $column->character_set_name)
                        ? ' CHARACTER SET `' . $column->character_set_name . '`'
                        : '';
                    $collation = preg_match('/^[A-Za-z0-9_]+$/', (string) $column->collation_name)
                        ? ' COLLATE `' . $column->collation_name . '`'
                        : '';
                    $nullable = strtoupper((string) $column->is_nullable) === 'YES' ? ' NULL' : ' NOT NULL';
                    $default = $column->column_default !== null
                        ? ' DEFAULT ' . $pdo->quote((string) $column->column_default)
                        : '';
                    $comment = (string) ($column->column_comment ?? '');
                    $commentSql = $comment !== '' ? ' COMMENT ' . $pdo->quote($comment) : '';

                    DB::statement(
                        'ALTER TABLE `notifications` MODIFY COLUMN `type` VARCHAR(80)'
                        . $charset . $collation . $nullable . $default . $commentSql
                    );
                }
            }
        }

        $this->backfillPendingMarketplaceRequestNotifications();
    }

    /**
     * The order row is committed before its notification is inserted. If the
     * old short notifications.type column caused a 500, restore the missing
     * notification for still-pending requests without creating duplicate rows.
     */
    private function backfillPendingMarketplaceRequestNotifications(): void
    {
        if (! Schema::hasTable('student_freelance_marketplace_orders')
            || ! Schema::hasTable('students')
            || ! Schema::hasTable('notifications')
            || ! Schema::hasColumn('notifications', 'id_user')
            || ! Schema::hasColumn('notifications', 'title')
            || ! Schema::hasColumn('notifications', 'message')
            || ! Schema::hasColumn('notifications', 'type')) {
            return;
        }

        $pending = DB::table('student_freelance_marketplace_orders as o')
            ->join('students as s', 's.id_student', '=', 'o.seller_student_id')
            ->where('o.status', 'REQUESTED')
            ->whereNotNull('s.id_user')
            ->select([
                'o.order_code',
                'o.service_title',
                'o.created_at',
                's.id_user',
            ])
            ->get();

        foreach ($pending as $order) {
            $message = 'Ada permintaan jasa baru untuk "' . (string) $order->service_title
                . '" (' . (string) $order->order_code
                . '). Tinjau brief dan terima atau tolak sebelum pembayaran dibuat.';

            $alreadyNotified = DB::table('notifications')
                ->where('id_user', (int) $order->id_user)
                ->where('message', 'like', '%' . addcslashes((string) $order->order_code, '%_\\') . '%')
                ->exists();

            if ($alreadyNotified) {
                continue;
            }

            $values = [
                'id_user' => (int) $order->id_user,
                'title' => 'Permintaan jasa baru',
                'message' => $message,
                'type' => 'FREELANCE_MARKETPLACE_REQUESTED',
                'is_read' => 0,
                'created_at' => $order->created_at ?? now(),
                'updated_at' => now(),
            ];

            $insert = [];
            foreach ($values as $column => $value) {
                if (Schema::hasColumn('notifications', $column)) {
                    $insert[$column] = $value;
                }
            }

            DB::table('notifications')->insert($insert);
        }
    }

    public function down(): void
    {
        // Intentionally do not shrink notifications.type: existing marketplace
        // notification keys would be truncated by a rollback.
    }
};
