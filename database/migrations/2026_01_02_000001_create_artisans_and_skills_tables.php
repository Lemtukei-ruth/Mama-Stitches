<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artisans', function (Blueprint $table) {
            $table->id();
            $table->string('artisan_no', 30)->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('community', 100)->nullable()->index();
            $table->string('location', 190)->nullable()->index();
            $table->text('private_notes')->nullable();
            $table->string('stage', 30)->default('learner')->index();
            $table->string('status', 30)->default('active')->index();

            // Public profile fields (strictly separated from private operational records)
            $table->string('public_display_name', 150)->nullable();
            $table->text('public_bio')->nullable();
            $table->string('public_photo_path', 500)->nullable();
            $table->dateTime('public_consent_at')->nullable();
            $table->dateTime('public_published_at')->nullable()->index();
            $table->foreignId('public_approved_by')->nullable()->constrained('users')->nullOnDelete();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('artisan_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('artisan_id')->constrained('artisans')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->restrictOnDelete();
            $table->string('proficiency', 30)->default('beginner');
            $table->date('assessed_at')->nullable();
            $table->foreignId('assessor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['artisan_id', 'skill_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('artisan_skills');
        Schema::dropIfExists('skills');
        Schema::dropIfExists('artisans');
    }
};
