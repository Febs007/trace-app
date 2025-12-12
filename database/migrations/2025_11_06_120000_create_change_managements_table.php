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
        Schema::create('change_managements', function (Blueprint $table) {
            $table->bigIncrements('id');

            // Identitas dasar
            $table->string('nomor_rfc')->unique();
            $table->string('judul_perubahan');
            $table->string('status')->default('draft');
            $table->enum('is_closed', ['Y', 'N'])->default('N');

            // Data pemohon
            $table->string('nama_pemohon')->nullable();
            $table->string('nip_pemohon')->nullable();
            $table->string('opd_pemohon')->nullable();
            $table->string('no_hp_pemohon')->nullable();

            // Aset & CMDB
            $table->string('kategori_aset')->nullable(); // TI / Non-TI
            // id_aset: referensi ke ID aset pada CMDB Arise (external DB)
            // NOTE: cross-database foreign keys are not supported, so we only
            // store the id and index it for lookups.
            $table->unsignedBigInteger('id_aset')->nullable()->index()->comment('referensi id aset pada Arise (no FK)');
            $table->json('aset_terdampak')->nullable();

            // Deskripsi & alasan
            $table->text('deskripsi_aset')->nullable();
            $table->text('alasan_perubahan')->nullable();
            $table->text('dampak_perubahan')->nullable();
            $table->text('dampak_jika_tidak')->nullable();
            $table->decimal('biaya_estimasi', 15, 2)->nullable();

            // Risiko (otomatis dari ARISE)
            $table->decimal('risk_score_aset', 5, 2)->nullable(); // dari Haura/Arise
            $table->integer('exposure')->nullable(); // 1–4
            $table->integer('skor_risiko_change')->nullable(); // hasil akhir (max 100)
            $table->enum('level_dampak', ['Low', 'Medium', 'High'])->nullable();
            $table->enum('jenis_perubahan', ['Standard', 'Minor', 'Major', 'Emergency'])->nullable();

            // Implementasi
            $table->text('rencana_implementasi')->nullable();
            // $table->text('rencana_rollback')->nullable();
            $table->string('lampiran')->nullable();

            // Jadwal
            $table->datetime('jadwal_mulai')->nullable();
            $table->datetime('jadwal_selesai')->nullable();
            $table->datetime('waktu_mulai_pelaksanaan')->nullable();
            $table->datetime('waktu_selesai_pelaksanaan')->nullable();

            // Waktu log status
            $table->timestamp('waktu_diajukan')->nullable();
            $table->timestamp('waktu_disetujui')->nullable();
            $table->timestamp('waktu_selesai')->nullable();

            // Relasi user
            $table->unsignedBigInteger('dibuat_oleh')->nullable();
            $table->unsignedBigInteger('disetujui_oleh')->nullable();
            $table->unsignedBigInteger('dijadwalkan_oleh')->nullable();
            $table->unsignedBigInteger('diimplementasi_oleh')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('change_managements');
    }
};
