<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Asset;
use App\Models\User;
use App\Models\RollbackPlan;
use App\Models\PostImplementationReview;

class ChangeManagement extends Model
{
    use HasFactory;

    protected $appends = ['asset_detail'];

    protected $table = 'change_managements';

    /**
     * Kolom yang boleh diisi (mass assignable).
     */
    protected $fillable = [
        'nomor_rfc',
        'judul_perubahan',
        'status',
        'status_implementasi',
        'is_closed',

        // Data pemohon
        'nama_pemohon',
        'nip_pemohon',
        'opd_pemohon',
        'no_hp_pemohon',

        // Aset & CMDB
        'kategori_aset',
        'id_aset',
        'aset_terdampak',

        // Detail perubahan
        'deskripsi_aset',
        'alasan_perubahan',
        'alasan_penolakan',
        'dampak_perubahan',
        'dampak_jika_tidak',
        'biaya_estimasi',

        // Risiko otomatis dari ARISE
        'risk_score_aset',
        'exposure',
        'skor_risiko_change',
        'level_dampak',
        'jenis_perubahan',

        // Implementasi & rollback
        'rencana_implementasi',
        'rencana_rollback',
        'mitigasi_id',
        'lampiran',
        'post_implementation_review_id',

        // Approval berjenjang
        'approved_by_opd',        // baru
        'approved_by_diskominfo', // baru

        // Jadwal & pelaksanaan
        'jadwal_mulai',
        'jadwal_selesai',
        'waktu_mulai_pelaksanaan',
        'waktu_selesai_pelaksanaan',

        // Log waktu proses
        'waktu_diajukan',
        'waktu_disetujui',
        'waktu_selesai',

        // Relasi user
        'dibuat_oleh',
        'disetujui_oleh',
        'dijadwalkan_oleh',
        'diimplementasi_oleh',
    ];

    /**
     * Kolom tanggal otomatis jadi instance Carbon.
     */
    protected $dates = [
        'jadwal_mulai',
        'jadwal_selesai',
        'waktu_diajukan',
        'waktu_disetujui',
        'waktu_selesai',
        'waktu_mulai_pelaksanaan',
        'waktu_selesai_pelaksanaan',
        'created_at',
        'updated_at',
    ];

    /**
     * Konversi otomatis JSON dan ENUM.
     */
    protected $casts = [
        'aset_terdampak' => 'array',
        'biaya_estimasi' => 'decimal:2',
        // 'approved_by_opd' => 'boolean',
        // 'approved_by_diskominfo' => 'boolean',
    ];

    /**
     * Relasi ke user pembuat (opsional, jika tabel users ada).
     */
    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function penyetuju()
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function penjadwal()
    {
        return $this->belongsTo(User::class, 'dijadwalkan_oleh');
    }

    public function pelaksana()
    {
        return $this->belongsTo(User::class, 'diimplementasi_oleh');
    }

    /**
     * Relasi ke rollback plan (opsional, one-to-one)
     */
    public function rollbackPlan()
    {
        return $this->hasOne(RollbackPlan::class, 'change_management_id');
    }

    /**
     * Relasi ke mitigasi tambahan (nullable).
     */
    public function mitigasi()
    {
        return $this->belongsTo(Mitigation::class, 'mitigasi_id');
    }

    /**
     * Relasi ke post implementation review (nullable).
     */
    public function postImplementationReview()
    {
        return $this->belongsTo(PostImplementationReview::class, 'post_implementation_review_id');
    }

    /**
     * Relasi ke aset di CMDB Arise.
     */
    public function asset()
    {
        return $this->belongsTo(Asset::class, 'id_aset', 'id');
    }

    /**
     * Accessor detail aset ringan (summary dari CMDB Arise).
     */
    public function getAssetDetailAttribute()
    {
        try {
            $asset = $this->asset()->first();
            if (!$asset) return null;

            return [
                'id' => $asset->getKey(),
                'nama' => $asset->nama_asset ?? $asset->nama ?? ($asset->name ?? null),
                'kode_bmd' => $asset->kode_bmd ?? $asset->kode ?? null,
                'nomor_seri' => $asset->nomor_seri ?? null,
                'kategori' => $asset->kategori ?? null,
                'jenis_asset' => $asset->jenis_asset ?? null,
                'status' => $asset->status ?? null,
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** 🔹 Scopes */
    public function scopeAktif($query)
    {
        return $query->where('is_closed', 'N');
    }

    public function scopeClosed($query)
    {
        return $query->where('is_closed', 'Y');
    }

    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Label status RFC.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft (Belum Diajukan)',
            'submitted' => 'Diajukan Service Desk',
            'in_review' => 'Dalam Proses Review',
            'verified' => 'Terverifikasi',
            'approved_internal' => 'Disetujui (Internal)',
            'approved_final' => 'Disetujui (Final)',
            'approved_emergency' => 'Disetujui (Emergency)',
            'scheduled' => 'Terjadwal',
            'post_implementation_review' => 'Post-Implementation Review',
            'implemented' => 'Telah Diimplementasikan',
            'completed' => 'Selesai',
            'rejected' => 'Ditolak',
            default => 'Tidak Diketahui',
        };
    }
}
