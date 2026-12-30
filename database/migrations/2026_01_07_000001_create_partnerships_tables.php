<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->string('category', 40)->default('ngo')->index();
            $table->string('website', 255)->nullable();
            $table->string('location', 190)->nullable();
            $table->text('focus_areas')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('partner_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('designation', 120)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('phone', 40)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('partner_engagements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->date('engagement_date')->index();
            $table->string('channel', 60);
            $table->string('subject', 180);
            $table->text('summary');
            $table->text('next_action')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->foreignId('owner_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_engagements');
        Schema::dropIfExists('partner_contacts');
        Schema::dropIfExists('partners');
    }
};
