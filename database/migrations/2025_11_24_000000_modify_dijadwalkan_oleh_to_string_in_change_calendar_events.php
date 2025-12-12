<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class ModifyDijadwalkanOlehToStringInChangeCalendarEvents extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Drop foreign key if exists and convert the column to string
        Schema::table('change_calendar_events', function (Blueprint $table) {
            // safe drop: if the FK exists this will remove it
            try {
                $table->dropForeign(['dijadwalkan_oleh']);
            } catch (\Throwable $e) {
                // ignore if it doesn't exist
            }
        });

        // MySQL ALTER to change column type. Using DB::statement avoids requiring doctrine/dbal.
        DB::statement('ALTER TABLE `change_calendar_events` MODIFY `dijadwalkan_oleh` VARCHAR(191) NULL');

        // Add new columns
        Schema::table('change_calendar_events', function (Blueprint $table) {
            $table->unsignedBigInteger('ci_id')->nullable()->after('change_management_id');
            $table->string('type')->nullable()->after('ci_id');

            // Add foreign key constraint for ci_id only if configuration_items table exists
            try {
                if (Schema::hasTable('configuration_items')) {
                    $table->foreign('ci_id')->references('id')->on('configuration_items')->onDelete('set null');
                }
            } catch (\Throwable $e) {
                // ignore if unable to add foreign key
            }
        });        // Make change_management_id nullable
        DB::statement('ALTER TABLE `change_calendar_events` MODIFY `change_management_id` BIGINT UNSIGNED NULL');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Remove new columns
        Schema::table('change_calendar_events', function (Blueprint $table) {
            try {
                $table->dropForeign(['ci_id']);
            } catch (\Throwable $e) {
                // ignore if it doesn't exist
            }
            $table->dropColumn(['ci_id', 'type']);
        });

        // Change change_management_id back to NOT NULL (if needed)
        DB::statement('ALTER TABLE `change_calendar_events` MODIFY `change_management_id` BIGINT UNSIGNED NOT NULL');

        // change back to unsigned big integer and re-create foreign key
        DB::statement('ALTER TABLE `change_calendar_events` MODIFY `dijadwalkan_oleh` BIGINT UNSIGNED NULL');

        Schema::table('change_calendar_events', function (Blueprint $table) {
            // re-add foreign key if users table exists
            try {
                $table->foreign('dijadwalkan_oleh')
                    ->references('id')
                    ->on('users')
                    ->onDelete('set null');
            } catch (\Throwable $e) {
                // ignore if unable to add (down migrations should be best-effort)
            }
        });
    }
}
