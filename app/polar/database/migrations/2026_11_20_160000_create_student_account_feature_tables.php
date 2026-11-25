<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('student_portfolios')) {
            Schema::create('student_portfolios', function (Blueprint $table) {
                $table->bigIncrements('id_portfolio');
                $table->string('id_student', 64)->index();
                $table->string('title', 160);
                $table->string('category', 100);
                $table->string('execution_type', 100);
                $table->string('client_name', 180)->nullable();
                $table->string('period_label', 100)->nullable();
                $table->text('summary');
                $table->text('responsibilities');
                $table->text('tech_stack');
                $table->string('figma_url', 255)->nullable();
                $table->string('github_url', 255)->nullable();
                $table->string('demo_url', 255)->nullable();
                $table->string('thumbnail_path', 255)->nullable();
                $table->string('report_path', 255)->nullable();
                $table->string('publication_status', 32)->default('DRAFT')->index();
                $table->decimal('review_score', 5, 2)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('student_issue_reports')) {
            Schema::create('student_issue_reports', function (Blueprint $table) {
                $table->bigIncrements('id_report');
                $table->string('ticket_code', 32)->unique();
                $table->string('id_student', 64)->index();
                $table->unsignedBigInteger('id_order')->nullable()->index();
                $table->string('category', 80);
                $table->string('subject', 180);
                $table->text('chronology');
                $table->string('attachment_path', 255)->nullable();
                $table->string('status', 32)->default('OPEN')->index();
                $table->string('priority', 24)->default('NORMAL');
                $table->dateTime('submitted_at');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_issue_reports');
        Schema::dropIfExists('student_portfolios');
    }
};
