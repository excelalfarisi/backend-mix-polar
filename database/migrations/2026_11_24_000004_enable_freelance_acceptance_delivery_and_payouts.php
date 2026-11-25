<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('student_freelance_marketplace_orders')) {
            $columns = Schema::getColumnListing('student_freelance_marketplace_orders');
            Schema::table('student_freelance_marketplace_orders', function (Blueprint $table) use ($columns): void {
                if (! in_array('accepted_at', $columns, true)) $table->timestamp('accepted_at')->nullable();
                if (! in_array('declined_at', $columns, true)) $table->timestamp('declined_at')->nullable();
                if (! in_array('decline_reason', $columns, true)) $table->text('decline_reason')->nullable();
                if (! in_array('revision_limit', $columns, true)) $table->unsignedTinyInteger('revision_limit')->default(1);
                if (! in_array('revision_count_used', $columns, true)) $table->unsignedTinyInteger('revision_count_used')->default(0);
                if (! in_array('submitted_at', $columns, true)) $table->timestamp('submitted_at')->nullable();
                if (! in_array('buyer_approved_at', $columns, true)) $table->timestamp('buyer_approved_at')->nullable();
                if (! in_array('revision_message', $columns, true)) $table->text('revision_message')->nullable();
            });
        }

        // Important: keep index names short (MySQL identifier limit is 64 characters).
        // The previous migration attempt may have created a table before failing while
        // adding an automatically named index. ensureIndex() repairs that partial state.
        if (! Schema::hasTable('student_freelance_marketplace_deliveries')) {
            Schema::create('student_freelance_marketplace_deliveries', function (Blueprint $table): void {
                $table->bigIncrements('id_delivery');
                $table->unsignedBigInteger('marketplace_order_id');
                $table->string('seller_student_id', 64);
                $table->unsignedSmallInteger('version')->default(1);
                $table->longText('submission_note');
                $table->string('submission_url', 2048)->nullable();
                $table->string('submission_file_path', 500)->nullable();
                $table->string('submission_file_name', 255)->nullable();
                $table->timestamps();
            });
        }
        $this->ensureIndex('student_freelance_marketplace_deliveries', ['marketplace_order_id'], 'idx_sfm_delivery_order');
        $this->ensureIndex('student_freelance_marketplace_deliveries', ['seller_student_id'], 'idx_sfm_delivery_seller');
        $this->ensureIndex('student_freelance_marketplace_deliveries', ['marketplace_order_id', 'version'], 'uq_sfm_delivery_order_ver', true);

        if (! Schema::hasTable('student_freelance_marketplace_order_events')) {
            Schema::create('student_freelance_marketplace_order_events', function (Blueprint $table): void {
                $table->bigIncrements('id_order_event');
                $table->unsignedBigInteger('marketplace_order_id');
                $table->string('actor_role', 20)->nullable();
                $table->string('actor_user_id', 64)->nullable();
                $table->string('event_type', 60);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
        $this->ensureIndex('student_freelance_marketplace_order_events', ['marketplace_order_id'], 'idx_sfm_event_order');
        $this->ensureIndex('student_freelance_marketplace_order_events', ['event_type'], 'idx_sfm_event_type');

        if (Schema::hasTable('student_freelance_marketplace_deliveries')) {
            $deliveryColumns = Schema::getColumnListing('student_freelance_marketplace_deliveries');
            Schema::table('student_freelance_marketplace_deliveries', function (Blueprint $table) use ($deliveryColumns): void {
                if (! in_array('submission_file_path', $deliveryColumns, true)) $table->string('submission_file_path', 500)->nullable();
                if (! in_array('submission_file_name', $deliveryColumns, true)) $table->string('submission_file_name', 255)->nullable();
            });
        }

        // Compatible with Student\Account's encrypted bank/e-wallet account form.
        if (! Schema::hasTable('student_payout_accounts')) {
            Schema::create('student_payout_accounts', function (Blueprint $table): void {
                $table->bigIncrements('id_payout_account');
                $table->string('id_student', 64);
                $table->string('account_type', 20)->default('BANK');
                $table->string('provider_name', 40);
                $table->string('account_holder', 120);
                $table->text('account_number_encrypted');
                $table->string('account_last4', 4)->nullable();
                $table->string('proof_path', 500)->nullable();
                $table->string('verification_status', 32)->default('PENDING_VERIFICATION');
                $table->boolean('is_primary')->default(false);
                $table->text('review_note')->nullable();
                $table->timestamps();
            });
        }
        $this->ensureIndex('student_payout_accounts', ['id_student'], 'idx_student_payout_student');
        $this->ensureIndex('student_payout_accounts', ['verification_status'], 'idx_student_payout_verification');
        $this->ensureIndex('student_payout_accounts', ['is_primary'], 'idx_student_payout_primary');

        if (! Schema::hasTable('student_freelance_marketplace_payouts')) {
            Schema::create('student_freelance_marketplace_payouts', function (Blueprint $table): void {
                $table->bigIncrements('id_marketplace_payout');
                $table->unsignedBigInteger('marketplace_order_id');
                $table->unsignedBigInteger('marketplace_payment_id');
                $table->string('seller_student_id', 64);
                $table->unsignedBigInteger('payout_account_id')->nullable();
                $table->decimal('gross_amount', 14, 2);
                $table->decimal('platform_fee', 14, 2)->default(0);
                $table->decimal('net_amount', 14, 2);
                // This is POLAR's internal ledger state, not a Midtrans escrow balance.
                $table->string('holding_status', 32)->default('INTERNAL_HOLD');
                $table->string('payout_status', 32)->default('AWAITING_BUYER_COMPLETION');
                $table->string('payout_provider', 40)->default('MANUAL_BANK_TRANSFER');
                $table->string('provider_reference', 120)->nullable();
                $table->timestamp('requested_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->text('admin_note')->nullable();
                $table->timestamps();
            });
        }
        $this->ensureIndex('student_freelance_marketplace_payouts', ['marketplace_order_id'], 'uq_sfm_payout_order', true);
        $this->ensureIndex('student_freelance_marketplace_payouts', ['marketplace_payment_id'], 'idx_sfm_payout_payment');
        $this->ensureIndex('student_freelance_marketplace_payouts', ['seller_student_id'], 'idx_sfm_payout_seller');
        $this->ensureIndex('student_freelance_marketplace_payouts', ['payout_account_id'], 'idx_sfm_payout_account');
        $this->ensureIndex('student_freelance_marketplace_payouts', ['holding_status'], 'idx_sfm_payout_holding');
        $this->ensureIndex('student_freelance_marketplace_payouts', ['payout_status'], 'idx_sfm_payout_status');

        // Backfill already-settled marketplace payments into POLAR's internal ledger.
        // This never marks them as released; buyer approval and payout processing remain required.
        if (Schema::hasTable('student_freelance_marketplace_payouts')
            && Schema::hasTable('student_freelance_marketplace_orders')
            && Schema::hasTable('student_freelance_marketplace_payments')) {
            $settled = DB::table('student_freelance_marketplace_orders as o')
                ->join('student_freelance_marketplace_payments as p', 'p.marketplace_order_id', '=', 'o.id_marketplace_order')
                ->whereIn('p.status', ['PAID', 'SUCCESS', 'SETTLEMENT'])
                ->select('o.id_marketplace_order', 'o.seller_student_id', 'p.id_marketplace_payment', 'p.amount')
                ->get();
            foreach ($settled as $row) {
                $exists = DB::table('student_freelance_marketplace_payouts')->where('marketplace_order_id', $row->id_marketplace_order)->exists();
                if (! $exists) {
                    DB::table('student_freelance_marketplace_payouts')->insert([
                        'marketplace_order_id' => $row->id_marketplace_order,
                        'marketplace_payment_id' => $row->id_marketplace_payment,
                        'seller_student_id' => (string) $row->seller_student_id,
                        'gross_amount' => (float) $row->amount,
                        'platform_fee' => 0,
                        'net_amount' => (float) $row->amount,
                        'holding_status' => 'INTERNAL_HOLD',
                        'payout_status' => 'AWAITING_BUYER_COMPLETION',
                        'payout_provider' => 'MANUAL_BANK_TRANSFER',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    /**
     * Add an index with a short explicit name, and safely repair partially-run DDL.
     * Existing equivalent indexes are reused, avoiding duplicate indexes on reruns.
     */
    private function ensureIndex(string $tableName, array $columns, string $indexName, bool $unique = false): void
    {
        $indexes = Schema::getIndexes($tableName);
        $wantedColumns = array_map('strtolower', $columns);

        foreach ($indexes as $index) {
            $existingColumns = array_map('strtolower', $index['columns'] ?? []);
            $existingUnique = (bool) ($index['unique'] ?? false);

            if (($index['name'] ?? null) === $indexName
                || ($existingColumns === $wantedColumns && $existingUnique === $unique)) {
                return;
            }
        }

        Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName, $unique): void {
            if ($unique) {
                $table->unique($columns, $indexName);
            } else {
                $table->index($columns, $indexName);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_freelance_marketplace_payouts');
        Schema::dropIfExists('student_freelance_marketplace_order_events');
        Schema::dropIfExists('student_freelance_marketplace_deliveries');
        // Keep student_payout_accounts because it may contain registered bank data.
        // Keep added marketplace order columns to avoid erasing workflow history.
    }
};
