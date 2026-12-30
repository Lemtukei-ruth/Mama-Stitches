<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('funding_opportunities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->string('title', 200);
            $table->string('funding_type', 40)->default('grant');
            $table->decimal('amount_min', 14, 2)->nullable();
            $table->decimal('amount_max', 14, 2)->nullable();
            $table->char('currency', 3)->default('KES');
            $table->date('deadline')->nullable();
            $table->text('eligibility')->nullable();
            $table->text('focus_areas')->nullable();
            $table->string('source_url', 500)->nullable();
            $table->string('status', 30)->default('identified');
            $table->foreignId('owner_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['status', 'deadline']);
        });

        Schema::create('funding_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opportunity_id')->nullable()->constrained('funding_opportunities')->nullOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->nullOnDelete();
            $table->string('title', 200);
            $table->text('project_summary')->nullable();
            $table->text('objectives')->nullable();
            $table->text('beneficiaries')->nullable();
            $table->string('implementation_location', 190)->nullable();
            $table->decimal('requested_amount', 14, 2);
            $table->char('currency', 3)->default('KES');
            $table->string('status', 30)->default('draft');
            $table->date('submission_date')->nullable();
            $table->string('reference', 120)->nullable();
            $table->foreignId('owner_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['status', 'submission_date']);
        });

        Schema::create('application_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('funding_applications')->cascadeOnDelete();
            $table->string('document_type', 80);
            $table->string('title', 180);
            $table->string('private_path', 500);
            $table->string('version', 30)->nullable();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('application_budget_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('funding_applications')->cascadeOnDelete();
            $table->string('category', 120);
            $table->string('description', 255);
            $table->decimal('quantity', 12, 3)->nullable();
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3)->default('KES');
            $table->timestamps();
        });

        Schema::create('funded_projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->unique()->constrained('funding_applications')->restrictOnDelete();
            $table->string('project_code', 40)->unique();
            $table->string('title', 200);
            $table->decimal('approved_amount', 14, 2);
            $table->char('currency', 3)->default('KES');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('conditions')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('project_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('funded_projects')->cascadeOnDelete();
            $table->string('title', 180);
            $table->date('due_date')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->string('status', 30)->default('pending');
            $table->string('evidence_path', 500)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('project_expenditures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('funded_projects')->restrictOnDelete();
            $table->foreignId('expense_id')->nullable()->constrained('expenses')->nullOnDelete();
            $table->string('category', 120);
            $table->string('description', 255);
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3)->default('KES');
            $table->date('spent_on')->index();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('project_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('funded_projects')->cascadeOnDelete();
            $table->string('report_type', 30)->default('progress');
            $table->date('period_start');
            $table->date('period_end');
            $table->date('due_date')->nullable();
            $table->dateTime('submitted_at')->nullable();
            $table->string('document_path', 500)->nullable();
            $table->string('status', 30)->default('draft');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_reports');
        Schema::dropIfExists('project_expenditures');
        Schema::dropIfExists('project_milestones');
        Schema::dropIfExists('funded_projects');
        Schema::dropIfExists('application_budget_lines');
        Schema::dropIfExists('application_documents');
        Schema::dropIfExists('funding_applications');
        Schema::dropIfExists('funding_opportunities');
    }
};
