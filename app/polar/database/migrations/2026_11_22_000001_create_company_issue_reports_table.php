<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('company_issue_reports')) {
            return;
        }

        Schema::create('company_issue_reports', function (Blueprint $table): void {
            $table->bigIncrements('id_company_report');
            $table->unsignedBigInteger('id_company')->index();
            $table->unsignedBigInteger('id_user')->index();
            $table->string('ticket_code', 40)->unique();
            $table->string('category', 100);
            $table->string('subject', 180);
            $table->text('chronology');
            $table->unsignedBigInteger('id_job')->nullable()->index();
            $table->string('status', 32)->default('OPEN')->index();
            $table->string('priority', 24)->default('NORMAL');
            $table->dateTime('response_due_at')->nullable();
            $table->text('admin_response')->nullable();
            $table->string('resolution_document', 255)->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_issue_reports');
    }
};
