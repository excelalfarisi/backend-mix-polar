<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_job_offers')) {
            return;
        }

        Schema::table('company_job_offers', function (Blueprint $table): void {
            if (! Schema::hasColumn('company_job_offers', 'salary_min')) {
                $table->decimal('salary_min', 14, 2)->nullable();
            }
            if (! Schema::hasColumn('company_job_offers', 'salary_max')) {
                $table->decimal('salary_max', 14, 2)->nullable();
            }
            if (! Schema::hasColumn('company_job_offers', 'id_job_category')) {
                $table->unsignedBigInteger('id_job_category')->nullable()->index();
            }
            if (! Schema::hasColumn('company_job_offers', 'work_model')) {
                $table->string('work_model', 30)->nullable();
            }
            if (! Schema::hasColumn('company_job_offers', 'description')) {
                $table->longText('description')->nullable();
            }
            if (! Schema::hasColumn('company_job_offers', 'recommended_majors')) {
                $table->json('recommended_majors')->nullable();
            }
            if (! Schema::hasColumn('company_job_offers', 'minimum_semester')) {
                $table->unsignedTinyInteger('minimum_semester')->nullable();
            }
            if (! Schema::hasColumn('company_job_offers', 'minimum_gpa')) {
                $table->decimal('minimum_gpa', 3, 2)->nullable();
            }
            if (! Schema::hasColumn('company_job_offers', 'required_competencies')) {
                $table->json('required_competencies')->nullable();
            }
            if (! Schema::hasColumn('company_job_offers', 'preferred_competencies')) {
                $table->json('preferred_competencies')->nullable();
            }
        });

        // Backfill from the related published job so offers created before this
        // expanded form still show consistent job details where those columns exist.
        if (Schema::hasTable('jobs')) {
            $offers = Schema::hasColumn('company_job_offers', 'id_job')
                ? Schema::getColumnListing('company_job_offers')
                : [];
            if ($offers !== []) {
                $jobColumns = ['id_job', 'id_job_category', 'salary_min', 'salary_max', 'description'];
                $select = array_values(array_filter($jobColumns, fn (string $column): bool => Schema::hasColumn('jobs', $column)));
                if ($select !== []) {
                    $rows = \Illuminate\Support\Facades\DB::table('company_job_offers as o')
                        ->join('jobs as j', 'j.id_job', '=', 'o.id_job')
                        ->select(array_map(fn (string $column): string => 'j.'.$column.' as '.$column, $select))
                        ->addSelect('o.id_company_job_offer')
                        ->get();
                    foreach ($rows as $row) {
                        $updates = [];
                        foreach (['id_job_category', 'salary_min', 'salary_max', 'description'] as $column) {
                            if (in_array($column, $offers, true) && isset($row->{$column})) {
                                $updates[$column] = $row->{$column};
                            }
                        }
                        if ($updates !== []) {
                            \Illuminate\Support\Facades\DB::table('company_job_offers')
                                ->where('id_company_job_offer', $row->id_company_job_offer)
                                ->update($updates);
                        }
                    }
                }
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('company_job_offers')) {
            return;
        }
        $columns = [
            'salary_min', 'salary_max', 'id_job_category', 'work_model', 'description',
            'recommended_majors', 'minimum_semester', 'minimum_gpa',
            'required_competencies', 'preferred_competencies',
        ];
        $existing = array_values(array_filter($columns, fn (string $column): bool => Schema::hasColumn('company_job_offers', $column)));
        if ($existing !== []) {
            Schema::table('company_job_offers', function (Blueprint $table) use ($existing): void {
                $table->dropColumn($existing);
            });
        }
    }
};
