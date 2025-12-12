<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add new enum value to status and add post_implementation_review_id column
        Schema::table('change_managements', function (Blueprint $table) {
            // remove legacy is_closed column if present
            // if (Schema::hasColumn('change_managements', 'is_closed')) {
            //     try {
            //         $table->dropColumn('is_closed');
            //     } catch (\Throwable $e) {
            //         // Some DB engines / versions may not allow drop in same statement; ignore here
            //     }
            // }

            if (! Schema::hasColumn('change_managements', 'post_implementation_review_id')) {
                $table->unsignedBigInteger('post_implementation_review_id')->nullable()->after('diimplementasi_oleh')->index();
            }

            // add status_implementasi enum (nullable)
            if (! Schema::hasColumn('change_managements', 'status_implementasi')) {
                $table->enum('status_implementasi', ['berhasil', 'berhasil dengan catatan', 'gagal'])->nullable()->after('status');
            }
        });

        // Update enum values for status to include 'post_implementation_review'
        $enumValues = [
            'submitted',
            'in_review',
            'verified',
            'approved_internal',
            'approved_final',
            'approved_emergency',
            'scheduled',
            'implemented',
            'post_implementation_review',
            'rejected',
            'completed',
        ];

        $enumList = "'" . implode("','", $enumValues) . "'";

        DB::statement("ALTER TABLE `change_managements` MODIFY `status` ENUM($enumList) NOT NULL DEFAULT 'submitted'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove column if exists
        Schema::table('change_managements', function (Blueprint $table) {
            if (Schema::hasColumn('change_managements', 'post_implementation_review_id')) {
                $table->dropIndex(['post_implementation_review_id']);
                $table->dropColumn('post_implementation_review_id');
            }

            // remove status_implementasi if exists
            if (Schema::hasColumn('change_managements', 'status_implementasi')) {
                $table->dropColumn('status_implementasi');
            }

            // restore is_closed column if missing
            // if (! Schema::hasColumn('change_managements', 'is_closed')) {
            //     $table->enum('is_closed', ['Y', 'N'])->default('N')->after('status');
            // }
        });

        // Revert enum: remove post_implementation_review value
        $enumValues = [
            'submitted',
            'in_review',
            'verified',
            'approved_internal',
            'approved_final',
            'approved_emergency',
            'scheduled',
            'implemented',
            'completed',
            'failed',
            'rejected',
        ];

        $enumList = "'" . implode("','", $enumValues) . "'";
        DB::statement("ALTER TABLE `change_managements` MODIFY `status` ENUM($enumList) NOT NULL DEFAULT 'submitted'");
    }
};
