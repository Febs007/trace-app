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
        Schema::create('post_implementation_reviews', function (Blueprint $table) {
            $table->bigIncrements('id');

            // // foreign link to change_managements (one-to-one)
            // $table->unsignedBigInteger('change_management_id')->nullable()->index();

            // Deskripsi Perubahan
            $table->longText('deskripsi_perubahan')->nullable();

            // Waktu Implementasi (string, populated from jadwal_mulai - jadwal_selesai)
            $table->string('waktu_implementasi')->nullable();

            // Status enum: Berhasil, Berhasil dengan Catatan, Gagal & Rollback dijalankan
            $table->enum('status', ['Berhasil', 'Berhasil dengan Catatan', 'Gagal & Rollback dijalankan'])->default('Berhasil');

            // Catatan dan Catatan Rollback
            $table->longText('catatan')->nullable();
            $table->longText('catatan_rollback')->nullable();

            // Rekomendasi tindak lanjut
            $table->longText('rekomendasi')->nullable();

            // Optional: who created the review
            $table->unsignedBigInteger('created_by')->nullable()->index();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post_implementation_reviews');
    }
};
