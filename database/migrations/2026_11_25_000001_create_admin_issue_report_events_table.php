<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('admin_issue_report_events')) {
            return;
        }

        Schema::create('admin_issue_report_events', function (Blueprint $table): void {
            $table->bigIncrements('id_event');
            $table->string('ticket_code', 64);
            $table->string('source_type', 24);
            $table->unsignedBigInteger('admin_user_id')->nullable()->index();
            $table->string('event_type', 32);
            $table->string('old_status', 32)->nullable();
            $table->string('new_status', 32)->nullable();
            $table->string('old_priority', 24)->nullable();
            $table->string('new_priority', 24)->nullable();
            $table->text('message')->nullable();
            $table->timestamps();
            $table->index(['ticket_code', 'source_type'], 'idx_admin_issue_events_ticket_source');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_issue_report_events');
    }
};
