<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('student_freelance_services')) {
            Schema::create('student_freelance_services', function (Blueprint $table): void {
                $table->bigIncrements('id_service');
                $table->string('id_student', 64)->index();
                $table->string('title', 160);
                $table->string('category', 80)->index();
                $table->longText('description');
                $table->decimal('price', 14, 2);
                $table->unsignedSmallInteger('delivery_days')->default(7);
                $table->unsignedTinyInteger('revision_count')->default(1);
                $table->string('status', 20)->default('ACTIVE')->index();
                $table->timestamps();
                $table->index(['id_student', 'status'], 'idx_student_freelance_services_owner_status');
            });
        }

        if (! Schema::hasTable('student_freelance_marketplace_orders')) {
            Schema::create('student_freelance_marketplace_orders', function (Blueprint $table): void {
                $table->bigIncrements('id_marketplace_order');
                $table->string('order_code', 48)->unique();
                $table->unsignedBigInteger('service_id')->index();
                $table->string('buyer_type', 20)->index();
                $table->string('buyer_student_id', 64)->nullable()->index();
                $table->unsignedBigInteger('buyer_company_id')->nullable()->index();
                $table->string('seller_student_id', 64)->index();
                $table->string('service_title', 180);
                $table->longText('brief');
                $table->decimal('amount', 14, 2);
                $table->date('deadline');
                $table->string('status', 24)->default('WAITING_PAYMENT')->index();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->index(['buyer_type', 'status'], 'idx_freelance_mkt_order_buyer_status');
                $table->index(['seller_student_id', 'status'], 'idx_freelance_mkt_order_seller_status');
            });
        }

        if (! Schema::hasTable('student_freelance_marketplace_payments')) {
            Schema::create('student_freelance_marketplace_payments', function (Blueprint $table): void {
                $table->bigIncrements('id_marketplace_payment');
                $table->unsignedBigInteger('marketplace_order_id');
                $table->decimal('amount', 14, 2);
                $table->string('payment_method', 40)->default('MIDTRANS_SNAP');
                $table->string('gateway_transaction_id', 100)->nullable();
                $table->string('status', 24)->default('PENDING')->index();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
                $table->foreign('marketplace_order_id', 'fk_freelance_mkt_payment_order')
                    ->references('id_marketplace_order')->on('student_freelance_marketplace_orders')->cascadeOnDelete();
                $table->index(['marketplace_order_id', 'status'], 'idx_freelance_mkt_payment_order_status');
            });
        }

        if (! Schema::hasTable('student_freelance_marketplace_gateway_transactions')) {
            Schema::create('student_freelance_marketplace_gateway_transactions', function (Blueprint $table): void {
                $table->bigIncrements('id_marketplace_gateway');
                $table->unsignedBigInteger('marketplace_payment_id');
                $table->string('provider', 30)->default('MIDTRANS');
                $table->string('gateway_order_id', 50)->unique();
                $table->text('snap_token')->nullable();
                $table->text('redirect_url')->nullable();
                $table->string('transaction_id', 100)->nullable();
                $table->string('payment_type', 50)->nullable();
                $table->string('status', 30)->default('CREATED')->index();
                $table->longText('raw_response')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
                $table->foreign('marketplace_payment_id', 'fk_freelance_mkt_gateway_payment')
                    ->references('id_marketplace_payment')->on('student_freelance_marketplace_payments')->cascadeOnDelete();
                $table->index(['marketplace_payment_id', 'status'], 'idx_freelance_mkt_gateway_payment_status');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_freelance_marketplace_gateway_transactions');
        Schema::dropIfExists('student_freelance_marketplace_payments');
        Schema::dropIfExists('student_freelance_marketplace_orders');
        Schema::dropIfExists('student_freelance_services');
    }
};
