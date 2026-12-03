<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stakeholder_financial_accounts')) {
            return;
        }

        Schema::create('stakeholder_financial_accounts', function (Blueprint $table): void {
            $table->bigIncrements('id_financial_account');
            $table->string('owner_type', 16)->comment('CLIENT atau COMPANY');
            $table->unsignedBigInteger('owner_id');
            $table->unsignedBigInteger('owner_user_id');
            $table->string('purpose', 16)->comment('PAYMENT atau REFUND');
            $table->string('account_type', 16)->default('BANK');
            $table->string('provider_name', 80);
            $table->string('account_holder', 120);
            $table->text('account_number_encrypted');
            $table->string('account_last4', 4);
            $table->string('proof_path', 255)->nullable();
            $table->string('verification_status', 32)->default('VERIFIED')->index();
            $table->boolean('is_primary')->default(false)->index();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['owner_type', 'owner_id', 'owner_user_id', 'purpose'], 'stakeholder_financial_owner_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stakeholder_financial_accounts');
    }
};
