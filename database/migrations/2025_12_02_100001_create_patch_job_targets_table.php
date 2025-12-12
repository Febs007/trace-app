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
        Schema::create('patch_job_targets', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('patch_job_id');
            $table->unsignedBigInteger('ci_id'); // FK ke tabel CI

            // Status Patch
            $table->enum('status', [
                'staged',
                'deploying',
                'awaiting_reboot',
                'succeeded',
                'failed'
            ])->default('staged');

            // Log Detail
            $table->dateTime('start_time')->nullable();
            $table->dateTime('end_time')->nullable();
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();

            $table->timestamps();

            // Foreign key constraints
            $table->foreign('patch_job_id')->references('id')->on('patch_jobs')->onDelete('cascade');

            // Indexes untuk performance
            $table->index('ci_id');
            $table->index(['patch_job_id', 'status']);
            $table->index(['status', 'start_time']);

            // Unique constraint untuk mencegah duplikasi patch job pada CI yang sama
            $table->unique(['patch_job_id', 'ci_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patch_job_targets');
    }
};
