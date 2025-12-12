<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ChangeManagement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class ChangeManagementSeeder extends Seeder
{
    /**
     * Jalankan seeder.
     */
    public function run(): void
    {
        // Bersihkan tabel (opsional)
        // Jika ada tabel child dengan foreign key ke change_managements (mis. change_calendar_events)
        // truncate parent langsung akan gagal. Nonaktifkan cek FK sementara atau kosongkan table child dulu.
        try {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            // Kosongkan tabel dependent terlebih dahulu (aman jika tabel ada)
            if (Schema::hasTable('change_calendar_events')) {
                DB::table('change_calendar_events')->truncate();
            }
            DB::table('change_managements')->truncate();
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        $tanggalHariIni = Carbon::now()->format('Ymd');

        // Sample dataset for 5 RFC entries with varying jumlah aset_terdampak: 0,1,2,3,>4
        $samples = [
            [
                'judul' => 'RFC Tanpa Aset Terdampak (0)',
                'id_aset' => 1,
                'aset_terdampak' => [], // 0 assets
            ],
            [
                'judul' => 'Perubahan Minor pada Aplikasi (1)',
                'id_aset' => 2,
                'aset_terdampak' => ['CI-App-01'], // 1 asset
            ],
            [
                'judul' => 'Perubahan Jaringan (2)',
                'id_aset' => 3,
                'aset_terdampak' => ['CI-Switch-02', 'CI-Router-01'], // 2 assets
            ],
            [
                'judul' => 'Upgrade Database Cluster (3)',
                'id_aset' => 4,
                'aset_terdampak' => ['CI-DB-02', 'CI-DB-03', 'CI-DB-04'], // 3 assets
            ],
            [
                'judul' => 'Pemeliharaan Besar (lebih dari 4)',
                'id_aset' => 5,
                'aset_terdampak' => ['CI-Backup-01', 'CI-Storage-01', 'CI-NAS-01', 'CI-VM-01', 'CI-SAN-01'], // 5 assets
            ],
        ];

        foreach ($samples as $index => $s) {
            $urutan = str_pad($index + 1, 3, '0', STR_PAD_LEFT);
            $nomorRfc = 'RFC-' . $tanggalHariIni . '-' . $urutan;

            // Build aset_terdampak dynamically from ci_relation (Arise DB) for the given id_aset.
            // We consider relations where this asset is the SOURCE (i.e., it contains/relates to targets)
            $impacted = [];
            try {
                $rels = DB::connection('arise')->table('ci_relation')
                    ->where('source_ci_type', 'asset_barang')
                    ->where('source_ci_id', $s['id_aset'])
                    ->get();

                foreach ($rels as $r) {
                    // If the related CI is an asset_barang, try to fetch its human-friendly name
                    if ($r->target_ci_type === 'asset_barang') {
                        $pb = DB::connection('arise')->table('asset_barangs')->where('id', $r->target_ci_id)->first();
                        if ($pb) {
                            $assetName = null;
                            if (!empty($pb->asset_id)) {
                                $a = DB::connection('arise')->table('assets')->where('id', $pb->asset_id)->first();
                                if ($a && !empty($a->nama_asset)) $assetName = $a->nama_asset;
                            }
                            // fallback to asset_barangs.nama_asset or a generic label
                            if (!$assetName) $assetName = $pb->nama_asset ?? ('Aset #' . $pb->id);
                            $impacted[] = $assetName;
                            continue;
                        }
                    }
                    // Generic fallback label for non-asset_barang targets
                    $impacted[] = strtoupper($r->target_ci_type) . '-' . $r->target_ci_id;
                }
            } catch (\Exception $e) {
                // if Arise connection isn't available in seeder environment, leave impacted empty
                // so that aset_terdampak will be stored as an empty array ("[]").
                $impacted = [];
            }

            ChangeManagement::create([
                'nomor_rfc' => $nomorRfc,
                'judul_perubahan' => $s['judul'],
                'status' => 'submitted',
                'is_closed' => 'N',

                'nama_pemohon' => 'Admin Service Desk',
                'nip_pemohon' => '19851212 202001 1 001',
                'opd_pemohon' => 'Dinas Komunikasi dan Informatika',
                'no_hp_pemohon' => '081234567890',

                'kategori_aset' => 'Aset TI',
                'id_aset' => $s['id_aset'],
                'aset_terdampak' => json_encode(array_values(array_unique($impacted))),

                'deskripsi_aset' => 'Deskripsi untuk: ' . $s['judul'],
                'alasan_perubahan' => 'Meningkatkan stabilitas dan keamanan layanan.',
                'dampak_perubahan' => 'Sementara downtime singkat mungkin terjadi.',
                'dampak_jika_tidak' => 'Risiko pelayanan terganggu.',
                'biaya_estimasi' => 0.00,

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
        }

        $this->command->info('✅ 5 Data RFC (status submitted dari Service Desk) berhasil dimasukkan.');
    }
}
