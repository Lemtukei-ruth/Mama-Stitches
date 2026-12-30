<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('production_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 40)->unique();
            $table->foreignId('finished_stock_item_id')->constrained('stock_items')->restrictOnDelete();
            // Nullable FK link to product_variants added in Phase 5 (Catalogue).
            $table->unsignedBigInteger('product_variant_id')->nullable()->index();
            $table->decimal('target_quantity', 12, 3);
            $table->date('due_date')->nullable()->index();
            $table->text('specifications')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('production_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_order_id')->constrained('production_orders')->restrictOnDelete();
            $table->foreignId('artisan_id')->constrained('artisans')->restrictOnDelete();
            $table->decimal('assigned_quantity', 12, 3);
            $table->decimal('agreed_rate', 12, 2);
            $table->char('currency', 3)->default('KES');
            $table->string('rate_basis', 30)->default('per_piece');
            $table->string('status', 30)->default('assigned')->index();
            $table->dateTime('assigned_at');
            $table->dateTime('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['production_order_id', 'artisan_id']);
        });

        Schema::create('material_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_assignment_id')->constrained('production_assignments')->restrictOnDelete();
            $table->foreignId('stock_item_id')->constrained('stock_items')->restrictOnDelete();
            $table->foreignId('stock_location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->decimal('issued_quantity', 14, 3);
            $table->decimal('returned_quantity', 14, 3)->default(0);
            $table->decimal('consumed_quantity', 14, 3)->default(0);
            $table->decimal('wasted_quantity', 14, 3)->default(0);
            $table->foreignId('issue_movement_id')->constrained('stock_movements')->restrictOnDelete();
            $table->foreignId('return_movement_id')->nullable()->constrained('stock_movements')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('quality_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_assignment_id')->constrained('production_assignments')->restrictOnDelete();
            $table->decimal('submitted_quantity', 12, 3);
            $table->decimal('accepted_quantity', 12, 3)->default(0);
            $table->decimal('rejected_quantity', 12, 3)->default(0);
            $table->decimal('rework_quantity', 12, 3)->default(0);
            $table->string('outcome', 30)->index();
            $table->foreignId('inspected_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('inspected_at')->index();
            $table->text('notes')->nullable();
            $table->string('evidence_path', 500)->nullable();

            // Tracks one-time receipt of accepted_quantity into saleable finished stock (PROD-03).
            $table->dateTime('received_to_stock_at')->nullable();
            $table->foreignId('receipt_movement_id')->nullable()->constrained('stock_movements')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quality_inspections');
        Schema::dropIfExists('material_issues');
        Schema::dropIfExists('production_assignments');
        Schema::dropIfExists('production_orders');
    }
};
