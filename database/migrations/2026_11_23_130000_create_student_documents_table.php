<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // This table is also included in database/polar_detail_support.sql.
        // Keep the migration additive for installations where that SQL was imported already.
        if (Schema::hasTable('student_documents')) {
            return;
        }

        Schema::create('student_documents', function (Blueprint $table): void {
            $table->bigIncrements('id_student_document');
            $table->bigInteger('id_student');
            $table->string('document_type', 40);
            $table->string('file_name', 180);
            $table->string('file_url', 255)->nullable();
            $table->string('verification_status', 30)->default('PENDING');
            $table->text('verification_note')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->unique(['id_student', 'document_type'], 'uq_student_documents_student_type');
            $table->index(['document_type', 'verification_status'], 'idx_student_documents_type_status');
        });
    }

    public function down(): void
    {
        // Intentionally non-destructive: student documents may be referenced by applications.
    }
};
