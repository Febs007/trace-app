<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('patch_jobs', function (Blueprint $table) {
            $table->id();

            // Informasi Patch
            $table->string('patch_name');
            $table->enum('patch_category', ['security', 'critical', 'feature']);
            $table->enum('vendor', ['windows', 'linux', 'third_party']);
            $table->string('patch_version')->nullable(); // KB number atau versi
            $table->string('release_note')->nullable();

            // Target Penerapan
            $table->json('target_device_group')->nullable();
            $table->enum('environment', ['production', 'testing', 'staging'])
                ->default('production');
            $table->unsignedBigInteger('prerequisite_patch_id')->nullable();

            // Maintenance Window
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->float('estimated_duration')->nullable();
            $table->boolean('allowed_downtime')->default(false);
            $table->string('estimated_downtime')->nullable();

            // Mode Distribusi
            $table->enum('rollout_method', ['staged', 'full'])->default('full');
            $table->integer('batch_size')->nullable();
            $table->boolean('auto_retry')->default(false);

            // Checklist & Catatan Teknis
            $table->text('pre_patch_checklist')->nullable();
            $table->text('post_patch_checklist')->nullable();
            $table->text('rollback_plan')->nullable();
            $table->text('additional_notes')->nullable();

            $table->timestamps();

            // Index untuk foreign key relationship
            $table->index('prerequisite_patch_id');

            // Index untuk query performance
            $table->index(['patch_category', 'environment']);
            $table->index(['start_time', 'end_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patch_jobs');
    }
};
