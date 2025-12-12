<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ChangeManagement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class RfcManagementSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Clear table safely (truncate)
        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            if (Schema::hasTable('change_managements')) {
                DB::table('change_managements')->truncate();
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        $today = Carbon::now()->format('Ymd');
        $created = 0;

        // 1) Create 10 RFCs with status 'submitted'
        for ($i = 1; $i <= 10; $i++) {
            $seq = str_pad($i, 3, '0', STR_PAD_LEFT);
            $nomor = 'RFC-' . $today . '-' . $seq;

            ChangeManagement::create([
                'nomor_rfc' => $nomor,
                'judul_perubahan' => "RFC Submitted #{$i}",
                'status' => 'submitted',
                'is_closed' => 'N',
                'nama_pemohon' => 'Service Desk',
                'nip_pemohon' => '19800101 200001 1 001',
                'opd_pemohon' => 'Dinas Contoh',
                'no_hp_pemohon' => '08110000000',
                'kategori_aset' => 'Aset TI',
                'id_aset' => rand(1, 10),
                'aset_terdampak' => json_encode([]),
                'deskripsi_aset' => 'Deskripsi singkat',
                'alasan_perubahan' => 'Alasan perubahan',
                'dampak_perubahan' => 'Dampak sedang',
                'dampak_jika_tidak' => 'Risiko berlanjut',
                'biaya_estimasi' => 0.0,
                'risk_score_aset' => null,
                'exposure' => null,
                'skor_risiko_change' => null,
                'level_dampak' => null,
                'jenis_perubahan' => null,
                'rencana_implementasi' => null,
                'rencana_rollback' => null,
                'lampiran' => null,
                'jadwal_mulai' => null,
                'jadwal_selesai' => null,
                'waktu_diajukan' => now(),
                'dibuat_oleh' => 1,
            ]);

            $created++;
        }

        // 2) Create in_review RFCs: 5 x minor, 5 x major, 5 x emergency
        $types = ['minor', 'major', 'emergency'];
        $counter = 11; // continue numbering

        foreach ($types as $type) {
            for ($j = 1; $j <= 5; $j++) {
                $seq = str_pad($counter, 3, '0', STR_PAD_LEFT);
                $nomor = 'RFC-' . $today . '-' . $seq;

                // assign risk numbers according to type
                // We will use exposure scale 1..4 and populate aset_terdampak accordingly:
                // exposure=1 -> 0 assets, exposure=2 -> 1 asset,
                // exposure=3 -> 2-3 assets, exposure=4 -> >3 assets
                $sampleAssets = ['CI-Backup-01', 'CI-Storage-01', 'CI-NAS-01', 'CI-VM-01', 'CI-SAN-01'];

                // pick exposure pattern per item to demonstrate all cases
                $exposurePattern = [1, 2, 3, 4, 4];
                $exposure = $exposurePattern[($j - 1) % count($exposurePattern)];

                // Assign risk_score but cap to maximum 25 so skor_risiko_change max is 100
                if ($type === 'minor') {
                    // minor: lower scores
                    $risk_score = 5 + $j; // 6..10
                    $level_dampak = "Low"; // rendah
                } elseif ($type === 'major') {
                    // major: medium scores up to 25
                    $risk_score = 15 + ($j * 2); // 17,19,21,23,25
                    if ($risk_score > 25) $risk_score = 25;
                    $level_dampak = "Medium"; // sedang/tinggi
                } else { // emergency
                    // emergency: higher but capped at 25
                    $risk_score = 20 + $j; // 21..25
                    if ($risk_score > 25) $risk_score = 25;
                    $level_dampak = "High"; // sangat tinggi
                }

                // build aset_terdampak based on exposure scale
                if ($exposure === 1) {
                    $impacted = [];
                } elseif ($exposure === 2) {
                    $impacted = array_slice($sampleAssets, 0, 1);
                } elseif ($exposure === 3) {
                    $count = 2 + ($j % 2); // 2 or 3
                    $impacted = array_slice($sampleAssets, 0, $count);
                } else { // 4
                    $count = 4 + ($j % 2); // 4 or 5
                    $impacted = array_slice($sampleAssets, 0, $count);
                }

                // compute skor_risiko_change and cap at 100
                $skor_risiko_change = $risk_score * $exposure;
                if ($skor_risiko_change > 100) $skor_risiko_change = 100;

                ChangeManagement::create([
                    'nomor_rfc' => $nomor,
                    'judul_perubahan' => "RFC In Review ({$type}) #{$j}",
                    'status' => 'in_review',
                    'is_closed' => 'N',
                    'nama_pemohon' => 'Reviewer',
                    'nip_pemohon' => '19700101 199001 1 001',
                    'opd_pemohon' => 'Dinas Contoh',
                    'no_hp_pemohon' => '08119999999',
                    'kategori_aset' => 'Aset TI',
                    'id_aset' => rand(1, 10),
                    'aset_terdampak' => json_encode($impacted),
                    'deskripsi_aset' => 'Deskripsi untuk review',
                    'alasan_perubahan' => 'Evaluasi risiko',
                    'dampak_perubahan' => 'Dampak signifikan',
                    'dampak_jika_tidak' => 'Gangguan layanan',
                    'biaya_estimasi' => 0.0,
                    'risk_score_aset' => $risk_score,
                    'exposure' => $exposure,
                    'skor_risiko_change' => $skor_risiko_change,
                    'level_dampak' => $level_dampak,
                    'jenis_perubahan' => $type,
                    'rencana_implementasi' => null,
                    'rencana_rollback' => null,
                    'lampiran' => null,
                    'jadwal_mulai' => null,
                    'jadwal_selesai' => null,
                    'waktu_diajukan' => now(),
                    'dibuat_oleh' => 1,
                ]);

                $created++;
                $counter++;
            }
        }

        // Summary output
        $this->command->info("✅ Seeder selesai. Total record dibuat: {$created}.");
        $this->command->info("- status 'submitted': 10");
        $this->command->info("- status 'in_review': 15 (minor:5, major:5, emergency:5)");
    }
}
