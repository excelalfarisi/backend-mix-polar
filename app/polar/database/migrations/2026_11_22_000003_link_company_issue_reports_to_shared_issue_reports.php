<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_issue_reports')) {
            return;
        }

        if (! Schema::hasColumn('company_issue_reports', 'id_issue_report')) {
            Schema::table('company_issue_reports', function (Blueprint $table): void {
                // Signed BIGINT matches issue_reports.id_issue_report in the POLAR schema.
                $table->bigInteger('id_issue_report')->nullable()->after('id_user');
                $table->unique('id_issue_report', 'uq_company_issue_reports_shared_issue');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('company_issue_reports') && Schema::hasColumn('company_issue_reports', 'id_issue_report')) {
            Schema::table('company_issue_reports', function (Blueprint $table): void {
                $table->dropUnique('uq_company_issue_reports_shared_issue');
                $table->dropColumn('id_issue_report');
            });
        }
    }
};
