<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artisan_payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_no', 40)->unique();
            $table->foreignId('artisan_id')->constrained('artisans')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('KES');
            $table->string('status', 30)->default('prepared')->index();
            $table->foreignId('prepared_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->string('channel', 60)->nullable();
            $table->string('reference', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('artisan_payment_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artisan_payment_id')->constrained('artisan_payments')->cascadeOnDelete();
            $table->foreignId('production_assignment_id')->constrained('production_assignments')->restrictOnDelete();
            $table->foreignId('quality_inspection_id')->unique()->constrained('quality_inspections')->restrictOnDelete();
            $table->decimal('accepted_quantity', 12, 3);
            $table->decimal('agreed_rate', 12, 2);
            $table->decimal('line_amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->string('description', 255);
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('KES');
            $table->date('incurred_on')->index();
            // Nullable project reference for Phase 7 restricted grant/project separation.
            $table->unsignedBigInteger('funded_project_id')->nullable()->index();
            $table->boolean('is_restricted_project')->default(false)->index();
            $table->string('receipt_path', 500)->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('product_cost_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('component_type', 30)->index();
            $table->string('description', 200);
            $table->decimal('quantity', 12, 3)->default(1);
            $table->decimal('unit_cost', 12, 2);
            $table->decimal('total_cost', 12, 2);
            $table->char('currency', 3)->default('KES');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_cost_components');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('artisan_payment_lines');
        Schema::dropIfExists('artisan_payments');
    }
};
