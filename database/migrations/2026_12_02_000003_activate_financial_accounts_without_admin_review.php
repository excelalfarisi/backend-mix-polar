<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Activate existing student accounts that were only waiting for the old admin-review flow.
        if (Schema::hasTable('student_payout_accounts')) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE `student_payout_accounts` MODIFY `verification_status` VARCHAR(32) NOT NULL DEFAULT 'VERIFIED'");
            }

            DB::table('student_payout_accounts')
                ->where('verification_status', 'PENDING_VERIFICATION')
                ->update([
                    'verification_status' => 'VERIFIED',
                    'review_note' => null,
                    'updated_at' => now(),
                ]);

            $studentIds = DB::table('student_payout_accounts')->select('id_student')->distinct()->pluck('id_student');
            foreach ($studentIds as $studentId) {
                $accounts = DB::table('student_payout_accounts')->where('id_student', $studentId);
                $primaryId = (clone $accounts)
                    ->where('verification_status', 'VERIFIED')
                    ->where('is_primary', 1)
                    ->orderByDesc('id_payout_account')
                    ->value('id_payout_account');

                if (! $primaryId) {
                    $primaryId = (clone $accounts)
                        ->where('verification_status', 'VERIFIED')
                        ->orderByDesc('id_payout_account')
                        ->value('id_payout_account');
                }

                DB::table('student_payout_accounts')->where('id_student', $studentId)->update([
                    'is_primary' => 0,
                    'updated_at' => now(),
                ]);

                if ($primaryId) {
                    DB::table('student_payout_accounts')->where('id_payout_account', $primaryId)->update([
                        'is_primary' => 1,
                        'updated_at' => now(),
                    ]);

                    if (Schema::hasTable('student_freelance_marketplace_payouts')) {
                        $updates = [
                            'payout_account_id' => $primaryId,
                            'payout_status' => 'READY_FOR_PAYOUT',
                            'updated_at' => now(),
                        ];
                        if (Schema::hasColumn('student_freelance_marketplace_payouts', 'holding_status')) {
                            $updates['holding_status'] = 'RELEASE_READY';
                        }
                        DB::table('student_freelance_marketplace_payouts')
                            ->where('seller_student_id', (string) $studentId)
                            ->whereIn('payout_status', ['WAITING_STUDENT_ACCOUNT', 'READY_FOR_PAYOUT'])
                            ->update(['payout_account_id' => $primaryId, 'updated_at' => now()]);

                        DB::table('student_freelance_marketplace_payouts')
                            ->where('seller_student_id', (string) $studentId)
                            ->where('payout_status', 'WAITING_STUDENT_ACCOUNT')
                            ->update($updates);
                    }
                }
            }
        }

        // Do the same for client/company accounts, grouped by stakeholder and purpose.
        if (Schema::hasTable('stakeholder_financial_accounts')) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE `stakeholder_financial_accounts` MODIFY `verification_status` VARCHAR(32) NOT NULL DEFAULT 'VERIFIED'");
            }

            DB::table('stakeholder_financial_accounts')
                ->where('verification_status', 'PENDING_VERIFICATION')
                ->update([
                    'verification_status' => 'VERIFIED',
                    'review_note' => null,
                    'updated_at' => now(),
                ]);

            $owners = DB::table('stakeholder_financial_accounts')
                ->select('owner_type', 'owner_id', 'owner_user_id', 'purpose')
                ->distinct()
                ->get();

            foreach ($owners as $owner) {
                $accounts = DB::table('stakeholder_financial_accounts')
                    ->where('owner_type', $owner->owner_type)
                    ->where('owner_id', $owner->owner_id)
                    ->where('owner_user_id', $owner->owner_user_id)
                    ->where('purpose', $owner->purpose);

                $primaryId = (clone $accounts)
                    ->where('verification_status', 'VERIFIED')
                    ->where('is_primary', 1)
                    ->orderByDesc('id_financial_account')
                    ->value('id_financial_account');

                if (! $primaryId) {
                    $primaryId = (clone $accounts)
                        ->where('verification_status', 'VERIFIED')
                        ->orderByDesc('id_financial_account')
                        ->value('id_financial_account');
                }

                (clone $accounts)->update(['is_primary' => 0, 'updated_at' => now()]);
                if ($primaryId) {
                    DB::table('stakeholder_financial_accounts')
                        ->where('id_financial_account', $primaryId)
                        ->update(['is_primary' => 1, 'updated_at' => now()]);
                }
            }
        }
    }

    public function down(): void
    {
        // Deliberately keep accounts active: reverting the account data could disable saved payment destinations.
    }
};
