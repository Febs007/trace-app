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
        Schema::create('configuration_item_maintenance', function (Blueprint $table) {
            $table->id();

            // Foreign key ke configuration_items
            $table->foreignId('configuration_item_id')
                ->constrained('configuration_items')
                ->onDelete('cascade')
                ->comment('ID Configuration Item yang di-maintenance');

            // Waktu maintenance
            $table->dateTime('start_time')
                ->comment('Waktu mulai maintenance');

            $table->dateTime('end_time')
                ->nullable()
                ->comment('Waktu selesai maintenance');

            // Catatan maintenance
            $table->longText('notes')
                ->nullable()
                ->comment('Catatan detail maintenance');

            $table->enum('type_maintenance', ['periode', 'insidental'])
                ->default('periode')
                ->comment('Type maintenance');

            $table->timestamps();

            // Indexes
            $table->index(['configuration_item_id', 'start_time'], 'ci_maintenance_ci_id_start_time_idx');
            $table->index('start_time', 'ci_maintenance_start_time_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('configuration_item_maintenance');
    }
};
