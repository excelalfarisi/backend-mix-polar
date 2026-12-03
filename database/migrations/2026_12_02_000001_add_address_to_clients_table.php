<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clients') && ! Schema::hasColumn('clients', 'address')) {
            Schema::table('clients', function (Blueprint $table): void {
                $table->string('address', 255)->nullable()->after('phone');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('clients') && Schema::hasColumn('clients', 'address')) {
            Schema::table('clients', function (Blueprint $table): void {
                $table->dropColumn('address');
            });
        }
    }
};
