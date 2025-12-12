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
            // Add implementation plan as longText; keep nullable for existing records
            if (! Schema::hasColumn('change_managements', 'rencana_implementasi')) {
                $table->longText('rencana_implementasi')->nullable()->after('dampak_jika_tidak');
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
            if (Schema::hasColumn('change_managements', 'rencana_implementasi')) {
                $table->dropColumn('rencana_implementasi');
            }
        });
    }
};
