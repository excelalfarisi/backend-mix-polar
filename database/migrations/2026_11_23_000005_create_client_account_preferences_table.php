<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('client_account_preferences')) {
            Schema::create('client_account_preferences', function (Blueprint $table): void {
                $table->bigIncrements('id_client_preference');
                $table->unsignedBigInteger('id_client')->unique();
                $table->boolean('two_factor_enabled')->default(false);
                $table->boolean('notify_transactions')->default(true);
                $table->boolean('notify_milestones')->default(true);
                $table->string('preferred_payment_method', 30)->default('BNI_VA');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('client_account_preferences');
    }
};
