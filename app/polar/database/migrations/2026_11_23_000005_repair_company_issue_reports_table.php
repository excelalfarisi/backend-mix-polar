<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_issue_reports')) {
            Schema::create('company_issue_reports', function (Blueprint $table): void {
                $table->unsignedBigInteger('id_company_report')->unique();
                $table->unsignedBigInteger('id_company')->index();
                $table->unsignedBigInteger('id_user')->index();
                $table->string('ticket_code', 40)->unique();
                $table->string('category', 100)->default('Lainnya');
                $table->string('subject', 180);
                $table->text('chronology');
                $table->text('impact')->nullable();
                $table->unsignedBigInteger('id_student')->nullable()->index();
                $table->unsignedBigInteger('id_job')->nullable()->index();
                $table->string('status', 32)->default('OPEN')->index();
                $table->string('priority', 24)->default('NORMAL');
                $table->dateTime('response_due_at')->nullable();
                $table->text('admin_response')->nullable();
                $table->string('resolution_document', 255)->nullable();
                $table->string('attachment_path', 255)->nullable();
                $table->dateTime('resolved_at')->nullable();
                $table->bigInteger('id_issue_report')->nullable()->unique();
                $table->timestamps();
            });
            return;
        }

        $columns = Schema::getColumnListing('company_issue_reports');
        $missing = ! in_array('id_company_report', $columns, true);
        if ($missing) {
            Schema::table('company_issue_reports', function (Blueprint $table): void {
                $table->unsignedBigInteger('id_company_report')->nullable();
            });
        }

        $columns = Schema::getColumnListing('company_issue_reports');
        $additions = [
            'id_company' => fn (Blueprint $table) => $table->unsignedBigInteger('id_company')->nullable()->index(),
            'id_user' => fn (Blueprint $table) => $table->unsignedBigInteger('id_user')->nullable()->index(),
            'ticket_code' => fn (Blueprint $table) => $table->string('ticket_code', 40)->nullable(),
            'category' => fn (Blueprint $table) => $table->string('category', 100)->nullable()->default('Lainnya'),
            'subject' => fn (Blueprint $table) => $table->string('subject', 180)->nullable(),
            'chronology' => fn (Blueprint $table) => $table->text('chronology')->nullable(),
            'impact' => fn (Blueprint $table) => $table->text('impact')->nullable(),
            'id_student' => fn (Blueprint $table) => $table->unsignedBigInteger('id_student')->nullable()->index(),
            'id_job' => fn (Blueprint $table) => $table->unsignedBigInteger('id_job')->nullable()->index(),
            'status' => fn (Blueprint $table) => $table->string('status', 32)->default('OPEN'),
            'priority' => fn (Blueprint $table) => $table->string('priority', 24)->default('NORMAL'),
            'response_due_at' => fn (Blueprint $table) => $table->dateTime('response_due_at')->nullable(),
            'admin_response' => fn (Blueprint $table) => $table->text('admin_response')->nullable(),
            'resolution_document' => fn (Blueprint $table) => $table->string('resolution_document', 255)->nullable(),
            'attachment_path' => fn (Blueprint $table) => $table->string('attachment_path', 255)->nullable(),
            'resolved_at' => fn (Blueprint $table) => $table->dateTime('resolved_at')->nullable(),
            'id_issue_report' => fn (Blueprint $table) => $table->bigInteger('id_issue_report')->nullable(),
            'created_at' => fn (Blueprint $table) => $table->timestamp('created_at')->nullable(),
            'updated_at' => fn (Blueprint $table) => $table->timestamp('updated_at')->nullable(),
        ];
        foreach ($additions as $column => $callback) {
            if (! in_array($column, $columns, true)) {
                Schema::table('company_issue_reports', $callback);
                $columns[] = $column;
            }
        }

        if (DB::table('company_issue_reports')->whereNull('id_company_report')->exists()) {
            $legacyKey = null;
            foreach (['id_report', 'id_ticket', 'id_company_issue_report', 'id'] as $candidate) {
                if (in_array($candidate, $columns, true)) {
                    $legacyKey = $candidate;
                    break;
                }
            }
            if ($legacyKey) {
                DB::table('company_issue_reports')->whereNull('id_company_report')->whereNotNull($legacyKey)
                    ->update(['id_company_report' => DB::raw('`'.$legacyKey.'`')]);
            }

            $next = (int) DB::table('company_issue_reports')->max('id_company_report') + 1;
            if (in_array('ticket_code', $columns, true)) {
                $rows = DB::table('company_issue_reports')->whereNull('id_company_report')->get(['ticket_code']);
                foreach ($rows as $row) {
                    if (! $row->ticket_code) {
                        throw new RuntimeException('Ada laporan lama tanpa ticket_code dan tanpa ID yang dapat dipetakan. Periksa tabel company_issue_reports sebelum migrasi ulang.');
                    }
                    DB::table('company_issue_reports')->where('ticket_code', $row->ticket_code)->whereNull('id_company_report')
                        ->update(['id_company_report' => $next++]);
                }
            }
        }

        $hasUniqueId = false;
        try {
            foreach (Schema::getIndexes('company_issue_reports') as $index) {
                if ((($index['unique'] ?? false) || ($index['primary'] ?? false)) && ($index['columns'] ?? []) === ['id_company_report']) {
                    $hasUniqueId = true;
                    break;
                }
            }
        } catch (Throwable) {
            // Index inspection is optional; the guarded index creation below is still attempted.
        }
        if (! $hasUniqueId) {
            try {
                Schema::table('company_issue_reports', function (Blueprint $table): void {
                    $table->unique('id_company_report', 'uq_company_issue_reports_public_id');
                });
            } catch (Throwable $exception) {
                // Do not block an otherwise repairable legacy table if another equivalent unique index exists.
                if (! str_contains(strtolower($exception->getMessage()), 'duplicate')) {
                    throw $exception;
                }
            }
        }
    }

    public function down(): void
    {
        // Intentionally no destructive rollback: this migration repairs an existing application table.
    }
};
