<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('student_freelance_marketplace_orders')
            && ! Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) {
            Schema::table('student_freelance_marketplace_orders', function (Blueprint $table): void {
                $table->unsignedBigInteger('buyer_client_id')->nullable()->after('buyer_company_id');
                $table->index(['buyer_client_id', 'status'], 'idx_freelance_mkt_order_client_status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('student_freelance_marketplace_orders')
            && Schema::hasColumn('student_freelance_marketplace_orders', 'buyer_client_id')) {
            $indexNames = collect(Schema::getIndexes('student_freelance_marketplace_orders'))
                ->pluck('name')->all();
            Schema::table('student_freelance_marketplace_orders', function (Blueprint $table) use ($indexNames): void {
                if (in_array('idx_freelance_mkt_order_client_status', $indexNames, true)) {
                    $table->dropIndex('idx_freelance_mkt_order_client_status');
                }
                $table->dropColumn('buyer_client_id');
            });
        }
    }
};
