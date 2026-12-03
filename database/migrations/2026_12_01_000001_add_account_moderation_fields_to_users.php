<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $columnsToAdd = [];
        if (! Schema::hasColumn('users', 'account_status')) {
            $columnsToAdd[] = 'account_status';
        }
        if (! Schema::hasColumn('users', 'account_status_reason')) {
            $columnsToAdd[] = 'account_status_reason';
        }
        if (! Schema::hasColumn('users', 'account_status_changed_at')) {
            $columnsToAdd[] = 'account_status_changed_at';
        }
        if (! Schema::hasColumn('users', 'deleted_at')) {
            $columnsToAdd[] = 'deleted_at';
        }

        if ($columnsToAdd === []) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($columnsToAdd): void {
            if (in_array('account_status', $columnsToAdd, true)) {
                $table->string('account_status', 20)->default('ACTIVE');
            }
            if (in_array('account_status_reason', $columnsToAdd, true)) {
                $table->text('account_status_reason')->nullable();
            }
            if (in_array('account_status_changed_at', $columnsToAdd, true)) {
                $table->timestamp('account_status_changed_at')->nullable();
            }
            if (in_array('deleted_at', $columnsToAdd, true)) {
                $table->timestamp('deleted_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        // Intentionally non-destructive. The migration is compatible with
        // installations where one or more moderation columns may already
        // exist; dropping them on rollback could remove pre-existing data.
    }
};
