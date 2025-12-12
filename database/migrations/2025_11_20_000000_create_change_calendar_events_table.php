<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateChangeCalendarEventsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('change_calendar_events', function (Blueprint $table) {
            $table->id();
            // link to RFC (change management)
            $table->unsignedBigInteger('change_management_id')->unique();

            // basic event info
            $table->string('title')->nullable();
            $table->text('description')->nullable();

            // schedule
            $table->dateTime('jadwal_mulai');
            $table->dateTime('jadwal_selesai');
            $table->boolean('is_all_day')->default(false);

            // who scheduled it
            $table->unsignedBigInteger('dijadwalkan_oleh')->nullable();

            // status for the calendar entry (scheduled, cancelled, completed)
            $table->string('status')->default('scheduled');

            // optional color or category to display on calendar UI
            $table->string('color')->nullable();

            $table->timestamps();

            // indexes & constraints
            $table->index('jadwal_mulai');
            $table->index('jadwal_selesai');
            // prevent exact duplicate time ranges
            $table->unique(['jadwal_mulai', 'jadwal_selesai'], 'cc_ev_unique_start_end');

            // foreign keys (cascade remove when RFC deleted).
            $table->foreign('change_management_id')
                ->references('id')
                ->on('change_managements')
                ->onDelete('cascade');

            // optional user FK; if your users table has a different name/PK adjust accordingly
            $table->foreign('dijadwalkan_oleh')
                ->references('id')
                ->on('users')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('change_calendar_events', function (Blueprint $table) {
            $table->dropForeign(['change_management_id']);
            $table->dropForeign(['dijadwalkan_oleh']);
        });

        Schema::dropIfExists('change_calendar_events');
    }
}
