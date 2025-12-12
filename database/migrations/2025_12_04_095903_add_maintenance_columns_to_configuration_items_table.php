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
        Schema::table('configuration_items', function (Blueprint $table) {
            $table->enum('maintenance_period', ['weekly', 'monthly'])
                ->nullable()
                ->after('notes')
                ->comment('Periode maintenance: weekly atau monthly');

            $table->date('maintenance_date')
                ->nullable()
                ->after('maintenance_period')
                ->comment('Tanggal maintenance terakhir atau terjadwal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('configuration_items', function (Blueprint $table) {
            $table->dropColumn(['maintenance_period', 'maintenance_date']);
        });
    }
};
