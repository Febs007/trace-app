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
        Schema::create('ci_relation', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('source_ci_id');
            $table->string('source_ci_type', 100);
            $table->unsignedBigInteger('target_ci_id');
            $table->string('target_ci_type', 100);
            $table->string('relation_type', 50);
            $table->json('metadata')->nullable();
            $table->string('status', 20)->default('active');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['source_ci_id', 'source_ci_type']);
            $table->index(['target_ci_id', 'target_ci_type']);
            $table->index('relation_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ci_relations');
    }
};
