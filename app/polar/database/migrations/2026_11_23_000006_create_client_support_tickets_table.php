<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('client_support_tickets')) return;

        Schema::create('client_support_tickets', function (Blueprint $table): void {
            $table->bigIncrements('id_client_ticket');
            $table->unsignedBigInteger('id_client')->index();
            $table->unsignedBigInteger('id_user')->index();
            $table->string('ticket_code', 48)->unique();
            $table->string('category', 100);
            $table->string('subject', 180);
            $table->text('chronology');
            $table->text('impact')->nullable();
            $table->unsignedBigInteger('id_order')->nullable()->index();
            $table->string('attachment_path', 255)->nullable();
            $table->string('attachment_name', 255)->nullable();
            $table->string('status', 32)->default('OPEN')->index();
            $table->string('priority', 24)->default('NORMAL');
            $table->dateTime('response_due_at')->nullable();
            $table->text('admin_response')->nullable();
            $table->bigInteger('id_issue_report')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_support_tickets');
    }
};
