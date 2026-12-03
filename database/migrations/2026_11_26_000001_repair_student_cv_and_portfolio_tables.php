<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive repair for installations where feature SQL was imported manually
     * or an earlier migration skipped an already-existing table.
     */
    public function up(): void
    {
        if (Schema::hasTable('students') && ! Schema::hasColumn('students', 'cv_url')) {
            Schema::table('students', function (Blueprint $table): void {
                $table->string('cv_url', 255)->nullable();
            });
        }

        if (! Schema::hasTable('student_documents')) {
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
                $table->index(['id_student', 'document_type'], 'idx_student_documents_student_type');
            });
        } else {
            $missing = [];
            if (! Schema::hasColumn('student_documents', 'id_student')) $missing[] = 'id_student';
            if (! Schema::hasColumn('student_documents', 'document_type')) $missing[] = 'document_type';
            if (! Schema::hasColumn('student_documents', 'file_name')) $missing[] = 'file_name';
            if (! Schema::hasColumn('student_documents', 'file_url')) $missing[] = 'file_url';
            if (! Schema::hasColumn('student_documents', 'verification_status')) $missing[] = 'verification_status';
            if (! Schema::hasColumn('student_documents', 'verification_note')) $missing[] = 'verification_note';
            if (! Schema::hasColumn('student_documents', 'verified_at')) $missing[] = 'verified_at';
            if (! Schema::hasColumn('student_documents', 'created_at')) $missing[] = 'created_at';
            if (! Schema::hasColumn('student_documents', 'updated_at')) $missing[] = 'updated_at';

            if ($missing !== []) {
                Schema::table('student_documents', function (Blueprint $table) use ($missing): void {
                    foreach ($missing as $column) {
                        match ($column) {
                            'id_student' => $table->bigInteger('id_student')->nullable(),
                            'document_type' => $table->string('document_type', 40)->default('CV'),
                            'file_name' => $table->string('file_name', 180)->default('Dokumen mahasiswa'),
                            'file_url' => $table->string('file_url', 255)->nullable(),
                            'verification_status' => $table->string('verification_status', 30)->default('PENDING'),
                            'verification_note' => $table->text('verification_note')->nullable(),
                            'verified_at' => $table->timestamp('verified_at')->nullable(),
                            'created_at' => $table->timestamp('created_at')->nullable(),
                            'updated_at' => $table->timestamp('updated_at')->nullable(),
                        };
                    }
                });
            }
        }

        if (! Schema::hasTable('student_portfolios')) {
            Schema::create('student_portfolios', function (Blueprint $table): void {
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

        if (Schema::hasTable('student_portfolios') && Schema::hasColumn('student_portfolios', 'id_portfolio') && DB::getDriverName() === 'mysql') {
            $columns = DB::select("SHOW COLUMNS FROM `student_portfolios` LIKE 'id_portfolio'");
            $column = $columns[0] ?? null;
            if ($column && ! str_contains(strtolower((string) ($column->Extra ?? '')), 'auto_increment')) {
                $primaryKey = collect(DB::select('SHOW KEYS FROM `student_portfolios` WHERE Key_name = ?', ['PRIMARY']))
                    ->pluck('Column_name')->all();
                if ($primaryKey === []) {
                    DB::statement('ALTER TABLE `student_portfolios` ADD PRIMARY KEY (`id_portfolio`)');
                } elseif (! in_array('id_portfolio', $primaryKey, true)) {
                    throw new RuntimeException('Tabel student_portfolios memiliki primary key lain. Periksa struktur tabel sebelum mengaktifkan AUTO_INCREMENT id_portfolio.');
                }
                DB::statement('ALTER TABLE `student_portfolios` MODIFY `id_portfolio` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
            }
        }

        // Backfill students.cv_url from CV documents imported before this feature
        // so those CVs can be attached to new job applications immediately.
        if (Schema::hasTable('students') && Schema::hasColumn('students', 'cv_url')
            && Schema::hasTable('student_documents')
            && Schema::hasColumn('student_documents', 'id_student')
            && Schema::hasColumn('student_documents', 'document_type')
            && Schema::hasColumn('student_documents', 'file_url')) {
            $studentsWithoutCv = DB::table('students')->whereNull('cv_url')->get(['id_student']);
            foreach ($studentsWithoutCv as $studentRow) {
                $existingCvPath = DB::table('student_documents')
                    ->where('id_student', $studentRow->id_student)
                    ->where('document_type', 'CV')
                    ->whereNotNull('file_url')
                    ->orderByDesc(Schema::hasColumn('student_documents', 'updated_at') ? 'updated_at' : 'id_student')
                    ->value('file_url');
                if ($existingCvPath) {
                    DB::table('students')->where('id_student', $studentRow->id_student)->update(['cv_url' => $existingCvPath]);
                }
            }
        }

        if (! Schema::hasTable('student_portfolio_media')) {
            Schema::create('student_portfolio_media', function (Blueprint $table): void {
                $table->bigIncrements('id_media');
                $table->unsignedBigInteger('id_portfolio')->index('idx_student_portfolio_media_portfolio');
                $table->string('media_path', 255);
                $table->string('caption', 180)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('student_portfolio_revisions')) {
            Schema::create('student_portfolio_revisions', function (Blueprint $table): void {
                $table->bigIncrements('id_revision');
                $table->unsignedBigInteger('id_portfolio');
                $table->unsignedInteger('version_number');
                $table->longText('payload');
                $table->string('status', 32)->default('PENDING_REVIEW');
                $table->text('review_note')->nullable();
                $table->dateTime('reviewed_at')->nullable();
                $table->timestamps();
                $table->unique(['id_portfolio', 'version_number'], 'uq_student_portfolio_revision_version');
                $table->index('status', 'idx_student_portfolio_revision_status');
            });
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive: uploaded CVs and portfolio records must be retained.
    }
};
