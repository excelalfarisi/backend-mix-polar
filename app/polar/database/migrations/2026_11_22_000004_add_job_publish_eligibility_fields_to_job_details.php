<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('job_details')) {
            Schema::create('job_details', function (Blueprint $table): void {
                $table->bigIncrements('id_job_detail');
                $table->bigInteger('id_job')->unique();
                $table->string('internship_duration', 100)->nullable();
                $table->string('internship_period', 100)->nullable();
                $table->unsignedSmallInteger('quota_students')->nullable();
                $table->string('placement_address', 255)->nullable();
                $table->unsignedSmallInteger('conversion_sks')->nullable();
                $table->json('benefits')->nullable();
                $table->json('responsibilities')->nullable();
                $table->json('recommended_majors')->nullable();
                $table->json('required_competencies')->nullable();
                $table->json('preferred_competencies')->nullable();
                $table->string('work_model', 30)->nullable();
                $table->unsignedTinyInteger('minimum_semester')->nullable();
                $table->decimal('minimum_gpa', 3, 2)->nullable();
                $table->string('baak_review_status', 24)->default('APPROVED')->index();
                $table->timestamp('baak_review_submitted_at')->nullable();
                $table->timestamp('baak_reviewed_at')->nullable();
                $table->text('baak_review_note')->nullable();
                $table->timestamps();
            });

            return;
        }

        Schema::table('job_details', function (Blueprint $table): void {
            if (! Schema::hasColumn('job_details', 'work_model')) {
                $table->string('work_model', 30)->nullable();
            }
            if (! Schema::hasColumn('job_details', 'minimum_semester')) {
                $table->unsignedTinyInteger('minimum_semester')->nullable();
            }
            if (! Schema::hasColumn('job_details', 'minimum_gpa')) {
                $table->decimal('minimum_gpa', 3, 2)->nullable();
            }
            if (! Schema::hasColumn('job_details', 'baak_review_status')) {
                $table->string('baak_review_status', 24)->default('APPROVED')->index();
            }
            if (! Schema::hasColumn('job_details', 'baak_review_submitted_at')) {
                $table->timestamp('baak_review_submitted_at')->nullable();
            }
            if (! Schema::hasColumn('job_details', 'baak_reviewed_at')) {
                $table->timestamp('baak_reviewed_at')->nullable();
            }
            if (! Schema::hasColumn('job_details', 'baak_review_note')) {
                $table->text('baak_review_note')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('job_details')) {
            return;
        }

        $columns = [
            'work_model', 'minimum_semester', 'minimum_gpa', 'baak_review_status',
            'baak_review_submitted_at', 'baak_reviewed_at', 'baak_review_note',
        ];
        $existing = array_values(array_filter($columns, fn (string $column): bool => Schema::hasColumn('job_details', $column)));

        if ($existing) {
            Schema::table('job_details', function (Blueprint $table) use ($existing): void {
                $table->dropColumn($existing);
            });
        }
    }
};
