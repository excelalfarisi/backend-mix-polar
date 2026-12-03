<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * POLAR no longer requires lecturer/admin approval to publish student portfolios.
     * Earlier submissions that were waiting for review become public as well.
     */
    public function up(): void
    {
        if (Schema::hasTable('student_portfolios')
            && Schema::hasColumn('student_portfolios', 'publication_status')) {
            DB::table('student_portfolios')
                ->where('publication_status', 'PENDING_REVIEW')
                ->update([
                    'publication_status' => 'PUBLISHED',
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Intentionally irreversible: reverting published student work to a pending
        // approval state would hide portfolio pages that have already been shared.
    }
};
