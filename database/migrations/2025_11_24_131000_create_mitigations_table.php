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
        Schema::create('mitigations', function (Blueprint $table) {
            $table->bigIncrements('id');

            // detail mitigasi jika diperlukan
            $table->text('deskripsi')->nullable();
            $table->string('penanggung_jawab')->nullable()->comment('nama penanggung jawab mitigasi (string)');
            $table->string('durasi_estimasi')->nullable()->comment('durasi atau estimasi waktu mitigasi (opsional)');
            $table->string('lampiran')->nullable()->comment('path atau nama file lampiran pendukung (opsional)');

            $table->timestamps();
        });

        // add nullable mitigasi_id to change_managements
        Schema::table('change_managements', function (Blueprint $table) {
            $table->unsignedBigInteger('mitigasi_id')->nullable()->after('rencana_implementasi')->index();
            $table->foreign('mitigasi_id')->references('id')->on('mitigations')->onDelete('set null');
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
            if (Schema::hasColumn('change_managements', 'mitigasi_id')) {
                $table->dropForeign(['mitigasi_id']);
                $table->dropColumn('mitigasi_id');
            }
        });

        Schema::dropIfExists('mitigations');
    }
};
