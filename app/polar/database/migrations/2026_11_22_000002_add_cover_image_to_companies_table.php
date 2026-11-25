<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('companies') && ! Schema::hasColumn('companies', 'cover_image')) {
            Schema::table('companies', function (Blueprint $table): void {
                $table->string('cover_image', 255)->nullable()->after('logo');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('companies') && Schema::hasColumn('companies', 'cover_image')) {
            Schema::table('companies', function (Blueprint $table): void {
                $table->dropColumn('cover_image');
            });
        }
    }
};
