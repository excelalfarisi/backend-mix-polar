<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_account_profiles')) {
            Schema::create('company_account_profiles', function (Blueprint $table): void {
                $table->bigIncrements('id_company_account_profile');
                $table->unsignedBigInteger('id_company')->index();
                $table->unsignedBigInteger('id_user')->index();
                $table->string('recruiter_title', 150)->nullable();
                $table->string('department', 150)->nullable();
                $table->string('whatsapp_number', 40)->nullable();
                $table->string('linkedin_url', 255)->nullable();
                $table->string('profile_photo', 255)->nullable();
                $table->timestamps();
                $table->unique(['id_company', 'id_user'], 'uq_company_account_profile');
            });
        }

        if (! Schema::hasTable('company_account_preferences')) {
            Schema::create('company_account_preferences', function (Blueprint $table): void {
                $table->bigIncrements('id_company_account_preference');
                $table->unsignedBigInteger('id_company')->unique();
                $table->boolean('email_digest')->default(true);
                $table->boolean('browser_push')->default(true);
                $table->boolean('calendar_sync')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('company_collaborators')) {
            Schema::create('company_collaborators', function (Blueprint $table): void {
                $table->bigIncrements('id_company_collaborator');
                $table->unsignedBigInteger('id_company')->index();
                $table->unsignedBigInteger('id_user')->index();
                $table->string('job_title', 120);
                $table->string('permission_level', 30)->default('REVIEW_ONLY');
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->unique(['id_company', 'id_user'], 'uq_company_collaborator');
            });
        }

        if (! Schema::hasTable('company_security_settings')) {
            Schema::create('company_security_settings', function (Blueprint $table): void {
                $table->bigIncrements('id_company_security_setting');
                $table->unsignedBigInteger('id_company')->unique();
                $table->unsignedBigInteger('id_user')->index();
                $table->text('two_factor_secret')->nullable();
                $table->timestamp('two_factor_enabled_at')->nullable();
                $table->json('recovery_codes')->nullable();
                $table->timestamp('password_changed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('company_security_settings');
        Schema::dropIfExists('company_collaborators');
        Schema::dropIfExists('company_account_preferences');
        Schema::dropIfExists('company_account_profiles');
    }
};
