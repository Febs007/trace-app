<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ChangeManagement;
use App\Models\RollbackPlan;
use App\Models\Mitigation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class RfcAdvancedStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $today = Carbon::now()->format('Ymd');
        $created = 0;
        $rollbackCreated = 0;
        $mitigationCreated = 0;

        // Counter untuk nomor RFC (mulai dari 200 untuk membedakan dengan seeder lain)
        $counter = 200;

        // 1) Create 5 RFCs with status 'approved_internal'
        for ($i = 1; $i <= 5; $i++) {
            $seq = str_pad($counter, 3, '0', STR_PAD_LEFT);
            $nomor = 'RFC-' . $today . '-' . $seq;

            // Alternate between major and emergency
            $jenis = ($i % 2 === 1) ? 'major' : 'emergency';

            // Risk calculation
            if ($jenis === 'major') {
                $risk_score = 15 + ($i * 2); // 17,19,21,23,25
                $level_dampak = "Medium";
                $exposure = 3; // 2-3 assets
            } else { // emergency
                $risk_score = 20 + $i; // 21,22,23,24,25
                $level_dampak = "High";
                $exposure = 4; // >3 assets
            }

            $skor_risiko_change = $risk_score * $exposure;
            if ($skor_risiko_change > 100) $skor_risiko_change = 100;

            // Sample assets
            $sampleAssets = ['CI-Server-01', 'CI-Database-01', 'CI-Network-01', 'CI-Storage-01', 'CI-Firewall-01'];
            $assetCount = ($exposure === 3) ? 3 : 5;
            $impacted = array_slice($sampleAssets, 0, $assetCount);

            // Create Mitigation first
            $mitigation = Mitigation::create([
                'deskripsi' => "Mitigasi untuk RFC {$jenis} #{$i} - Backup sistem sebelum implementasi",
                'penanggung_jawab' => 'Tim IT Infrastructure',
                'durasi_estimasi' => 120, // minutes
                'lampiran' => null,
            ]);
            $mitigationCreated++;

            $rfc = ChangeManagement::create([
                'nomor_rfc' => $nomor,
                'judul_perubahan' => "RFC Approved Internal ({$jenis}) #{$i}",
                'status' => 'approved_internal',
                'is_closed' => 'N',
                'nama_pemohon' => 'Internal Approver',
                'nip_pemohon' => '19750101 199501 1 001',
                'opd_pemohon' => 'Dinas Komunikasi dan Informatika',
                'no_hp_pemohon' => '08121234567',
                'kategori_aset' => 'Aset TI',
                'id_aset' => rand(1, 10),
                'aset_terdampak' => json_encode($impacted),
                'deskripsi_aset' => 'Aset kritikal untuk operasional',
                'alasan_perubahan' => 'Peningkatan keamanan dan performa',
                'dampak_perubahan' => 'Peningkatan signifikan pada sistem',
                'dampak_jika_tidak' => 'Risiko keamanan tinggi',
                'biaya_estimasi' => 50000000.0,
                'risk_score_aset' => $risk_score,
                'exposure' => $exposure,
                'skor_risiko_change' => $skor_risiko_change,
                'level_dampak' => $level_dampak,
                'jenis_perubahan' => $jenis,
                'rencana_implementasi' => 'Implementasi bertahap dengan monitoring ketat',
                'rencana_rollback' => 'Rollback otomatis jika terjadi kegagalan',
                'mitigasi_id' => $mitigation->id,
                'lampiran' => null,
                'jadwal_mulai' => Carbon::now()->addDays(7),
                'jadwal_selesai' => Carbon::now()->addDays(14),
                'waktu_diajukan' => Carbon::now()->subDays(10),
                'dibuat_oleh' => 1,
            ]);

            // Create Rollback Plan
            RollbackPlan::create([
                'change_management_id' => $rfc->id,
                'deskripsi' => "Rencana rollback untuk {$nomor} - Restore dari backup sistem",
                'titik_pemulihan' => 'Backup sistem sebelum implementasi',
                'durasi_estimasi' => 60, // minutes
                'pic_pelaksana_name' => 'Tim Recovery Infrastructure',
                'jadwal_rollback' => Carbon::now()->addDays(15),
            ]);
            $rollbackCreated++;

            $created++;
            $counter++;
        }

        // 2) Create 5 RFCs with status 'approved_final'
        for ($i = 1; $i <= 5; $i++) {
            $seq = str_pad($counter, 3, '0', STR_PAD_LEFT);
            $nomor = 'RFC-' . $today . '-' . $seq;

            // Alternate between major and emergency
            $jenis = ($i % 2 === 1) ? 'emergency' : 'major';

            // Risk calculation
            if ($jenis === 'major') {
                $risk_score = 18 + ($i * 2); // 20,22,24,26 -> cap at 25
                if ($risk_score > 25) $risk_score = 25;
                $level_dampak = "Medium";
                $exposure = 3;
            } else { // emergency
                $risk_score = 22 + $i; // 23,24,25,26,27 -> cap at 25
                if ($risk_score > 25) $risk_score = 25;
                $level_dampak = "High";
                $exposure = 4;
            }

            $skor_risiko_change = $risk_score * $exposure;
            if ($skor_risiko_change > 100) $skor_risiko_change = 100;

            $sampleAssets = ['CI-Core-01', 'CI-Web-01', 'CI-DB-01', 'CI-Cache-01', 'CI-LB-01'];
            $assetCount = ($exposure === 3) ? 3 : 5;
            $impacted = array_slice($sampleAssets, 0, $assetCount);

            // Create Mitigation first
            $mitigation = Mitigation::create([
                'deskripsi' => "Mitigasi untuk RFC {$jenis} #{$i} - Monitoring real-time selama implementasi",
                'penanggung_jawab' => 'Tim Monitoring & Support',
                'durasi_estimasi' => 180, // minutes
                'lampiran' => null,
            ]);
            $mitigationCreated++;

            $rfc = ChangeManagement::create([
                'nomor_rfc' => $nomor,
                'judul_perubahan' => "RFC Approved Final ({$jenis}) #{$i}",
                'status' => 'approved_final',
                'is_closed' => 'N',
                'nama_pemohon' => 'Final Approver',
                'nip_pemohon' => '19700101 199001 1 001',
                'opd_pemohon' => 'Dinas Komunikasi dan Informatika',
                'no_hp_pemohon' => '08129876543',
                'kategori_aset' => 'Aset TI',
                'id_aset' => rand(1, 10),
                'aset_terdampak' => json_encode($impacted),
                'deskripsi_aset' => 'Sistem produksi utama',
                'alasan_perubahan' => 'Optimalisasi sistem produksi',
                'dampak_perubahan' => 'Peningkatan performa dan stabilitas',
                'dampak_jika_tidak' => 'Degradasi performa sistem',
                'biaya_estimasi' => 75000000.0,
                'risk_score_aset' => $risk_score,
                'exposure' => $exposure,
                'skor_risiko_change' => $skor_risiko_change,
                'level_dampak' => $level_dampak,
                'jenis_perubahan' => $jenis,
                'rencana_implementasi' => 'Implementasi dengan maintenance window',
                'rencana_rollback' => 'Rollback menggunakan snapshot VM',
                'mitigasi_id' => $mitigation->id,
                'lampiran' => null,
                'jadwal_mulai' => Carbon::now()->addDays(3),
                'jadwal_selesai' => Carbon::now()->addDays(7),
                'waktu_diajukan' => Carbon::now()->subDays(15),
                'dibuat_oleh' => 1,
            ]);

            // Create Rollback Plan
            RollbackPlan::create([
                'change_management_id' => $rfc->id,
                'deskripsi' => "Rencana rollback untuk {$nomor} - Restore snapshot VM",
                'titik_pemulihan' => 'Snapshot VM sebelum perubahan',
                'durasi_estimasi' => 45, // minutes
                'pic_pelaksana_name' => 'Tim Virtualization',
                'jadwal_rollback' => Carbon::now()->addDays(8),
            ]);
            $rollbackCreated++;

            $created++;
            $counter++;
        }

        // 3) Create 5 RFCs with status 'post_implementation_review'
        for ($i = 1; $i <= 5; $i++) {
            $seq = str_pad($counter, 3, '0', STR_PAD_LEFT);
            $nomor = 'RFC-' . $today . '-' . $seq;

            // Alternate between major and emergency
            $jenis = ($i % 2 === 1) ? 'major' : 'emergency';

            // Alternate implementation status
            $statusImplementasi = ($i % 2 === 1) ? 'berhasil' : 'gagal';

            // Risk calculation
            if ($jenis === 'major') {
                $risk_score = 16 + ($i * 2); // 18,20,22,24,26 -> cap at 25
                if ($risk_score > 25) $risk_score = 25;
                $level_dampak = "Medium";
                $exposure = 3;
            } else { // emergency
                $risk_score = 21 + $i; // 22,23,24,25,26 -> cap at 25
                if ($risk_score > 25) $risk_score = 25;
                $level_dampak = "High";
                $exposure = 4;
            }

            $skor_risiko_change = $risk_score * $exposure;
            if ($skor_risiko_change > 100) $skor_risiko_change = 100;

            $sampleAssets = ['CI-App-01', 'CI-API-01', 'CI-Queue-01', 'CI-Redis-01', 'CI-Nginx-01'];
            $assetCount = ($exposure === 3) ? 3 : 5;
            $impacted = array_slice($sampleAssets, 0, $assetCount);

            // Create Mitigation first
            $mitigation = Mitigation::create([
                'deskripsi' => "Mitigasi untuk RFC {$jenis} #{$i} - Review dan evaluasi pasca implementasi",
                'penanggung_jawab' => 'Tim Quality Assurance',
                'durasi_estimasi' => 240, // minutes
                'lampiran' => null,
            ]);
            $mitigationCreated++;

            $rfc = ChangeManagement::create([
                'nomor_rfc' => $nomor,
                'judul_perubahan' => "RFC Post Review ({$jenis}) #{$i}",
                'status' => 'post_implementation_review',
                'status_implementasi' => $statusImplementasi,
                'is_closed' => ($statusImplementasi === 'berhasil') ? 'Y' : 'N',
                'nama_pemohon' => 'Post Review Manager',
                'nip_pemohon' => '19650101 198501 1 001',
                'opd_pemohon' => 'Dinas Komunikasi dan Informatika',
                'no_hp_pemohon' => '08135678901',
                'kategori_aset' => 'Aset TI',
                'id_aset' => rand(1, 10),
                'aset_terdampak' => json_encode($impacted),
                'deskripsi_aset' => 'Aplikasi dan layanan utama',
                'alasan_perubahan' => 'Evaluasi hasil implementasi',
                'dampak_perubahan' => ($statusImplementasi === 'berhasil') ? 'Implementasi berhasil sesuai target' : 'Implementasi mengalami kendala',
                'dampak_jika_tidak' => 'Evaluasi tidak lengkap',
                'biaya_estimasi' => 100000000.0,
                'risk_score_aset' => $risk_score,
                'exposure' => $exposure,
                'skor_risiko_change' => $skor_risiko_change,
                'level_dampak' => $level_dampak,
                'jenis_perubahan' => $jenis,
                'rencana_implementasi' => 'Implementasi telah selesai dilakukan',
                'rencana_rollback' => ($statusImplementasi === 'gagal') ? 'Rollback telah dilakukan' : 'Rollback tidak diperlukan',
                'mitigasi_id' => $mitigation->id,
                'lampiran' => null,
                'jadwal_mulai' => Carbon::now()->subDays(10),
                'jadwal_selesai' => Carbon::now()->subDays(3),
                'waktu_diajukan' => Carbon::now()->subDays(20),
                'dibuat_oleh' => 1,
            ]);

            // Create Rollback Plan
            RollbackPlan::create([
                'change_management_id' => $rfc->id,
                'deskripsi' => "Rencana rollback untuk {$nomor} - " . (($statusImplementasi === 'gagal') ? 'Rollback telah dilakukan' : 'Rollback standby'),
                'titik_pemulihan' => 'Backup sebelum implementasi',
                'durasi_estimasi' => 90, // minutes
                'pic_pelaksana_name' => 'Tim Recovery & Rollback',
                'jadwal_rollback' => ($statusImplementasi === 'gagal') ? Carbon::now()->subDays(5) : Carbon::now()->addDays(30),
            ]);
            $rollbackCreated++;

            $created++;
            $counter++;
        }

        // Summary output
        $this->command->info("✅ RfcAdvancedStatusSeeder selesai. Total record dibuat:");
        $this->command->info("- RFC total: {$created}");
        $this->command->info("  * approved_internal: 5 (major & emergency)");
        $this->command->info("  * approved_final: 5 (major & emergency)");
        $this->command->info("  * post_implementation_review: 5 (major & emergency)");
        $this->command->info("- Rollback Plans: {$rollbackCreated}");
        $this->command->info("- Mitigations: {$mitigationCreated}");
        $this->command->info("- Status implementasi: berhasil (3), gagal (2)");
    }
}
