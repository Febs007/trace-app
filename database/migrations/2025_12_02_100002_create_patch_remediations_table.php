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
        Schema::create('patch_remediations', function (Blueprint $table) {
            $table->id();

            // Relasi ke target patch
            $table->unsignedBigInteger('patch_job_id');
            $table->unsignedBigInteger('ci_id');

            // Detail kegagalan
            $table->string('error_code')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('failed_at')->nullable();

            // Saran perbaikan dari sistem
            $table->text('auto_suggestion')->nullable();

            // Tracking retry
            $table->integer('retry_count')->default(0);
            $table->enum('retry_status', ['pending', 'success', 'failed'])->default('pending');
            $table->timestamp('last_retry_at')->nullable();

            // Untuk kasus remediasi manual
            $table->enum('status', ['open', 'in_progress', 'resolved', 'closed'])->default('open');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('handled_by')->nullable(); // user id

            $table->timestamps();

            // Foreign key constraints
            $table->foreign('patch_job_id')->references('id')->on('patch_jobs')->onDelete('cascade');
            $table->foreign('ci_id')->references('id')->on('configuration_items')->onDelete('cascade');
            $table->foreign('handled_by')->references('id')->on('users')->onDelete('set null');

            // Indexes untuk performance
            $table->index(['patch_job_id', 'ci_id']);
            $table->index(['status', 'retry_status']);
            $table->index(['failed_at', 'status']);
            $table->index('handled_by');

            // Unique constraint untuk mencegah duplikasi remediasi pada patch job dan CI yang sama
            $table->unique(['patch_job_id', 'ci_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patch_remediations');
    }
};
