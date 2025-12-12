<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Jalankan migrasi update tabel change_managements.
     */
    public function up()
    {
        Schema::table('change_managements', function (Blueprint $table) {
            // 🔹 Tambahkan kolom alasan_penolakan jika belum ada
            if (!Schema::hasColumn('change_managements', 'alasan_penolakan')) {
                $table->text('alasan_penolakan')->nullable()->after('jenis_perubahan');
            }

            // 🔹 Tambahkan rollback_plan (untuk Major & Emergency)
            if (!Schema::hasColumn('change_managements', 'rollback_plan')) {
                $table->text('rollback_plan')->nullable()->after('alasan_penolakan');
            }

            // 🔹 Tambahkan kolom status approval berjenjang
            if (!Schema::hasColumn('change_managements', 'approved_by_opd')) {
                $table->enum('approved_by_opd', ['Y', 'N'])->default('N')->after('rollback_plan');
            }

            if (!Schema::hasColumn('change_managements', 'approved_by_diskominfo')) {
                $table->enum('approved_by_diskominfo', ['Y', 'N'])->default('N')->after('approved_by_opd');
            }
        });

        // 🔹 ENUM status sesuai seluruh siklus RFC
        $enumValues = [
            'submitted',           // diajukan oleh Service Desk
            'in_review',           // diproses oleh Admin OPD
            'verified',            // auto-verified (Standard Change)
            'approved_internal',   // disetujui internal (Minor/Major/Emergency - tahap 1)
            'approved_final',      // disetujui penuh (Minor/Major)
            'approved_emergency',  // disetujui cepat (Emergency)
            'scheduled',           // sudah dijadwalkan
            'implemented',         // sedang diimplementasi
            'completed',           // selesai implementasi
            'failed',              // gagal implementasi
            'rejected',            // ditolak di tahapan mana pun
        ];

        $enumList = "'" . implode("','", $enumValues) . "'";

        DB::statement("ALTER TABLE `change_managements` MODIFY `status` ENUM($enumList) NOT NULL DEFAULT 'submitted'");
    }

    /**
     * Rollback perubahan.
     */
    public function down()
    {
        Schema::table('change_managements', function (Blueprint $table) {
            $dropCols = ['alasan_penolakan', 'rollback_plan', 'approved_by_opd', 'approved_by_diskominfo'];

            foreach ($dropCols as $col) {
                if (Schema::hasColumn('change_managements', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        DB::statement("ALTER TABLE `change_managements` MODIFY `status` VARCHAR(50) NOT NULL DEFAULT 'draft'");
    }
};
