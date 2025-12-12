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
        Schema::create('rollback_plans', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('change_management_id')->unique();

            // Rollback details
            $table->text('deskripsi')->nullable();
            $table->string('titik_pemulihan')->nullable();
            $table->string('durasi_estimasi')->nullable();

            // PIC pelaksana name (store display name, no FK to users table)
            $table->string('pic_pelaksana_name')->nullable();

            // Optional rollback schedule date
            $table->date('jadwal_rollback')->nullable();

            $table->timestamps();

            // Foreign keys
            $table->foreign('change_management_id')
                ->references('id')->on('change_managements')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('rollback_plans', function (Blueprint $table) {
            $table->dropForeign(['change_management_id']);
        });

        Schema::dropIfExists('rollback_plans');
    }
};
