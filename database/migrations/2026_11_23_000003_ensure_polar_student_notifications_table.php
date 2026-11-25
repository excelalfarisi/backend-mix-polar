<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table): void {
                $table->bigIncrements('id_notification');
                $table->unsignedBigInteger('id_user')->index();
                $table->string('title', 200);
                $table->text('message');
                $table->string('type', 80)->default('SYSTEM')->index();
                $table->boolean('is_read')->default(false)->index();
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        } else {
            // Several earlier POLAR database snapshots contain the notifications table
            // with a partial schema. Add only the fields the app's feed requires.
            $columns = Schema::getColumnListing('notifications');
            Schema::table('notifications', function (Blueprint $table) use ($columns): void {
                if (! in_array('id_user', $columns, true)) {
                    $table->unsignedBigInteger('id_user')->nullable()->index();
                }
                if (! in_array('title', $columns, true)) {
                    $table->string('title', 200)->nullable();
                }
                if (! in_array('message', $columns, true)) {
                    $table->text('message')->nullable();
                }
                if (! in_array('type', $columns, true)) {
                    $table->string('type', 80)->default('SYSTEM')->index();
                }
                if (! in_array('is_read', $columns, true)) {
                    $table->boolean('is_read')->default(false)->index();
                }
                if (! in_array('read_at', $columns, true)) {
                    $table->timestamp('read_at')->nullable();
                }
                if (! in_array('created_at', $columns, true)) {
                    $table->timestamp('created_at')->nullable();
                }
                if (! in_array('updated_at', $columns, true)) {
                    $table->timestamp('updated_at')->nullable();
                }
            });
        }

        if (! Schema::hasTable('notification_event_reads')) {
            Schema::create('notification_event_reads', function (Blueprint $table): void {
                $table->bigIncrements('id_notification_event_read');
                $table->unsignedBigInteger('id_user')->index();
                $table->string('event_key', 191);
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
                $table->unique(['id_user', 'event_key'], 'uq_notification_event_read_user_key');
            });
        }
    }

    public function down(): void
    {
        // Deliberately preserve notification history when rolling back this migration.
    }
};
