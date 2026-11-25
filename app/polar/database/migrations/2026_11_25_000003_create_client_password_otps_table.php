<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('client_password_otps')) {
            return;
        }

        Schema::create('client_password_otps', function (Blueprint $table): void {
            $table->bigIncrements('id_client_password_otp');
            // Nullable user_id lets the request flow avoid revealing whether an account exists.
            $table->unsignedBigInteger('id_user')->nullable()->index();
            $table->string('channel', 16);
            $table->string('destination', 190);
            $table->string('challenge_key', 64)->unique();
            $table->string('code_hash', 255);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->index();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('consumed_at')->nullable()->index();
            $table->timestamps();
            $table->index(['id_user', 'channel', 'created_at'], 'client_password_otps_user_channel_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_password_otps');
    }
};
