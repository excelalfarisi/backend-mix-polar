<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('company_auth_otps')) {
            return;
        }

        Schema::create('company_auth_otps', function (Blueprint $table): void {
            $table->bigIncrements('id_company_auth_otp');
            $table->unsignedBigInteger('id_user')->nullable()->index();
            $table->string('purpose', 32)->index();
            $table->string('channel', 16)->default('EMAIL');
            $table->string('destination', 190)->index();
            $table->string('challenge_key', 64)->unique();
            $table->longText('payload')->nullable();
            $table->string('code_hash', 255);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->index();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('consumed_at')->nullable()->index();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->timestamps();
            $table->index(['id_user', 'purpose', 'created_at'], 'company_auth_otp_user_purpose_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_auth_otps');
    }
};
