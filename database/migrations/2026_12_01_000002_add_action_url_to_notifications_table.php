<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notifications') && ! Schema::hasColumn('notifications', 'action_url')) {
            Schema::table('notifications', function (Blueprint $table): void {
                $table->string('action_url', 2048)->nullable();
            });
        }
    }

    public function down(): void
    {
        // Keep previously delivered notification destinations during rollback.
    }
};
