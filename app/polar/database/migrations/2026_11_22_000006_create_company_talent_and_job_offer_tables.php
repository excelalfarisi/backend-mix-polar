<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_saved_talents')) {
            Schema::create('company_saved_talents', function (Blueprint $table): void {
                $table->bigIncrements('id_saved_talent');
                $table->unsignedBigInteger('id_company')->index();
                $table->string('id_student', 64)->index();
                $table->timestamp('created_at')->nullable();
                $table->unique(['id_company', 'id_student'], 'uq_company_saved_talent');
            });
        }

        if (! Schema::hasTable('company_job_offers')) {
            Schema::create('company_job_offers', function (Blueprint $table): void {
                $table->bigIncrements('id_company_job_offer');
                $table->string('offer_code', 40)->unique();
                $table->unsignedBigInteger('id_company')->index();
                $table->unsignedBigInteger('id_job')->index();
                $table->string('id_student', 64)->index();
                $table->string('position_title', 180);
                $table->string('division_name', 180)->nullable();
                $table->string('employment_type', 24);
                $table->string('contract_duration', 80)->nullable();
                $table->decimal('salary_amount', 14, 2);
                $table->string('salary_period', 24)->default('MONTHLY');
                $table->string('work_mode', 24);
                $table->string('work_schedule', 180)->nullable();
                $table->string('work_location', 255)->nullable();
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->text('benefits')->nullable();
                $table->longText('responsibilities')->nullable();
                $table->longText('terms')->nullable();
                $table->string('status', 24)->default('SENT')->index();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('responded_at')->nullable();
                $table->text('response_note')->nullable();
                $table->timestamps();
                $table->index(['id_company', 'id_student', 'status'], 'idx_company_job_offer_lookup');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('company_job_offers');
        Schema::dropIfExists('company_saved_talents');
    }
};
