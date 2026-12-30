<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_programmes', function (Blueprint $table) {
            $table->id();
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('skill_focus', 255)->nullable();
            $table->date('start_date')->nullable()->index();
            $table->date('end_date')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('training_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('programme_id')->constrained('training_programmes')->restrictOnDelete();
            $table->string('title', 180);
            $table->date('session_date')->index();
            $table->string('location', 190)->nullable();
            $table->string('trainer_name', 150)->nullable();
            $table->text('objectives')->nullable();
            $table->timestamps();
        });

        Schema::create('training_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('training_sessions')->cascadeOnDelete();
            $table->foreignId('artisan_id')->constrained('artisans')->restrictOnDelete();
            $table->string('attendance_status', 30)->default('registered');
            $table->string('completion_status', 30)->default('enrolled');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['session_id', 'artisan_id']);
        });

        Schema::create('training_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained('training_participants')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->restrictOnDelete();
            $table->decimal('score', 5, 2)->nullable();
            $table->string('outcome', 30)->index();
            $table->string('evidence_path', 500)->nullable();
            $table->foreignId('assessor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('assessed_at')->index();
            $table->text('assessor_comments')->nullable();
            $table->text('recommended_next_steps')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training_assessments');
        Schema::dropIfExists('training_participants');
        Schema::dropIfExists('training_sessions');
        Schema::dropIfExists('training_programmes');
    }
};
