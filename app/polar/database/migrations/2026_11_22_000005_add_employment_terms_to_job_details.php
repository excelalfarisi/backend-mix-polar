<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('job_details')) {
            return;
        }

        Schema::table('job_details', function (Blueprint $table): void {
            if (! Schema::hasColumn('job_details', 'employment_type')) {
                $table->string('employment_type', 20)->nullable();
            }
            if (! Schema::hasColumn('job_details', 'contract_duration')) {
                $table->string('contract_duration', 100)->nullable();
            }
        });

        // Preserve and label existing contract posts where a matching detail row exists.
        if (Schema::hasTable('jobs')) {
            $existingJobs = DB::table('jobs')
                ->whereRaw("UPPER(COALESCE(job_type, '')) LIKE ?", ['%KONTRAK%'])
                ->get(['id_job', 'job_type']);

            foreach ($existingJobs as $job) {
                $detailExists = DB::table('job_details')->where('id_job', $job->id_job)->exists();
                if (! $detailExists) {
                    continue;
                }

                $duration = null;
                if (preg_match('/(\d+\s*(?:BULAN|TAHUN))/i', (string) $job->job_type, $matches)) {
                    $duration = mb_convert_case(mb_strtolower($matches[1]), MB_CASE_TITLE, 'UTF-8');
                }

                DB::table('job_details')->where('id_job', $job->id_job)->update([
                    'employment_type' => 'CONTRACT',
                    'contract_duration' => $duration,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('job_details')) {
            return;
        }

        $columns = array_values(array_filter(
            ['employment_type', 'contract_duration'],
            fn (string $column): bool => Schema::hasColumn('job_details', $column)
        ));

        if ($columns !== []) {
            Schema::table('job_details', function (Blueprint $table) use ($columns): void {
                $table->dropColumn($columns);
            });
        }
    }
};
