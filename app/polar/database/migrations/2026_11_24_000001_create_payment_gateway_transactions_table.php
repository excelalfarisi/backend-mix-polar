<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payment_gateway_transactions')) return;
        if (! Schema::hasTable('payments')) {
            throw new \RuntimeException('Tabel payments POLAR belum tersedia. Pastikan struktur database inti POLAR sudah diimpor sebelum menjalankan integrasi Midtrans.');
        }

        Schema::create('payment_gateway_transactions', function (Blueprint $table): void {
            $table->bigIncrements('id_gateway_transaction');
            $table->bigInteger('id_payment');
            $table->string('provider', 30)->default('MIDTRANS');
            $table->string('gateway_order_id', 50)->unique();
            $table->text('snap_token')->nullable();
            $table->text('redirect_url')->nullable();
            $table->string('transaction_id', 100)->nullable();
            $table->string('payment_type', 50)->nullable();
            $table->string('status', 30)->default('CREATED');
            $table->longText('raw_response')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->index(['id_payment', 'status'], 'idx_gateway_payment_status');
            $table->foreign('id_payment', 'fk_gateway_payment')
                ->references('id_payment')->on('payments')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateway_transactions');
    }
};
