<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('student_freelance_marketplace_orders')) {
            Schema::table('student_freelance_marketplace_orders', function (Blueprint $table): void {
                if (! Schema::hasColumn('student_freelance_marketplace_orders', 'agreement_locked_at')) {
                    $table->timestamp('agreement_locked_at')->nullable()->after('accepted_at');
                }
                if (! Schema::hasColumn('student_freelance_marketplace_orders', 'under_review_at')) {
                    $table->timestamp('under_review_at')->nullable()->after('agreement_locked_at');
                }
            });
        }

        if (! Schema::hasTable('student_freelance_marketplace_negotiations')) {
            Schema::create('student_freelance_marketplace_negotiations', function (Blueprint $table): void {
                $table->bigIncrements('id_negotiation');
                $table->unsignedBigInteger('marketplace_order_id');
                $table->unique('marketplace_order_id', 'uq_fmm_negotiation_order');
                $table->unsignedInteger('current_version')->default(1);
                $table->string('status', 24)->default('OPEN')->index();
                $table->timestamps();
                $table->foreign('marketplace_order_id', 'fk_freelance_negotiation_order')
                    ->references('id_marketplace_order')->on('student_freelance_marketplace_orders')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('student_freelance_marketplace_offers')) {
            Schema::create('student_freelance_marketplace_offers', function (Blueprint $table): void {
                $table->bigIncrements('id_offer');
                $table->unsignedBigInteger('negotiation_id');
                $table->unsignedInteger('version');
                $table->string('sender_role', 20);
                $table->unsignedBigInteger('sender_user_id');
                $table->decimal('proposed_amount', 14, 2);
                $table->date('proposed_deadline');
                $table->longText('scope_of_work');
                $table->json('deliverables')->nullable();
                $table->text('offer_note')->nullable();
                $table->timestamps();
                $table->unique(['negotiation_id', 'version'], 'uq_freelance_offer_negotiation_version');
                $table->index(['sender_role', 'sender_user_id'], 'idx_freelance_offer_sender');
                $table->foreign('negotiation_id', 'fk_freelance_offer_negotiation')
                    ->references('id_negotiation')->on('student_freelance_marketplace_negotiations')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('student_freelance_marketplace_agreements')) {
            Schema::create('student_freelance_marketplace_agreements', function (Blueprint $table): void {
                $table->bigIncrements('id_agreement');
                $table->unsignedBigInteger('negotiation_id');
                $table->unsignedBigInteger('offer_id');
                $table->unsignedInteger('offer_version');
                $table->unsignedBigInteger('buyer_user_id');
                $table->unsignedBigInteger('seller_user_id');
                $table->timestamp('buyer_locked_at')->nullable();
                $table->timestamp('seller_locked_at')->nullable();
                $table->timestamp('locked_at')->nullable();
                $table->char('agreement_hash', 64);
                $table->longText('agreement_snapshot');
                $table->string('status', 24)->default('WAITING_BOTH')->index();
                $table->timestamps();
                $table->unique(['negotiation_id', 'offer_id'], 'uq_freelance_agreement_offer');
                $table->foreign('negotiation_id', 'fk_freelance_agreement_negotiation')
                    ->references('id_negotiation')->on('student_freelance_marketplace_negotiations')->cascadeOnDelete();
                $table->foreign('offer_id', 'fk_freelance_agreement_offer')
                    ->references('id_offer')->on('student_freelance_marketplace_offers')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('student_freelance_marketplace_reviews')) {
            Schema::create('student_freelance_marketplace_reviews', function (Blueprint $table): void {
                $table->bigIncrements('id_review');
                $table->unsignedBigInteger('marketplace_order_id');
                $table->unique('marketplace_order_id', 'uq_fmm_review_order');
                $table->string('seller_student_id', 64)->index();
                $table->string('buyer_type', 20);
                $table->string('buyer_reference_id', 64);
                $table->unsignedBigInteger('reviewer_user_id');
                $table->unsignedTinyInteger('rating');
                $table->text('comment')->nullable();
                $table->boolean('is_visible')->default(true);
                $table->timestamps();
                $table->foreign('marketplace_order_id', 'fk_freelance_review_order')
                    ->references('id_marketplace_order')->on('student_freelance_marketplace_orders')->cascadeOnDelete();
                $table->index(['seller_student_id', 'is_visible', 'created_at'], 'idx_freelance_review_student_visible');
            });
        }

        if (! Schema::hasTable('student_freelance_reputations')) {
            Schema::create('student_freelance_reputations', function (Blueprint $table): void {
                $table->bigIncrements('id_reputation');
                $table->string('id_student', 64)->unique();
                $table->decimal('reputation_score', 5, 2)->default(60);
                $table->decimal('average_rating', 3, 2)->default(0);
                $table->unsignedInteger('review_count')->default(0);
                $table->unsignedInteger('jobs_total')->default(0);
                $table->unsignedInteger('jobs_completed')->default(0);
                $table->unsignedInteger('jobs_active')->default(0);
                $table->unsignedInteger('jobs_cancelled')->default(0);
                $table->timestamp('calculated_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('student_freelance_reputation_events')) {
            Schema::create('student_freelance_reputation_events', function (Blueprint $table): void {
                $table->bigIncrements('id_event');
                $table->string('id_student', 64)->index();
                $table->string('event_type', 40);
                $table->string('source_type', 40);
                $table->unsignedBigInteger('source_id');
                $table->smallInteger('score_delta')->default(0);
                $table->string('description', 255);
                $table->timestamp('created_at')->useCurrent();
                $table->unique(['id_student', 'event_type', 'source_type', 'source_id'], 'uq_freelance_reputation_source');
            });
        }

        if (! Schema::hasTable('student_freelance_marketplace_disputes')) {
            Schema::create('student_freelance_marketplace_disputes', function (Blueprint $table): void {
                $table->bigIncrements('id_dispute');
                $table->unsignedBigInteger('marketplace_order_id');
                $table->string('filed_by_role', 20);
                $table->string('filed_by_reference_id', 64);
                $table->unsignedBigInteger('filed_by_user_id');
                $table->string('reason_code', 48);
                $table->string('order_status_before_dispute', 32)->nullable();
                $table->longText('details');
                $table->string('status', 32)->default('UNDER_REVIEW')->index();
                $table->timestamp('review_deadline_at');
                $table->unsignedBigInteger('appealed_by_user_id')->nullable();
                $table->text('appeal_note')->nullable();
                $table->timestamp('appealed_at')->nullable();
                $table->string('decision', 32)->nullable();
                $table->text('admin_note')->nullable();
                $table->unsignedBigInteger('decided_by_user_id')->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->string('refund_status', 32)->default('NOT_REQUESTED');
                $table->timestamps();
                $table->foreign('marketplace_order_id', 'fk_freelance_dispute_order')
                    ->references('id_marketplace_order')->on('student_freelance_marketplace_orders')->cascadeOnDelete();
                $table->index(['status', 'review_deadline_at'], 'idx_freelance_dispute_queue');
                $table->index(['marketplace_order_id', 'created_at'], 'idx_freelance_dispute_order_history');
            });
        }

        if (! Schema::hasTable('student_freelance_marketplace_dispute_evidence')) {
            Schema::create('student_freelance_marketplace_dispute_evidence', function (Blueprint $table): void {
                $table->bigIncrements('id_evidence');
                $table->unsignedBigInteger('dispute_id');
                $table->unsignedBigInteger('submitted_by_user_id');
                $table->string('description', 500)->nullable();
                $table->string('file_path', 255)->nullable();
                $table->string('file_name', 255)->nullable();
                $table->string('external_url', 2048)->nullable();
                $table->timestamps();
                $table->foreign('dispute_id', 'fk_freelance_dispute_evidence')
                    ->references('id_dispute')->on('student_freelance_marketplace_disputes')->cascadeOnDelete();
                $table->index(['dispute_id', 'created_at'], 'idx_freelance_dispute_evidence');
            });
        }

        // Keep existing REQUESTED marketplace orders usable: migrate them into
        // the new negotiation workspace with a clearly marked first offer.
        if (Schema::hasTable('student_freelance_marketplace_orders')
            && Schema::hasTable('students') && Schema::hasTable('companies') && Schema::hasTable('users')) {
            $legacyOrders = DB::table('student_freelance_marketplace_orders')
                ->whereIn('status', ['REQUESTED', 'NEGOTIATING'])
                ->whereNotExists(function ($query): void {
                    $query->selectRaw('1')
                        ->from('student_freelance_marketplace_negotiations as n')
                        ->whereColumn('n.marketplace_order_id', 'student_freelance_marketplace_orders.id_marketplace_order');
                })->get();

            foreach ($legacyOrders as $order) {
                $buyerUserId = match (strtoupper((string) $order->buyer_type)) {
                    'STUDENT' => ! empty($order->buyer_student_id)
                        ? DB::table('students')->where('id_student', (string) $order->buyer_student_id)->value('id_user') : null,
                    'COMPANY' => ! empty($order->buyer_company_id)
                        ? DB::table('companies')->where('id_company', (int) $order->buyer_company_id)->value('id_user') : null,
                    'CLIENT' => ! empty($order->buyer_client_id) && Schema::hasTable('clients')
                        ? DB::table('clients')->where('id_client', (int) $order->buyer_client_id)->value('id_user') : null,
                    default => null,
                };
                if (! $buyerUserId) {
                    continue;
                }

                $negotiationId = (int) DB::table('student_freelance_marketplace_negotiations')->insertGetId([
                    'marketplace_order_id' => $order->id_marketplace_order,
                    'current_version' => 1,
                    'status' => 'OPEN',
                    'created_at' => $order->created_at ?: now(),
                    'updated_at' => now(),
                ]);
                DB::table('student_freelance_marketplace_offers')->insert([
                    'negotiation_id' => $negotiationId,
                    'version' => 1,
                    'sender_role' => strtoupper((string) $order->buyer_type),
                    'sender_user_id' => (int) $buyerUserId,
                    'proposed_amount' => (float) $order->amount,
                    'proposed_deadline' => $order->deadline,
                    'scope_of_work' => (string) $order->brief,
                    'deliverables' => json_encode([], JSON_UNESCAPED_UNICODE),
                    'offer_note' => 'Penawaran awal hasil migrasi pesanan lama. Kedua pihak perlu meninjau dan mengonfirmasi ruang lingkup pada negosiasi.',
                    'created_at' => $order->created_at ?: now(),
                    'updated_at' => now(),
                ]);
                if (strtoupper((string) $order->status) === 'REQUESTED') {
                    DB::table('student_freelance_marketplace_orders')
                        ->where('id_marketplace_order', $order->id_marketplace_order)
                        ->update(['status' => 'NEGOTIATING', 'updated_at' => now()]);
                }
            }
        }

        // Seed the initial reputation snapshots from historical marketplace
        // completions without fabricating ratings that were never collected.
        if (Schema::hasTable('students') && Schema::hasTable('student_freelance_marketplace_orders')) {
            foreach (DB::table('students')->pluck('id_student') as $studentId) {
                $studentId = (string) $studentId;
                $completed = (int) DB::table('student_freelance_marketplace_orders')
                    ->where('seller_student_id', $studentId)->where('status', 'COMPLETED')->count();
                $total = (int) DB::table('student_freelance_marketplace_orders')
                    ->where('seller_student_id', $studentId)->where('status', '<>', 'DECLINED')->count();
                $active = (int) DB::table('student_freelance_marketplace_orders')
                    ->where('seller_student_id', $studentId)
                    ->whereIn('status', ['IN_PROGRESS', 'SUBMITTED_FOR_REVIEW', 'REVISION_REQUESTED', 'UNDER_REVIEW'])->count();
                $cancelled = (int) DB::table('student_freelance_marketplace_orders')
                    ->where('seller_student_id', $studentId)->where('status', 'CANCELLED')->count();
                DB::table('student_freelance_reputations')->insertOrIgnore([
                    'id_student' => $studentId,
                    'reputation_score' => min(80, 60 + min(20, $completed * 2)),
                    'average_rating' => 0,
                    'review_count' => 0,
                    'jobs_total' => $total,
                    'jobs_completed' => $completed,
                    'jobs_active' => $active,
                    'jobs_cancelled' => $cancelled,
                    'calculated_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_freelance_marketplace_dispute_evidence');
        Schema::dropIfExists('student_freelance_marketplace_disputes');
        Schema::dropIfExists('student_freelance_reputation_events');
        Schema::dropIfExists('student_freelance_reputations');
        Schema::dropIfExists('student_freelance_marketplace_reviews');
        Schema::dropIfExists('student_freelance_marketplace_agreements');
        Schema::dropIfExists('student_freelance_marketplace_offers');
        Schema::dropIfExists('student_freelance_marketplace_negotiations');
        if (Schema::hasTable('student_freelance_marketplace_orders')) {
            Schema::table('student_freelance_marketplace_orders', function (Blueprint $table): void {
                foreach (['agreement_locked_at', 'under_review_at'] as $column) {
                    if (Schema::hasColumn('student_freelance_marketplace_orders', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
