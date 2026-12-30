<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('location_type', 30)->index();
            $table->foreignId('artisan_id')->nullable()->constrained('artisans')->restrictOnDelete();
            $table->string('address_or_description', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('stock_items', function (Blueprint $table) {
            $table->id();
            $table->string('code', 80)->unique();
            $table->string('name', 180);
            $table->text('description')->nullable();
            $table->string('item_type', 30)->index();
            // FK to product_variants is added in Phase 5 (catalogue).
            $table->unsignedBigInteger('product_variant_id')->nullable()->index();
            $table->string('unit', 30);
            $table->decimal('minimum_level', 14, 3)->default(0);
            $table->decimal('standard_cost', 12, 2)->nullable();
            $table->char('currency', 3)->default('KES');
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Cached balances (reconciled against the ledger).
        Schema::create('stock_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_item_id')->constrained('stock_items')->restrictOnDelete();
            $table->foreignId('stock_location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->decimal('quantity_on_hand', 14, 3)->default(0);
            $table->decimal('quantity_reserved', 14, 3)->default(0);
            $table->timestamp('updated_at')->nullable();

            $table->unique(['stock_item_id', 'stock_location_id']);
        });

        // Authoritative, immutable ledger. Quantities are signed (+ in / − out).
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_item_id')->constrained('stock_items')->restrictOnDelete();
            $table->foreignId('stock_location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->string('movement_type', 30)->index();
            $table->decimal('quantity', 14, 3);
            $table->decimal('balance_after', 14, 3);
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->char('currency', 3)->nullable();
            $table->string('reference_type', 60)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->uuid('transfer_group_id')->nullable()->index();
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['stock_item_id', 'stock_location_id', 'created_at']);
            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->uuid('transfer_group_id')->unique();
            $table->foreignId('stock_item_id')->constrained('stock_items')->restrictOnDelete();
            $table->foreignId('from_location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->foreignId('to_location_id')->constrained('stock_locations')->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('stock_balances');
        Schema::dropIfExists('stock_items');
        Schema::dropIfExists('stock_locations');
    }
};
