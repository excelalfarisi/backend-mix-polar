<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_freelance_offers')) {
            Schema::create('company_freelance_offers', function (Blueprint $table): void {
                $table->bigIncrements('id_freelance_offer');
                $table->string('offer_code', 48)->unique();
                $table->unsignedBigInteger('id_company')->index();
                $table->string('id_student', 64)->index();
                $table->string('project_title', 180);
                $table->string('project_type', 32);
                $table->string('client_reference', 80)->nullable();
                $table->longText('project_summary');
                $table->longText('scope_of_work');
                $table->longText('scope_exclusions')->nullable();
                $table->json('deliverables');
                $table->json('technology_stack')->nullable();
                $table->string('work_model', 24)->default('REMOTE');
                $table->string('work_location', 255)->nullable();
                $table->date('start_date');
                $table->date('target_end_date');
                $table->string('estimated_duration', 80);
                $table->decimal('budget_amount', 14, 2);
                $table->char('currency', 3)->default('IDR');
                $table->unsignedTinyInteger('payment_due_days')->default(7);
                $table->unsignedTinyInteger('revision_rounds')->default(2);
                $table->unsignedTinyInteger('acceptance_period_days')->default(5);
                $table->unsignedSmallInteger('bugfix_warranty_days')->default(30);
                $table->unsignedSmallInteger('support_period_days')->default(30);
                $table->longText('client_inputs');
                $table->longText('acceptance_criteria');
                $table->longText('change_request_terms');
                $table->longText('intellectual_property_terms');
                $table->longText('confidentiality_terms');
                $table->longText('security_terms');
                $table->longText('termination_terms');
                $table->longText('dispute_terms');
                $table->longText('tax_terms');
                $table->longText('communication_terms');
                $table->boolean('portfolio_permission')->default(false);
                $table->longText('terms_snapshot');
                $table->string('status', 24)->default('SENT')->index();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('responded_at')->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->char('accepted_terms_hash', 64)->nullable();
                $table->text('response_note')->nullable();
                $table->timestamps();
                $table->index(['id_company', 'id_student', 'status'], 'idx_freelance_offer_company_student_status');
                $table->index(['id_student', 'status'], 'idx_freelance_offer_student_status');
            });
        }

        if (! Schema::hasTable('company_freelance_offer_milestones')) {
            Schema::create('company_freelance_offer_milestones', function (Blueprint $table): void {
                $table->bigIncrements('id_freelance_milestone');
                $table->unsignedBigInteger('id_freelance_offer')->index();
                $table->unsignedTinyInteger('milestone_order');
                $table->string('milestone_title', 150);
                $table->longText('description');
                $table->decimal('payment_percent', 5, 2);
                $table->date('due_date')->nullable();
                $table->string('status', 24)->default('PENDING');
                $table->timestamp('accepted_at')->nullable();
                $table->timestamps();
                $table->unique(['id_freelance_offer', 'milestone_order'], 'uq_freelance_offer_milestone_order');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('company_freelance_offer_milestones');
        Schema::dropIfExists('company_freelance_offers');
    }
};
