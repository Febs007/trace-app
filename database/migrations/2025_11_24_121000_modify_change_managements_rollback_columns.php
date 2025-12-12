<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('change_managements', function (Blueprint $table) {
            // Add long text rencana_rollback if not present (keeps compatibility)
            if (! Schema::hasColumn('change_managements', 'rencana_rollback')) {
                $table->text('rencana_rollback')->nullable()->after('rencana_implementasi');
            }

            // Remove old rollback_plan column if exists (was a short string)
            if (Schema::hasColumn('change_managements', 'rollback_plan')) {
                $table->dropColumn('rollback_plan');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('change_managements', function (Blueprint $table) {
            if (! Schema::hasColumn('change_managements', 'rollback_plan')) {
                $table->string('rollback_plan')->nullable()->after('rencana_implementasi');
            }

            if (Schema::hasColumn('change_managements', 'rencana_rollback')) {
                $table->dropColumn('rencana_rollback');
            }
        });
    }
};
