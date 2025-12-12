<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InventarisasiAsetResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        $unit = $this->unitKerja ?? null;
        $dinasName = $unit && isset($unit->dinas) ? ($unit->dinas->nama ?? null) : ($unit->nama ?? null);

        // status label and color mapping
        $statusLabelMap = [
            'aktif' => 'Aktif',
            'pemeliharaan' => 'Pemeliharaan',
            'non_aktif' => 'Non Aktif',
            'dihapus' => 'Dihapus'
        ];
        $colorMap = [
            'aktif' => 'green',
            'pemeliharaan' => 'orange',
            'non_aktif' => 'gray',
            'dihapus' => 'red'
        ];

        $status = $this->status ?? 'aktif';

        $assetBarang = $this->assetBarang ?? null;

        $assetBarangData = null;
        if ($assetBarang) {
            $assetBarangData = [
                'id' => $assetBarang->id,
                'sub_kategori' => $assetBarang->subKategori ? $assetBarang->subKategori->nama : null,
                'vendor' => $assetBarang->vendor ? $assetBarang->vendor->nama : null,
                'lokasi' => $assetBarang->lokasi ? $assetBarang->lokasi->nama : null,
                'nilai_perolehan' => $assetBarang->nilai_perolehan,
                'tanggal_perolehan' => $assetBarang->tanggal_perolehan ? $assetBarang->tanggal_perolehan : null,
                'kondisi' => $assetBarang->kondisi,
                'keterangan' => $assetBarang->keterangan,
                'lampiran_file' => $assetBarang->lampiran_file ?? null,
                'lampiran_link' => $assetBarang->lampiran_link ?? null,
                'parent' => $assetBarang->parent ? ['id' => $assetBarang->parent->id, 'name' => $assetBarang->parent->nama_asset ?? $assetBarang->parent->nama ?? null] : null,
                'children' => $assetBarang->children ? $assetBarang->children->map(function ($c) {
                    return ['id' => $c->id, 'name' => $c->nama_asset ?? $c->nama ?? null];
                })->all() : [],
            ];
        }

        $assetSdm = $this->assetSdm ?? null;
        $assetSdmData = null;
        if ($assetSdm) {
            $assetSdmData = [
                'id' => $assetSdm->id,
                'nama_lengkap' => $assetSdm->nama_lengkap,
                'nip' => $assetSdm->nip,
                'jabatan' => $assetSdm->jabatan,
                'bidang_keahlian' => $assetSdm->bidang_keahlian,
                'level_keahlian' => $assetSdm->level_keahlian,
                'sertifikasi' => $assetSdm->sertifikasi,
            ];
        }

        // derive periode pemeliharaan from assetBarang or asset
        $periodePemeliharaan = null;
        if ($assetBarang && isset($assetBarang->waktu_pemeliharaan)) {
            $periodePemeliharaan = $assetBarang->waktu_pemeliharaan;
        } elseif (isset($this->waktu_pemeliharaan)) {
            $periodePemeliharaan = $this->waktu_pemeliharaan;
        }

        $informasiDasar = [
            'id' => $this->id,
            'kode_bmd' => $this->kode_bmd,
            'name' => $this->nama_asset ?? $this->name ?? null,
            'nomor_seri' => $this->nomor_seri,
            'kategori' => $this->kategori,
            'kategori_label' => $this->kategori ? strtoupper($this->kategori) : null,
            'jenis' => $this->jenis,
            'status' => $status,
            'status_label' => $statusLabelMap[$status] ?? ucfirst($status),
            'status_badge_color' => $colorMap[$status] ?? 'gray',
            'sub_kategori' => $assetBarang && $assetBarang->subKategori ? $assetBarang->subKategori->nama : null,
        ];

        $informasiOrganisasi = [
            'unit_kerja_id' => $this->unit_kerja_id ?? null,
            'unit_kerja' => $dinasName,
            'penanggung_jawab' => $this->penanggung_jawab ?? null,
            'created_at' => $this->created_at ? $this->created_at->toIso8601String() : null,
            'updated_at' => $this->updated_at ? $this->updated_at->format('d M Y H:i') : null,
            'periode_pemeliharaan' => $periodePemeliharaan,
        ];

        $spesifikasiBarang = [
            'vendor' => $this->assetBarang && $this->assetBarang->vendor ? $this->assetBarang->vendor->nama : null,
            'lokasi' => $this->assetBarang && $this->assetBarang->lokasi ? $this->assetBarang->lokasi->nama : null,
            'kondisi' => $this->assetBarang->kondisi ?? null,
            'nomor_seri' => $this->nomor_seri,
            'parent' => $assetBarang && $assetBarang->parent ? ['id' => $assetBarang->parent->id, 'name' => $assetBarang->parent->nama_asset ?? $assetBarang->parent->nama ?? null] : null,
            'children' => $assetBarang && $assetBarang->children ? $assetBarang->children->map(function ($c) {
                return ['id' => $c->id, 'name' => $c->nama_asset ?? $c->nama ?? null];
            })->all() : [],
        ];

        $informasiFinansial = [
            'nilai_perolehan' => $assetBarang->nilai_perolehan ?? null,
            'tanggal_perolehan' => $assetBarang->tanggal_perolehan ? $assetBarang->tanggal_perolehan : null,
            'keterangan' => $assetBarang->keterangan ?? null,
        ];

        return [
            // keep existing flat keys for backward compatibility
            'id' => $this->id,


            // grouped sections for mobile UI
            'informasi_dasar' => $informasiDasar,
            'informasi_organisasi' => $informasiOrganisasi,
            'spesifikasi_barang' => $spesifikasiBarang,
            'informasi_finansial' => $informasiFinansial,
        ];
    }
}
