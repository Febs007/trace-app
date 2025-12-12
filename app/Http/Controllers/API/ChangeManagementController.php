<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\ChangeManagement;
use App\Models\ChangeCalendarEvent;
use App\Models\RollbackPlan;
use App\Models\Mitigation;
use App\Models\PostImplementationReview;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(name="ChangeManagements", description="Operations about RFC (Change Management)")
 */
class ChangeManagementController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:api']);
        // restrict write actions to diskominfo where appropriate via middleware on routes if needed
    }

    /**
     * @OA\Post(
     *     path="/api/change-managements",
     *     operationId="createChangeManagement",
     *     tags={"ChangeManagements"},
     *     summary="Ajukan RFC baru dari Service Desk",
     *     description="Endpoint untuk membuat RFC baru dengan status submitted. Data akan divalidasi dan nomor RFC akan di-generate otomatis dengan format RFC-YYYYMMDD-NNN.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         description="Data RFC yang diajukan oleh Service Desk",
     *         @OA\JsonContent(
     *             type="object",
     *             required={"judul_perubahan", "kategori_aset", "id_aset", "deskripsi_aset", "alasan_perubahan", "dampak_perubahan", "dampak_jika_tidak", "biaya_estimasi"},
     *             @OA\Property(property="judul_perubahan", type="string", example="Update Database Server ke PostgreSQL 15", description="Judul/nama RFC"),
     *             @OA\Property(property="kategori_aset", type="string", example="Server", description="Kategori aset yang terdampak"),
     *             @OA\Property(property="id_aset", type="integer", example=101, description="ID aset dari database Arise"),
     *             @OA\Property(property="deskripsi_aset", type="string", example="Database server utama untuk aplikasi SIMPEG yang saat ini menggunakan MySQL 5.7", description="Deskripsi detail aset (minimum 15 karakter)"),
     *             @OA\Property(property="alasan_perubahan", type="string", example="Meningkatkan performa query dan mengurangi overhead memory", description="Alasan mengapa perubahan diperlukan"),
     *             @OA\Property(property="dampak_perubahan", type="string", example="Aplikasi akan lebih responsif, query execution time berkurang 40%", description="Dampak positif dari perubahan"),
     *             @OA\Property(property="dampak_jika_tidak", type="string", example="Aplikasi akan terus mengalami bottleneck, security vulnerability dari MySQL 5.7 yang sudah EOL", description="Dampak negatif jika tidak melakukan perubahan"),
     *             @OA\Property(property="biaya_estimasi", type="number", example=15000000, description="Estimasi biaya dalam Rupiah"),
     *             @OA\Property(property="nama_pemohon", type="string", description="Nama pemohon (opsional)"),
     *             @OA\Property(property="nip_pemohon", type="string", description="NIP pemohon (opsional)"),
     *             @OA\Property(property="opd_pemohon", type="string", description="OPD/unit pemohon (opsional)"),
     *             @OA\Property(property="no_hp_pemohon", type="string", description="Nomor HP pemohon (opsional)"),
     *             @OA\Property(property="risk_score_aset", type="number", description="Skor risiko aset yang terdampak (optional)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="RFC berhasil dibuat dengan status submitted",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="RFC berhasil diajukan dari Service Desk"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=15),
     *                 @OA\Property(property="nomor_rfc", type="string", example="RFC-20251209-001"),
     *                 @OA\Property(property="judul_perubahan", type="string"),
     *                 @OA\Property(property="kategori_aset", type="string"),
     *                 @OA\Property(property="id_aset", type="integer"),
     *                 @OA\Property(property="deskripsi_aset", type="string"),
     *                 @OA\Property(property="alasan_perubahan", type="string"),
     *                 @OA\Property(property="dampak_perubahan", type="string"),
     *                 @OA\Property(property="dampak_jika_tidak", type="string"),
     *                 @OA\Property(property="biaya_estimasi", type="number"),
     *                 @OA\Property(property="nama_pemohon", type="string"),
     *                 @OA\Property(property="nip_pemohon", type="string"),
     *                 @OA\Property(property="opd_pemohon", type="string"),
     *                 @OA\Property(property="no_hp_pemohon", type="string"),
     *                 @OA\Property(property="aset_terdampak", type="string", example="['CI-Backup-01','CI-Storage-01']", description="JSON array nama CI yang terdampak dari relasi CI, detected otomatis dari CI relations"),
     *                 @OA\Property(property="risk_score_aset", type="number"),
     *                 @OA\Property(property="status", type="string", example="submitted"),
     *                 @OA\Property(property="dibuat_oleh", type="integer"),
     *                 @OA\Property(property="waktu_diajukan", type="string", format="date-time"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validasi gagal",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Validasi gagal"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="object",
     *                 @OA\Property(property="judul_perubahan", type="array", @OA\Items(type="string")),
     *                 @OA\Property(property="deskripsi_aset", type="array", @OA\Items(type="string"))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'judul_perubahan' => 'required|string',
                'kategori_aset' => 'required|string',
                'id_aset' => 'required|integer|exists:arise.assets,id',
                'deskripsi_aset' => 'required|string|min:15',
                'alasan_perubahan' => 'required|string',
                'dampak_perubahan' => 'required|string',
                'dampak_jika_tidak' => 'required|string',
                'biaya_estimasi' => 'required|numeric',
                'nama_pemohon' => 'nullable|string',
                'nip_pemohon' => 'nullable|string',
                'opd_pemohon' => 'nullable|string',
                'no_hp_pemohon' => 'nullable|string',
                'risk_score_aset' => 'nullable|numeric',
            ]);

            // Validasi dan deteksi aset terdampak dari CI relations
            $configItem = \App\Models\ConfigurationItem::where('asset_id', $validated['id_aset'])->first();
            if (!$configItem) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aset dengan ID ' . $validated['id_aset'] . ' belum terdaftar sebagai Configuration Item di aplikasi Trace',
                    'errors' => ['id_aset' => ['Aset belum terdaftar sebagai CI']]
                ], 422);
            }

            // Cari relasi CI dari source_ci_id
            $sourceCiId = $configItem->id;
            $targetCis = \App\Models\CiRelation::where('source_ci_id', $sourceCiId)
                ->pluck('target_ci_id')
                ->toArray();

            // Extract nama aset terdampak dari target CI
            $asetTerdampakNames = [];
            if (!empty($targetCis)) {
                $asetTerdampakNames = \App\Models\ConfigurationItem::whereIn('id', $targetCis)
                    ->pluck('name')
                    ->toArray();
            }

            // Generate nomor RFC dengan format RFC-YYYYMMDD-NNN
            $tanggalHariIni = Carbon::now()->format('Ymd');
            $urutan = ChangeManagement::whereDate('created_at', Carbon::today())->count() + 1;
            $nomorRfc = 'RFC-' . $tanggalHariIni . '-' . str_pad($urutan, 3, '0', STR_PAD_LEFT);

            // Create RFC dengan status submitted
            $rfc = ChangeManagement::create([
                'nomor_rfc' => $nomorRfc,
                'judul_perubahan' => $validated['judul_perubahan'],
                'kategori_aset' => $validated['kategori_aset'],
                'id_aset' => $validated['id_aset'],
                'deskripsi_aset' => $validated['deskripsi_aset'],
                'alasan_perubahan' => $validated['alasan_perubahan'],
                'dampak_perubahan' => $validated['dampak_perubahan'],
                'dampak_jika_tidak' => $validated['dampak_jika_tidak'],
                'biaya_estimasi' => $validated['biaya_estimasi'],
                'nama_pemohon' => $validated['nama_pemohon'] ?? null,
                'nip_pemohon' => $validated['nip_pemohon'] ?? null,
                'opd_pemohon' => $validated['opd_pemohon'] ?? null,
                'no_hp_pemohon' => $validated['no_hp_pemohon'] ?? null,
                'aset_terdampak' => json_encode($asetTerdampakNames),
                'risk_score_aset' => $validated['risk_score_aset'],
                'status' => 'submitted',
                'dibuat_oleh' => Auth::id(),
                'waktu_diajukan' => now(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'RFC berhasil diajukan dari Service Desk',
                'data' => $rfc
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error creating RFC (API): ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat membuat RFC',
                'error' => config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan'
            ], 500);
        }
    }

    /**
     * List RFCs with optional search and status filter
     *
     * @OA\Get(
     *     path="/api/change-managements",
     *     tags={"ChangeManagements"},
     *     summary="Get list of RFCs",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="search", in="query", @OA\Schema(type="string")),
     *     @OA\Parameter(name="status", in="query", @OA\Schema(type="string")),
     *     @OA\Parameter(name="id_aset", in="query", description="Filter berdasarkan ID aset (id_aset)", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer", minimum=1, maximum=100, default=15)),
     *     @OA\Response(response=200, description="Berhasil mengambil daftar RFC",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     )
     * )
     */
    public function index(Request $request)
    {
        $search = $request->query('search');
        $status = $request->query('status');
        $id_aset = $request->query('id_aset');

        // per_page handling
        $perPage = (int) $request->query('per_page', 15);
        if ($perPage <= 0) $perPage = 15;
        if ($perPage > 100) $perPage = 100;

        $query = ChangeManagement::query()->orderBy('id', 'desc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_rfc', 'like', "%{$search}%")
                    ->orWhere('judul_perubahan', 'like', "%{$search}%")
                    ->orWhere('kategori_aset', 'like', "%{$search}%");
            });
        }

        if (! is_null($status) && $status !== '') {
            $query->where('status', $status);
        }

        // Filter by asset id if provided
        if (! is_null($id_aset) && $id_aset !== '') {
            $query->where('id_aset', (int) $id_aset);
        }

        $data = $query->paginate($perPage)->withQueryString();

        return response()->json(['message' => 'Berhasil mengambil daftar RFC.', 'data' => $data], 200);
    }

    /**
     * Get RFC by id
     *
     * @OA\Get(
     *     path="/api/change-managements/{id}",
     *     tags={"ChangeManagements"},
     *     summary="Get RFC by id",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Berhasil mengambil data RFC",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     ),
     *     @OA\Response(response=404, description="Tidak ditemukan",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show($id)
    {
        $rfc = ChangeManagement::with(['pembuat', 'asset', 'rollbackPlan', 'mitigasi', 'postImplementationReview'])->find($id);
        if (! $rfc) {
            return response()->json(['message' => 'RFC tidak ditemukan.'], 404);
        }
        return response()->json(['message' => 'Berhasil mengambil data RFC.', 'data' => $rfc], 200);
    }

    /**
     * Process RFC: calculate exposure/risk and move to in_review
     *
     * @OA\Post(
     *     path="/api/change-managements/{id}/proses",
     *     tags={"ChangeManagements"},
     *     summary="Proses RFC: hitung exposure, skor risiko, dan tentukan jenis perubahan",
     *     description="Endpoint ini menjalankan analisis risiko otomatis berdasarkan aset terdampak dan menentukan 'jenis_perubahan' (Standard/Minor/Major/Emergency). Untuk perubahan Standard sistem akan otomatis memverifikasi RFC dan mencoba penjadwalan otomatis. Untuk jenis lain RFC akan dipindahkan ke status 'in_review'.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Perhitungan berhasil dan status RFC diperbarui",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     ),
     *     @OA\Response(response=422, description="RFC tidak dapat diproses (mis. bukan status SUBMITTED)",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     ),
     *     @OA\Response(response=500, description="Kesalahan server")
     * )
     */
    public function prosesRfc($id)
    {
        $rfc = ChangeManagement::find($id);
        if (! $rfc) {
            return response()->json(['message' => 'RFC tidak ditemukan.'], 404);
        }
        if ($rfc->status !== 'submitted') {
            return response()->json(['message' => 'RFC hanya bisa diproses jika statusnya masih SUBMITTED.'], 422);
        }

        $riskScoreAset = $rfc->risk_score_aset ?? 0; // default 0 jika tidak disediakan
        $asetList = $rfc->aset_terdampak ?? [];
        if (is_string($asetList)) {
            $decoded = json_decode($asetList, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $asetList = $decoded;
            }
        }
        $ciRelation = is_array($asetList) ? count($asetList) : 0;
        $exposure = $this->tentukanExposure($ciRelation);
        $skorRisikoChange = $riskScoreAset * $exposure;

        if ($skorRisikoChange <= 25) $levelDampak = 'Low';
        elseif ($skorRisikoChange <= 60) $levelDampak = 'Medium';
        else $levelDampak = 'High';

        if ($levelDampak == 'Low') $jenisPerubahan = 'Standard';
        elseif ($levelDampak == 'Medium') $jenisPerubahan = 'Minor';
        elseif ($levelDampak == 'High' && $exposure <= 3) $jenisPerubahan = 'Major';
        else $jenisPerubahan = 'Emergency';

        try {
            $rfc->update([
                'risk_score_aset' => $riskScoreAset,
                'exposure' => $exposure,
                'skor_risiko_change' => $skorRisikoChange,
                'level_dampak' => $levelDampak,
                'jenis_perubahan' => $jenisPerubahan,
            ]);

            // Mirror web behaviour: Standards auto-approve and attempt autoschedule
            if ($jenisPerubahan === 'Standard') {
                DB::transaction(function () use ($rfc) {
                    $rfc->status = 'approved_final';
                    $rfc->approved_by_opd = 'Y';
                    $rfc->waktu_disetujui = now();
                    $rfc->save();

                    // attempt to auto-schedule next available day (00:00 - 23:59:59)
                    $startCandidate = Carbon::now()->startOfDay()->addDay();
                    $found = false;
                    $maxDays = 30;

                    // display name for scheduledBy
                    $authUser = Auth::user();
                    $scheduledBy = $authUser ? ($authUser->name ?? $authUser->email ?? (string)$authUser->id) : (optional($rfc->pembuat)->name ?? optional($rfc->pembuat)->email ?? ($rfc->dibuat_oleh ? (string)$rfc->dibuat_oleh : null));

                    for ($i = 0; $i < $maxDays; $i++) {
                        $day = $startCandidate->copy()->addDays($i);
                        $s = $day->format('Y-m-d') . ' 00:00:00';
                        $e = $day->format('Y-m-d') . ' 23:59:59';

                        $overlap = ChangeCalendarEvent::where('jadwal_mulai', '<', $e)
                            ->where('jadwal_selesai', '>', $s)
                            ->exists();

                        if (! $overlap) {
                            ChangeCalendarEvent::create([
                                'change_management_id' => $rfc->id,
                                'title' => $rfc->nomor_rfc . ' - ' . ($rfc->judul_perubahan ?? ''),
                                'description' => $rfc->deskripsi_aset ?? null,
                                'jadwal_mulai' => $s,
                                'jadwal_selesai' => $e,
                                'is_all_day' => true,
                                'dijadwalkan_oleh' => $scheduledBy,
                                'status' => 'scheduled',
                            ]);

                            $rfc->status = 'scheduled';
                            $rfc->jadwal_mulai = $s;
                            $rfc->jadwal_selesai = $e;
                            $rfc->dijadwalkan_oleh = Auth::id() ?? $rfc->dibuat_oleh ?? null;
                            $rfc->save();

                            $found = true;
                            break;
                        }
                    }
                });

                if ($rfc->status === 'scheduled') {
                    return response()->json(['message' => 'RFC otomatis disetujui dan dijadwalkan.', 'data' => $rfc->fresh()], 200);
                }

                return response()->json(['message' => 'RFC otomatis disetujui (Standard). Penjadwalan otomatis gagal (konflik), silakan jadwalkan manual.', 'data' => $rfc->fresh()], 200);
            }

            // Non-standard: set to in_review
            $rfc->status = 'in_review';
            $rfc->save();

            return response()->json(['message' => 'Perhitungan risiko berhasil. RFC kini berstatus IN REVIEW.', 'data' => $rfc->fresh()], 200);
        } catch (\Throwable $e) {
            Log::error('Error processing RFC (API): ' . $e->getMessage());
            return response()->json(['message' => 'Terjadi kesalahan saat memproses RFC.'], 500);
        }
    }

    /**
     * Process hierarchical approvals (API)
     *
     * @OA\Post(
     *     path="/api/change-managements/{id}/approve",
     *     tags={"ChangeManagements"},
     *     summary="Proses Approval Berjenjang (Admin OPD -> Diskominfo)",
     *     description="<p>Endpoint untuk memproses approval berjenjang (Admin OPD &rarr; Diskominfo).</p>
     *     <p>Perilaku berdasarkan <strong>jenis_perubahan</strong>:</p>
     *     <ul>
     *       <li><strong>Standard</strong>
     *         <br/>Admin OPD: sistem otomatis memverifikasi (tidak perlu input).
     *         <br/>Diskominfo: tidak diperlukan approval tambahan.
     *       </li>
     *       <li><strong>Minor</strong>
     *         <br/>Admin OPD: dapat (opsional) mengisi <code>rollback_plan</code> saat menyetujui.
     *         <br/>Diskominfo: melakukan approval final tanpa input tambahan.
     *       </li>
     *       <li><strong>Major</strong>
     *         <br/>Admin OPD: <strong>wajib</strong> mengirimkan <code>rollback_plan</code> dan <code>rencana_implementasi</code> saat menyetujui.
     *         <br/>Diskominfo: pada approval final dapat mengirimkan mitigasi jika perlu dengan fields: <code>perlu_mitigasi='Ya'</code>, <code>mitigasi_deskripsi</code>, <code>penanggung_jawab</code>, <code>mitigasi_durasi_estimasi</code>, dan optional file <code>mitigasi_lampiran</code>.
     *       </li>
     *       <li><strong>Emergency</strong>
     *         <br/>Admin OPD: <strong>wajib</strong> mengirimkan <code>rollback_plan</code> dan <code>rencana_implementasi</code>.
     *         <br/>Diskominfo: pada approval final dapat mengirimkan mitigasi (sama seperti Major).
     *       </li>
     *     </ul>
     *     <p>Catatan: field wajib dan contoh payload tersedia pada bagian <em>RequestBody</em> untuk setiap kasus.</p>",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=false, @OA\JsonContent(
     *         @OA\Property(property="rollback_plan", type="string", description="Ringkasan rencana rollback (wajib untuk Major/Emergency saat Admin OPD menyetujui)"),
     *         @OA\Property(property="rencana_implementasi", type="string", description="Rencana implementasi (wajib untuk Major/Emergency saat Admin OPD menyetujui)"),
     *         @OA\Property(property="titik_pemulihan", type="string"),
     *         @OA\Property(property="durasi_estimasi", type="string"),
     *         @OA\Property(property="pic_pelaksana", type="string", description="Nama PIC Rollback (opsional)"),
     *         @OA\Property(property="perlu_mitigasi", type="string", enum={"Ya","Tidak"}, description="Untuk Diskominfo: tandai jika perlu mitigasi tambahan"),
     *         @OA\Property(property="mitigasi_deskripsi", type="string"),
     *         @OA\Property(property="penanggung_jawab", type="string"),
     *         @OA\Property(property="mitigasi_durasi_estimasi", type="string"),
     *         @OA\Property(property="mitigasi_lampiran", type="string", format="binary", description="File lampiran (multipart/form-data saat upload melalui FE)")
     *     )),
     *     @OA\Response(response=200, description="Approval diproses, RFC diupdate",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     ),
     *     @OA\Response(response=422, description="Validasi gagal atau kondisi tidak sesuai"),
     *     @OA\Response(response=403, description="Peran tidak berwenang untuk aksi ini")
     * )
     */
    public function prosesApprovalBerjenjang(Request $request, $id)
    {
        $rfc = ChangeManagement::find($id);
        if (! $rfc) {
            return response()->json(['message' => 'RFC tidak ditemukan.'], 404);
        }

        $role = Auth::user()->role ?? 'admin dinas';

        if (! in_array($rfc->status, ['in_review', 'approved_internal'])) {
            return response()->json(['message' => 'RFC tidak dapat diproses pada status ini.'], 422);
        }

        $jenis = $rfc->jenis_perubahan;

        try {
            switch ($jenis) {
                case 'Standard':
                    $rfc->update(['status' => 'approved_final', 'approved_by_opd' => 'Y', 'waktu_disetujui' => now()]);
                    $pesan = 'RFC Standard diverifikasi otomatis.';
                    break;
                case 'Minor':
                    if ($role === 'admin dinas') {
                        // optional rollback info
                        $rollback = $request->input('rollback_plan');
                        $titikPemulihan = $request->input('titik_pemulihan');
                        $durasiEstimasi = $request->input('durasi_estimasi');
                        $pic = $request->input('pic_pelaksana');

                        if ($rollback || $titikPemulihan || $durasiEstimasi || $pic) {
                            // pic_pelaksana is posted as a display name; validate it refers to a Diskominfo user
                            $picName = $pic;
                            if (! empty($picName) && ! User::whereHas('role', function ($q) {
                                $q->where('name', 'diskominfo');
                            })->where('name', $picName)->exists()) {
                                $picName = null;
                            }

                            RollbackPlan::updateOrCreate(['change_management_id' => $rfc->id], [
                                'deskripsi' => $rollback,
                                'titik_pemulihan' => $titikPemulihan,
                                'durasi_estimasi' => $durasiEstimasi,
                                'pic_pelaksana_name' => $picName,
                            ]);
                        }

                        $rfc->update(['status' => 'approved_internal', 'approved_by_opd' => 'Y', 'updated_at' => now()]);
                        $pesan = 'RFC Minor disetujui internal oleh Admin OPD. Menunggu approval Diskominfo.';
                    } elseif ($role === 'diskominfo') {
                        $rfc->update(['status' => 'approved_final', 'approved_by_diskominfo' => 'Y', 'waktu_disetujui' => now()]);
                        $pesan = 'RFC Minor disetujui final oleh Diskominfo.';
                    } else {
                        return response()->json(['message' => 'Peran pengguna tidak dikenali.'], 422);
                    }
                    break;
                case 'Major':
                    if ($role === 'admin dinas') {
                        $request->validate(['rollback_plan' => 'required|string|min:10', 'rencana_implementasi' => 'required|string|min:10']);

                        $rollback = $request->input('rollback_plan');
                        $titikPemulihan = $request->input('titik_pemulihan');
                        $durasiEstimasi = $request->input('durasi_estimasi');
                        $pic = $request->input('pic_pelaksana');

                        $picName = $pic;
                        if (! empty($picName) && ! User::whereHas('role', function ($q) {
                            $q->where('name', 'diskominfo');
                        })->where('name', $picName)->exists()) {
                            $picName = null;
                        }

                        RollbackPlan::updateOrCreate(['change_management_id' => $rfc->id], [
                            'deskripsi' => $rollback,
                            'titik_pemulihan' => $titikPemulihan,
                            'durasi_estimasi' => $durasiEstimasi,
                            'pic_pelaksana_name' => $picName,
                        ]);

                        // Save rencana implementasi to RFC and mark as approved_internal
                        $rfc->update(['approved_by_opd' => 'Y', 'status' => 'approved_internal', 'rencana_implementasi' => $request->input('rencana_implementasi'), 'updated_at' => now()]);
                        $pesan = 'RFC Major disetujui oleh Admin OPD dan menunggu approval Diskominfo.';
                    } elseif ($role === 'diskominfo') {
                        if ($request->input('perlu_mitigasi') === 'Ya') {
                            $validated = $request->validate([
                                'mitigasi_deskripsi' => 'required|string|min:10',
                                'penanggung_jawab' => 'required|string',
                                'mitigasi_durasi_estimasi' => 'nullable|string',
                                'mitigasi_lampiran' => 'nullable|file|max:5120',
                            ]);

                            $lampiranPath = null;
                            if ($request->hasFile('mitigasi_lampiran')) {
                                try {
                                    $lampiranPath = $request->file('mitigasi_lampiran')->store('mitigations', 'public');
                                } catch (\Throwable $e) {
                                    Log::warning('Failed to store mitigation attachment (API): ' . $e->getMessage());
                                    $lampiranPath = null;
                                }
                            }

                            $mit = Mitigation::create([
                                'deskripsi' => $validated['mitigasi_deskripsi'] ?? null,
                                'penanggung_jawab' => $validated['penanggung_jawab'] ?? null,
                                'durasi_estimasi' => $validated['mitigasi_durasi_estimasi'] ?? null,
                                'lampiran' => $lampiranPath,
                            ]);

                            $rfc->update(['status' => 'approved_final', 'approved_by_diskominfo' => 'Y', 'waktu_disetujui' => now(), 'mitigasi_id' => $mit->id]);
                        } else {
                            $rfc->update(['status' => 'approved_final', 'approved_by_diskominfo' => 'Y', 'waktu_disetujui' => now()]);
                        }
                        $pesan = 'RFC Major disetujui final oleh Diskominfo.';
                    } else {
                        return response()->json(['message' => 'Peran pengguna tidak dikenali.'], 422);
                    }
                    break;
                case 'Emergency':
                    if ($role === 'admin dinas') {
                        $request->validate(['rollback_plan' => 'required|string|min:10', 'rencana_implementasi' => 'required|string|min:10']);

                        $rollback = $request->input('rollback_plan');
                        $titikPemulihan = $request->input('titik_pemulihan');
                        $durasiEstimasi = $request->input('durasi_estimasi');
                        $pic = $request->input('pic_pelaksana');

                        $picName = $pic;
                        if (! empty($picName) && ! User::whereHas('role', function ($q) {
                            $q->where('name', 'diskominfo');
                        })->where('name', $picName)->exists()) {
                            $picName = null;
                        }

                        RollbackPlan::updateOrCreate(['change_management_id' => $rfc->id], [
                            'deskripsi' => $rollback,
                            'titik_pemulihan' => $titikPemulihan,
                            'durasi_estimasi' => $durasiEstimasi,
                            'pic_pelaksana_name' => $picName,
                        ]);

                        $rfc->update(['approved_by_opd' => 'Y', 'status' => 'approved_internal', 'rencana_implementasi' => $request->input('rencana_implementasi'), 'updated_at' => now()]);
                        $pesan = 'RFC Emergency disetujui oleh Admin OPD dan menunggu approval Diskominfo.';
                    } elseif ($role === 'diskominfo') {
                        if ($request->input('perlu_mitigasi') === 'Ya') {
                            $validated = $request->validate([
                                'mitigasi_deskripsi' => 'required|string|min:10',
                                'penanggung_jawab' => 'required|string',
                                'mitigasi_durasi_estimasi' => 'nullable|string',
                                'mitigasi_lampiran' => 'nullable|file|max:5120',
                            ]);

                            $lampiranPath = null;
                            if ($request->hasFile('mitigasi_lampiran')) {
                                try {
                                    $lampiranPath = $request->file('mitigasi_lampiran')->store('mitigations', 'public');
                                } catch (\Throwable $e) {
                                    Log::warning('Failed to store mitigation attachment (API): ' . $e->getMessage());
                                    $lampiranPath = null;
                                }
                            }

                            $mit = Mitigation::create([
                                'deskripsi' => $validated['mitigasi_deskripsi'] ?? null,
                                'penanggung_jawab' => $validated['penanggung_jawab'] ?? null,
                                'durasi_estimasi' => $validated['mitigasi_durasi_estimasi'] ?? null,
                                'lampiran' => $lampiranPath,
                            ]);

                            $rfc->update(['status' => 'approved_final', 'approved_by_diskominfo' => 'Y', 'waktu_disetujui' => now(), 'mitigasi_id' => $mit->id]);
                        } else {
                            $rfc->update(['status' => 'approved_final', 'approved_by_diskominfo' => 'Y', 'waktu_disetujui' => now()]);
                        }

                        $pesan = 'RFC Emergency disetujui oleh Diskominfo. Lanjut langsung ke penjadwalan.';
                    } else {
                        return response()->json(['message' => 'Peran pengguna tidak dikenali.'], 422);
                    }
                    break;
                default:
                    return response()->json(['message' => 'Jenis perubahan tidak valid.'], 422);
            }
            return response()->json(['message' => $pesan, 'data' => $rfc->fresh()], 200);
        } catch (\Throwable $e) {
            Log::error('Error in hierarchical approval (API): ' . $e->getMessage());
            return response()->json(['message' => 'Terjadi kesalahan saat memproses approval.'], 500);
        }
    }

    /**
     * Reject RFC (API)
     *
     * @OA\Post(
     *     path="/api/change-managements/{id}/reject",
     *     tags={"ChangeManagements"},
     *     summary="Tolak RFC",
     *     description="Endpoint untuk menolak RFC. Hanya dapat dilakukan jika status RFC adalah 'submitted' atau 'in_review'. Permintaan harus menyertakan 'alasan_penolakan'.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(@OA\Property(property="alasan_penolakan", type="string", description="Alasan penolakan yang akan disimpan pada RFC"))),
     *     @OA\Response(response=200, description="RFC berhasil ditolak"),
     *     @OA\Response(response=422, description="Validasi gagal atau status tidak sesuai"),
     *     @OA\Response(response=403, description="Tidak berwenang")
     * )
     */
    public function tolak(Request $request, $id)
    {
        $rfc = ChangeManagement::find($id);
        // $role = Auth::user()->role ?? 'admin dinas';

        if (! $rfc) {
            return response()->json(['message' => 'RFC tidak ditemukan.'], 404);
        }

        if (! in_array($rfc->status, ['in_review', 'submitted', 'approved_internal'])) {
            return response()->json(['message' => 'RFC hanya bisa ditolak jika statusnya SUBMITTED atau IN REVIEW.'], 422);
        }

        $data = $request->validate(['alasan_penolakan' => 'required|string|min:5']);

        try {

            $rfc->update(['status' => 'rejected', 'alasan_penolakan' => $data['alasan_penolakan'] ?? null, 'is_closed' => 'Y', 'updated_at' => now()]);
            return response()->json(['message' => 'RFC telah ditolak.', 'data' => $rfc->fresh()], 200);
        } catch (\Throwable $e) {
            Log::error('Error rejecting RFC (API): ' . $e->getMessage());
            return response()->json(['message' => 'Terjadi kesalahan saat menolak RFC.'], 500);
        }
    }

    /**
     * Schedule RFC (API)
     *
     * @OA\Post(
     *     path="/api/change-managements/{id}/jadwalkan",
     *     tags={"ChangeManagements"},
     *     summary="Jadwalkan implementasi RFC",
     *     description="Endpoint untuk membuat jadwal implementasi RFC dan menambahkan event ke kalender. Catatan: hanya role Diskominfo yang dapat melakukan penjadwalan melalui API. Untuk RFC Emergency, server akan otomatis menjadwalkan mulai sekarang sampai akhir hari (tidak perlu mengirim tanggal). Untuk non-Emergency, kirim 'jadwal_mulai' dan 'jadwal_selesai'. API mendukung 2 format datetime: ISO 8601 (2025-12-03T15:53:34.763Z) atau format lokal (2025-12-03 15:53:34).",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=false,
     *         description="Request body diperlukan untuk non-Emergency RFC. Emergency RFC akan dijadwalkan otomatis. API secara otomatis mengkonversi format ISO 8601 ke waktu lokal.",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(
     *                 property="jadwal_mulai", 
     *                 type="string", 
     *                 format="date-time", 
     *                 description="Waktu mulai. Mendukung format ISO 8601 (2025-12-03T15:53:34.763Z) atau format lokal (2025-12-03 15:53:34). Wajib untuk non-Emergency.",
     *                 example="2025-12-03T15:53:34.763Z"
     *             ),
     *             @OA\Property(
     *                 property="jadwal_selesai", 
     *                 type="string", 
     *                 format="date-time", 
     *                 description="Waktu selesai. Mendukung format ISO 8601 (2025-12-04T15:53:34.763Z) atau format lokal (2025-12-04 15:53:34). Wajib untuk non-Emergency.",
     *                 example="2025-12-04T15:53:34.763Z"
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Jadwal berhasil disimpan dan event kalender dibuat"),
     *     @OA\Response(response=422, description="Validasi gagal atau bentrok tanggal"),
     *     @OA\Response(response=403, description="Tidak berwenang")
     * )
     */
    public function jadwalkan(Request $request, $id)
    {
        $rfc = ChangeManagement::find($id);
        if (! $rfc) {
            return response()->json(['message' => 'RFC tidak ditemukan.'], 404);
        }

        // Allowed statuses for scheduling (align with web)
        if (! in_array($rfc->status, ['verified', 'approved_final', 'approved_emergency'])) {
            return response()->json(['message' => 'RFC belum siap dijadwalkan.'], 422);
        }

        // enforce that only Diskominfo can perform scheduling (match web controller)
        $role = Auth::user()->role ?? null;
        if ($role !== 'diskominfo') {
            return response()->json(['message' => 'Hanya Diskominfo yang dapat melakukan penjadwalan.'], 403);
        }

        try {
            // Emergency: schedule immediately for today (server-side times)
            if ($rfc->jenis_perubahan === 'Emergency') {
                $start = Carbon::now()->format('Y-m-d H:i:s');
                $end = Carbon::now()->endOfDay()->format('Y-m-d H:i:s');
            } else {
                // Custom validation that supports both ISO 8601 and local format
                $data = $request->validate([
                    'jadwal_mulai' => 'required|string',
                    'jadwal_selesai' => 'required|string'
                ]);

                // Parse and convert datetime formats to local timezone
                try {
                    // Try parsing as ISO 8601 first (e.g., 2025-12-03T15:53:34.763Z)
                    $startCarbon = Carbon::parse($data['jadwal_mulai'])->setTimezone('Asia/Jakarta');
                    $endCarbon = Carbon::parse($data['jadwal_selesai'])->setTimezone('Asia/Jakarta');
                } catch (\Exception $e) {
                    // Fallback: try local format (Y-m-d H:i:s)
                    try {
                        $startCarbon = Carbon::createFromFormat('Y-m-d H:i:s', $data['jadwal_mulai'], 'Asia/Jakarta');
                        $endCarbon = Carbon::createFromFormat('Y-m-d H:i:s', $data['jadwal_selesai'], 'Asia/Jakarta');
                    } catch (\Exception $e2) {
                        return response()->json([
                            'message' => 'Format datetime tidak valid. Gunakan format ISO 8601 (2025-12-03T15:53:34.763Z) atau format lokal (2025-12-03 15:53:34).',
                            'errors' => [
                                'jadwal_mulai' => ['Format datetime tidak valid'],
                                'jadwal_selesai' => ['Format datetime tidak valid']
                            ]
                        ], 422);
                    }
                }

                // Additional validation
                if ($startCarbon->isPast()) {
                    return response()->json([
                        'message' => 'Validasi gagal',
                        'errors' => ['jadwal_mulai' => ['Jadwal mulai harus di masa depan']]
                    ], 422);
                }

                if ($endCarbon->lte($startCarbon)) {
                    return response()->json([
                        'message' => 'Validasi gagal',
                        'errors' => ['jadwal_selesai' => ['Jadwal selesai harus setelah jadwal mulai']]
                    ], 422);
                }

                // Convert to local format for database storage
                $start = $startCarbon->format('Y-m-d H:i:s');
                $end = $endCarbon->format('Y-m-d H:i:s');

                // date-level overlap check
                try {
                    $startDate = $startCarbon->format('Y-m-d');
                    $endDate = $endCarbon->format('Y-m-d');

                    $dateOverlap = ChangeCalendarEvent::whereDate('jadwal_mulai', '<=', $endDate)
                        ->whereDate('jadwal_selesai', '>=', $startDate)
                        ->exists();

                    if ($dateOverlap) {
                        return response()->json(['message' => 'Tanggal yang dipilih bertabrakan dengan kegiatan lain pada kalender. Pastikan tidak ada kegiatan lain pada tanggal yang sama.'], 422);
                    }
                } catch (\Throwable $e) {
                    Log::warning('Date overlap check failed (API): ' . $e->getMessage());
                }

                // fallback strict datetime overlap
                $overlap = ChangeCalendarEvent::where('jadwal_mulai', '<', $end)
                    ->where('jadwal_selesai', '>', $start)
                    ->exists();

                if ($overlap) {
                    return response()->json(['message' => 'Waktu yang dipilih bertabrakan dengan jadwal lain pada kalender.'], 422);
                }
            }

            // Ensure one calendar entry per RFC
            $existing = ChangeCalendarEvent::where('change_management_id', $rfc->id)->first();
            if ($existing) {
                return response()->json(['message' => 'RFC ini sudah memiliki jadwal di kalender.'], 422);
            }

            DB::transaction(function () use ($rfc, $start, $end) {
                $userId = Auth::id() ?: $rfc->dibuat_oleh ?? null;
                if ($userId && ! User::where('id', $userId)->exists()) {
                    $userId = null;
                }

                $authUser = Auth::user();
                $scheduledBy = $authUser ? ($authUser->name ?? $authUser->email ?? (string)$authUser->id) : (optional($rfc->pembuat)->name ?? optional($rfc->pembuat)->email ?? ($rfc->dibuat_oleh ? (string)$rfc->dibuat_oleh : null));

                ChangeCalendarEvent::create([
                    'change_management_id' => $rfc->id,
                    'title' => $rfc->nomor_rfc . ' - ' . ($rfc->judul_perubahan ?? ''),
                    'description' => $rfc->deskripsi_aset ?? null,
                    'jadwal_mulai' => $start,
                    'jadwal_selesai' => $end,
                    'is_all_day' => false,
                    'dijadwalkan_oleh' => $scheduledBy,
                    'status' => 'scheduled',
                ]);

                $rfc->update([
                    'status' => 'scheduled',
                    'jadwal_mulai' => $start,
                    'jadwal_selesai' => $end,
                    'dijadwalkan_oleh' => $userId
                ]);
            });

            return response()->json([
                'message' => 'Jadwal implementasi berhasil disimpan dan ditambahkan ke kalender.',
                'data' => $rfc->fresh(),
                'jadwal' => [
                    'jadwal_mulai' => $start,
                    'jadwal_selesai' => $end
                ]
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Error scheduling RFC (API): ' . $e->getMessage());
            return response()->json(['message' => 'Terjadi kesalahan saat menyimpan jadwal.'], 500);
        }
    }

    /**
     * Mark RFC as implemented (set start time)
     *
     * @OA\Post(
     *     path="/api/change-managements/{id}/implemented",
     *     tags={"ChangeManagements"},
     *     summary="Mark RFC as implemented (set waktu_mulai_pelaksanaan)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="RFC marked as implemented",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     ),
     *     @OA\Response(response=422, description="Validasi gagal",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function implemented(Request $request, $id)
    {
        $rfc = ChangeManagement::find($id);
        if (! $rfc) {
            return response()->json(['message' => 'RFC tidak ditemukan.'], 404);
        }

        // Only allow implementing when it's scheduled
        if ($rfc->status !== 'scheduled') {
            return response()->json(['message' => 'RFC hanya bisa ditandai sebagai implemented jika statusnya SCHEDULED.'], 422);
        }

        $role = Auth::user()->role ?? null;
        if ($role !== 'teknisi') {
            return response()->json(['message' => 'Hanya teknisi yang dapat menandai RFC sebagai implemented.'], 403);
        }

        try {
            $rfc->update(['status' => 'implemented', 'waktu_mulai_pelaksanaan' => now(), 'dilaksanakan_oleh' => Auth::id()]);
            return response()->json(['message' => 'RFC telah dimulai (implemented).', 'data' => $rfc->fresh()], 200);
        } catch (\Throwable $e) {
            Log::error('Error marking RFC implemented (API): ' . $e->getMessage());
            return response()->json(['message' => 'Terjadi kesalahan saat menandai RFC sebagai implemented.'], 500);
        }
    }

    /**
     * Mark RFC as completed (set end time)
     *
     * @OA\Post(
     *     path="/api/change-managements/{id}/completed",
     *     tags={"ChangeManagements"},
     *     summary="Mark RFC as completed (set waktu_selesai_pelaksanaan)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="RFC marked as completed",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     ),
     *     @OA\Response(response=422, description="Validasi gagal",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function completed(Request $request, $id)
    {
        $rfc = ChangeManagement::find($id);
        if (! $rfc) {
            return response()->json(['message' => 'RFC tidak ditemukan.'], 404);
        }

        // Only allow completing when it's implemented
        if ($rfc->status !== 'implemented') {
            return response()->json(['message' => 'RFC hanya bisa ditandai sebagai completed jika statusnya IMPLEMENTED.'], 422);
        }

        $role = Auth::user()->role ?? null;
        if ($role !== 'teknisi') {
            return response()->json(['message' => 'Hanya teknisi yang dapat menandai RFC sebagai completed.'], 403);
        }

        try {
            // If this RFC is an Emergency or Major, move it to Post-Implementation Review
            if ($rfc->jenis_perubahan === 'Emergency' || $rfc->jenis_perubahan === 'major') {
                $rfc->update(['status' => 'post_implementation_review', 'waktu_selesai_pelaksanaan' => now(), 'is_closed' => 'N', 'dilaksanakan_oleh' => Auth::id(), 'status_implementasi' => 'berhasil']);
                return response()->json(['message' => 'RFC memasuki Post-Implementation Review.', 'data' => $rfc->fresh()], 200);
            }

            // Non-emergency: mark as completed and close RFC
            $rfc->update(['status' => 'completed', 'waktu_selesai_pelaksanaan' => now(), 'status_implementasi' => 'berhasil', 'is_closed' => 'Y', 'dilaksanakan_oleh' => Auth::id()]);
            return response()->json(['message' => 'RFC telah selesai (completed).', 'data' => $rfc->fresh()], 200);
        } catch (\Throwable $e) {
            Log::error('Error marking RFC completed (API): ' . $e->getMessage());
            return response()->json(['message' => 'Terjadi kesalahan saat menandai RFC sebagai completed.'], 500);
        }
    }

    /**
     * Mark RFC as failed (set end time and optional reason)
     *
     * @OA\Post(
     *     path="/api/change-managements/{id}/failed",
     *     tags={"ChangeManagements"},
     *     summary="Mark RFC as failed (set waktu_selesai_pelaksanaan)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=false, @OA\JsonContent(@OA\Property(property="alasan_kegagalan", type="string"))),
     *     @OA\Response(response=200, description="RFC marked as failed",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     ),
     *     @OA\Response(response=422, description="Validasi gagal",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function failed(Request $request, $id)
    {
        $rfc = ChangeManagement::find($id);
        if (! $rfc) {
            return response()->json(['message' => 'RFC tidak ditemukan.'], 404);
        }

        // Allow failing when it's scheduled or implemented
        if (! in_array($rfc->status, ['scheduled', 'implemented'])) {
            return response()->json(['message' => 'RFC hanya bisa ditandai sebagai failed jika statusnya SCHEDULED atau IMPLEMENTED.'], 422);
        }

        $role = Auth::user()->role ?? null;
        if ($role !== 'teknisi') {
            return response()->json(['message' => 'Hanya teknisi yang dapat menandai RFC sebagai failed.'], 403);
        }

        $data = $request->validate(['alasan_kegagalan' => 'nullable|string|min:5']);

        try {
            // If Emergency or Major, move to Post-Implementation Review instead of marking failed/closed
            if ($rfc->jenis_perubahan === 'Emergency' || $rfc->jenis_perubahan === 'major') {
                $update = ['status' => 'post_implementation_review', 'waktu_selesai_pelaksanaan' => now(), 'is_closed' => 'N', 'dilaksanakan_oleh' => Auth::id(), 'status_implementasi' => 'gagal'];
                if (! empty($data['alasan_kegagalan'])) {
                    $update['alasan_kegagalan'] = $data['alasan_kegagalan'];
                }

                $rfc->update($update);
                return response()->json(['message' => 'RFC memasuki Post-Implementation Review (karena Emergency).', 'data' => $rfc->fresh()], 200);
            }

            // Non-emergency: mark failed and close RFC
            $update = ['status' => 'completed', 'waktu_selesai_pelaksanaan' => now(), 'status_implementasi' => 'gagal', 'is_closed' => 'Y', 'dilaksanakan_oleh' => Auth::id()];
            if (! empty($data['alasan_kegagalan'])) {
                $update['alasan_kegagalan'] = $data['alasan_kegagalan'];
            }
            $rfc->update($update);
            return response()->json(['message' => 'RFC telah ditandai sebagai failed.', 'data' => $rfc->fresh()], 200);
        } catch (\Throwable $e) {
            Log::error('Error marking RFC failed (API): ' . $e->getMessage());
            return response()->json(['message' => 'Terjadi kesalahan saat menandai RFC sebagai failed.'], 500);
        }
    }

    /**
     * Store Post-Implementation Review (API)
     *
     * @OA\Post(
     *     path="/api/change-managements/{id}/post-implementation-review",
     *     tags={"ChangeManagements"},
     *     summary="Simpan Post-Implementation Review untuk RFC (Diskominfo) hanya RFC Emergency",
     *     description="Diskominfo mengisi ringkasan hasil implementasi, status, catatan, dan rekomendasi. Endpoint ini membuat record PIR dan menutup RFC.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true, @OA\JsonContent(
     *         @OA\Property(property="deskripsi_perubahan", type="string"),
     *         @OA\Property(property="waktu_implementasi", type="string"),
     *         @OA\Property(property="status", type="string", enum={"Berhasil","Berhasil dengan Catatan","Gagal & Rollback dijalankan"}),
     *         @OA\Property(property="catatan", type="string"),
     *         @OA\Property(property="catatan_rollback", type="string"),
     *         @OA\Property(property="rekomendasi", type="string")
     *     )),
     *     @OA\Response(response=200, description="PIR tersimpan dan RFC ditutup"),
     *     @OA\Response(response=422, description="Validasi gagal"),
     *     @OA\Response(response=403, description="Tidak berwenang")
     * )
     */
    public function storePostImplementationReview(Request $request, $id)
    {
        $rfc = ChangeManagement::find($id);
        if (! $rfc) {
            return response()->json(['message' => 'RFC tidak ditemukan.'], 404);
        }

        if ($rfc->status !== 'post_implementation_review') {
            return response()->json(['message' => 'RFC tidak dalam status Post-Implementation Review.'], 422);
        }

        $role = Auth::user()->role ?? null;
        if ($role !== 'diskominfo') {
            return response()->json(['message' => 'Hanya Diskominfo yang dapat melakukan Post-Implementation Review.'], 403);
        }

        $data = $request->validate([
            'deskripsi_perubahan' => 'nullable|string',
            'waktu_implementasi' => 'nullable|string',
            'status' => 'required|in:Berhasil,Berhasil dengan Catatan,Gagal & Rollback dijalankan',
            'catatan' => 'nullable|string',
            'catatan_rollback' => 'nullable|string',
            'rekomendasi' => 'nullable|string',
        ]);

        try {
            DB::transaction(function () use ($rfc, $data) {
                $pir = PostImplementationReview::create([
                    'deskripsi_perubahan' => $data['deskripsi_perubahan'] ?? null,
                    'waktu_implementasi' => $data['waktu_implementasi'] ?? null,
                    'status' => $data['status'],
                    'catatan' => $data['catatan'] ?? null,
                    'catatan_rollback' => $data['catatan_rollback'] ?? null,
                    'rekomendasi' => $data['rekomendasi'] ?? null,
                    'created_by' => Auth::id(),
                ]);

                // Link PIR to RFC and close
                $rfc->post_implementation_review_id = $pir->id;
                $rfc->status = 'completed';
                $rfc->is_closed = 'Y';
                $rfc->save();
            });

            return response()->json(['message' => 'Post-Implementation Review berhasil disimpan dan RFC ditutup.', 'data' => $rfc->fresh()], 200);
        } catch (\Throwable $e) {
            Log::error('Error saving PIR (API): ' . $e->getMessage());
            return response()->json(['message' => 'Terjadi kesalahan saat menyimpan PIR.'], 500);
        }
    }

    /**
     * Get RFC complete lifecycle timeline for mobile UI
     *
     * @OA\Get(
     *     path="/api/change-managements/{id}/timeline",
     *     tags={"ChangeManagements"},
     *     summary="Dapatkan timeline lengkap proses RFC dari submitted sampai completed (untuk mobile)",
     *     description="<p>Endpoint ini mengembalikan timeline lengkap proses RFC untuk ditampilkan di mobile app.</p>
     *     <p><strong>Timeline mencakup 7 tahap proses RFC:</strong></p>
     *     <ol>
     *       <li><strong>Pemohon (Submitted)</strong>
     *         <ul>
     *           <li>Status: selalu <code>completed</code></li>
     *           <li>Timestamp: waktu RFC diajukan (<code>waktu_diajukan</code> atau <code>created_at</code>)</li>
     *           <li>Message: 'Diajukan pada [timestamp] WIB'</li>
     *         </ul>
     *       </li>
     *       <li><strong>Verifikasi Admin OPD (Approved Internal)</strong>
     *         <ul>
     *           <li>Status: <code>completed</code> jika disetujui, <code>rejected</code> jika ditolak, <code>pending</code> jika menunggu</li>
     *           <li>Timestamp: waktu persetujuan (<code>updated_at</code> saat Admin OPD menyetujui)</li>
     *           <li>Message completed: 'Disetujui pada [timestamp] WIB'</li>
     *           <li>Message rejected: 'RFC ditolak pada [timestamp] WIB' (menggunakan <code>updated_at</code>)</li>
     *           <li>Message pending: 'Menunggu persetujuan Admin OPD'</li>
     *         </ul>
     *       </li>
     *       <li><strong>Verifikasi Diskominfo (Approved Final)</strong>
     *         <ul>
     *           <li>Status: <code>completed</code> jika disetujui, <code>rejected</code> jika ditolak oleh Diskominfo, <code>pending</code> jika menunggu</li>
     *           <li>Timestamp: waktu persetujuan final (<code>waktu_disetujui</code>)</li>
     *           <li>Message completed: 'Disetujui pada [timestamp] WIB'</li>
     *           <li>Message rejected: 'RFC ditolak pada [timestamp] WIB' (jika ditolak oleh Diskominfo setelah Admin OPD menyetujui)</li>
     *           <li>Message pending: 'Proses dihentikan' (jika RFC ditolak oleh Admin OPD), atau 'Belum diverifikasi Diskominfo' (jika Admin OPD belum menyetujui)</li>
     *         </ul>
     *       </li>
     *       <li><strong>Scheduled (Penjadwalan)</strong>
     *         <ul>
     *           <li>Status: <code>completed</code> jika sudah dijadwalkan, <code>pending</code> jika menunggu atau jika RFC ditolak</li>
     *           <li>Timestamp: waktu jadwal mulai (<code>jadwal_mulai</code>)</li>
     *           <li>Field tambahan: <code>jadwal_mulai</code>, <code>jadwal_selesai</code> (raw datetime dan formatted)</li>
     *           <li>Message completed: 'Dijadwalkan: [jadwal_mulai] - [jadwal_selesai] WIB'</li>
     *           <li>Message pending (jika RFC ditolak): 'Proses dihentikan'</li>
     *           <li>Message pending (jika normal): 'Menunggu penjadwalan'</li>
     *         </ul>
     *       </li>
     *       <li><strong>Implemented (Pelaksanaan Dimulai)</strong>
     *         <ul>
     *           <li>Status: <code>completed</code> jika pelaksanaan sudah dimulai, <code>pending</code> jika menunggu atau jika RFC ditolak</li>
     *           <li>Timestamp: waktu mulai pelaksanaan (<code>waktu_mulai_pelaksanaan</code>)</li>
     *           <li>Field tambahan: <code>waktu_mulai_pelaksanaan</code> (raw datetime dan formatted)</li>
     *           <li>Message completed: 'Pelaksanaan dimulai pada [timestamp] WIB'</li>
     *           <li>Message pending (jika RFC ditolak): 'Proses dihentikan'</li>
     *           <li>Message pending (jika normal): 'Menunggu pelaksanaan'</li>
     *         </ul>
     *       </li>
     *       <li><strong>Post-Implementation Review</strong> (<em>hanya untuk jenis_perubahan Major dan Emergency</em>)
     *         <ul>
     *           <li>Status: <code>completed</code> jika review selesai, <code>pending</code> jika menunggu/sedang review atau jika RFC ditolak</li>
     *           <li>Timestamp: waktu review selesai (<code>updated_at</code>)</li>
     *           <li>Message completed: 'Review selesai pada [timestamp] WIB'</li>
     *           <li>Message pending (jika RFC ditolak): 'Proses dihentikan'</li>
     *           <li>Message pending (jika normal): 'Sedang dalam proses review' (jika status RFC = post_implementation_review), atau 'Menunggu penyelesaian implementasi' (jika status RFC = implemented), atau 'Belum dilakukan review'</li>
     *           <li><strong>Catatan:</strong> Stage ini TIDAK muncul untuk jenis_perubahan Standard dan Minor</li>
     *         </ul>
     *       </li>
     *       <li><strong>Completed (Selesai)</strong>
     *         <ul>
     *           <li>Status: <code>completed</code> jika RFC selesai, <code>pending</code> jika belum selesai atau jika RFC ditolak</li>
     *           <li>Timestamp: waktu selesai pelaksanaan (<code>waktu_selesai_pelaksanaan</code>)</li>
     *           <li>Field tambahan: <code>waktu_selesai_pelaksanaan</code> (raw datetime dan formatted)</li>
     *           <li>Actor: <strong>Diskominfo</strong> (untuk Major/Emergency), <strong>Teknisi</strong> (untuk Standard/Minor)</li>
     *           <li>Message completed: 'Selesai pada [timestamp] WIB'</li>
     *           <li>Message pending (jika RFC ditolak): 'Proses dihentikan'</li>
     *           <li>Message pending (jika normal): 'Menunggu selesai review' (jika ada PIR), atau 'Sedang dalam pelaksanaan' (jika status = implemented), atau 'Belum selesai'</li>
     *         </ul>
     *       </li>
     *     </ol>
     *     <p><strong>Status timeline untuk setiap tahap:</strong></p>
     *     <ul>
     *       <li><code>completed</code> - tahap berhasil diselesaikan</li>
     *       <li><code>pending</code> - tahap belum dimulai atau sedang menunggu</li>
     *       <li><code>rejected</code> - RFC ditolak pada tahap ini (hanya tahap yang menolak yang berstatus rejected)</li>
     *     </ul>
     *     <p><strong>Logika Rejection (Penolakan RFC):</strong></p>
     *     <ul>
     *       <li><strong>Ditolak oleh Admin OPD:</strong> jika status RFC = <code>rejected</code>, <code>approved_by_opd = N</code>, dan <code>approved_by_diskominfo = N</code>
     *         <ul>
     *           <li>Stage Admin OPD: status <code>rejected</code> dengan timestamp dan message 'RFC ditolak pada [timestamp] WIB'</li>
     *           <li>Stage Diskominfo dan seterusnya: status <code>pending</code> dengan message 'Proses dihentikan'</li>
     *         </ul>
     *       </li>
     *       <li><strong>Ditolak oleh Diskominfo:</strong> jika status RFC = <code>rejected</code>, <code>approved_by_opd = Y</code>, dan <code>approved_by_diskominfo = N</code>
     *         <ul>
     *           <li>Stage Admin OPD: status <code>completed</code> dengan message 'Disetujui pada [timestamp] WIB'</li>
     *           <li>Stage Diskominfo: status <code>rejected</code> dengan timestamp dan message 'RFC ditolak pada [timestamp] WIB'</li>
     *           <li>Stage Scheduled dan seterusnya: status <code>pending</code> dengan message 'Proses dihentikan'</li>
     *         </ul>
     *       </li>
     *       <li><strong>Semua stage tetap ditampilkan</strong> meskipun RFC ditolak (tidak hanya 1-3 stage saja)</li>
     *       <li><strong>Hanya tahap yang menolak yang berstatus <code>rejected</code></strong>, tahap sebelumnya bisa <code>completed</code> (jika sudah diproses), dan tahap sesudahnya tetap <code>pending</code> dengan message 'Proses dihentikan'</li>
     *     </ul>
     *     <p><strong>Field Timestamp:</strong></p>
     *     <ul>
     *       <li>Semua timestamp dikonversi ke timezone <strong>Asia/Jakarta (WIB/GMT+7)</strong></li>
     *       <li>Setiap timestamp memiliki 2 format: <code>timestamp</code> (raw datetime) dan <code>timestamp_formatted</code> (format: 'd M Y H:i WIB')</li>
     *       <li>Field spesifik per stage: <code>jadwal_mulai</code>, <code>jadwal_selesai</code>, <code>waktu_mulai_pelaksanaan</code>, <code>waktu_selesai_pelaksanaan</code></li>
     *     </ul>",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Timeline berhasil diambil",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="message", type="string", example="Timeline berhasil diambil."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="rfc_id", type="integer", example=1),
     *                 @OA\Property(property="nomor_rfc", type="string", example="RFC-2025-001"),
     *                 @OA\Property(property="judul_perubahan", type="string", example="Update Aplikasi SIMPEG"),
     *                 @OA\Property(property="jenis_perubahan", type="string", example="Major"),
     *                 @OA\Property(property="status_rfc", type="string", example="scheduled"),
     *                 @OA\Property(property="status_label", type="string", example="Scheduled"),
     *                 @OA\Property(property="timeline", type="array",
     *                     @OA\Items(type="object",
     *                         @OA\Property(property="stage", type="string", description="Nama tahap: Pemohon, Verifikasi Admin OPD, Verifikasi Diskominfo, Scheduled, Implemented, Post-Implementation Review (jika Major/Emergency), Completed", example="Scheduled"),
     *                         @OA\Property(property="actor", type="string", description="Nama aktor yang melakukan tahap ini", example="Diskominfo"),
     *                         @OA\Property(property="actor_role", type="string", description="Role/jabatan aktor", example="Diskominfo"),
     *                         @OA\Property(property="status", type="string", enum={"completed","pending","rejected"}, description="Status tahap: completed (selesai), pending (menunggu/belum), rejected (ditolak)", example="completed"),
     *                         @OA\Property(property="timestamp", type="string", format="date-time", description="Timestamp raw (format: Y-m-d H:i:s). Null jika belum ada", example="2025-11-30 08:00:00", nullable=true),
     *                         @OA\Property(property="timestamp_formatted", type="string", description="Timestamp terformat (d M Y H:i WIB). Null jika belum ada", example="30 Nov 2025 08:00 WIB", nullable=true),
     *                         @OA\Property(property="jadwal_mulai", type="string", format="date-time", description="Waktu mulai jadwal (hanya ada di stage Scheduled). Null jika tidak ada", example="2025-11-30 08:00:00", nullable=true),
     *                         @OA\Property(property="jadwal_mulai_formatted", type="string", description="Waktu mulai jadwal terformat (hanya ada di stage Scheduled). Null jika tidak ada", example="30 Nov 2025 08:00 WIB", nullable=true),
     *                         @OA\Property(property="jadwal_selesai", type="string", format="date-time", description="Waktu selesai jadwal (hanya ada di stage Scheduled). Null jika tidak ada", example="2025-11-30 17:00:00", nullable=true),
     *                         @OA\Property(property="jadwal_selesai_formatted", type="string", description="Waktu selesai jadwal terformat (hanya ada di stage Scheduled). Null jika tidak ada", example="30 Nov 2025 17:00 WIB", nullable=true),
     *                         @OA\Property(property="waktu_mulai_pelaksanaan", type="string", format="date-time", description="Waktu mulai pelaksanaan (hanya ada di stage Implemented). Null jika tidak ada", example="2025-11-30 08:15:00", nullable=true),
     *                         @OA\Property(property="waktu_mulai_pelaksanaan_formatted", type="string", description="Waktu mulai pelaksanaan terformat (hanya ada di stage Implemented). Null jika tidak ada", example="30 Nov 2025 08:15 WIB", nullable=true),
     *                         @OA\Property(property="waktu_selesai_pelaksanaan", type="string", format="date-time", description="Waktu selesai pelaksanaan (hanya ada di stage Completed). Null jika tidak ada", example="2025-11-30 16:45:00", nullable=true),
     *                         @OA\Property(property="waktu_selesai_pelaksanaan_formatted", type="string", description="Waktu selesai pelaksanaan terformat (hanya ada di stage Completed). Null jika tidak ada", example="30 Nov 2025 16:45 WIB", nullable=true),
     *                         @OA\Property(property="message", type="string", description="Pesan deskriptif untuk stage ini", example="Dijadwalkan: 30 Nov 2025 08:00 - 30 Nov 2025 17:00 WIB")
     *                     ),
     *                     example={
     *                         {
     *                             "stage": "Pemohon",
     *                             "actor": "John Doe",
     *                             "actor_role": "Dinas Pendidikan",
     *                             "status": "completed",
     *                             "timestamp": "2025-11-29 10:30:00",
     *                             "timestamp_formatted": "29 Nov 2025 10:30 WIB",
     *                             "message": "Diajukan pada 29 Nov 2025 10:30 WIB"
     *                         },
     *                         {
     *                             "stage": "Verifikasi Admin OPD",
     *                             "actor": "Admin OPD",
     *                             "actor_role": "Dinas Pendidikan",
     *                             "status": "completed",
     *                             "timestamp": "2025-11-29 14:20:00",
     *                             "timestamp_formatted": "29 Nov 2025 14:20 WIB",
     *                             "message": "Disetujui pada 29 Nov 2025 14:20 WIB"
     *                         },
     *                         {
     *                             "stage": "Verifikasi Diskominfo",
     *                             "actor": "Diskominfo",
     *                             "actor_role": "Diskominfo",
     *                             "status": "completed",
     *                             "timestamp": "2025-11-29 16:00:00",
     *                             "timestamp_formatted": "29 Nov 2025 16:00 WIB",
     *                             "message": "Disetujui pada 29 Nov 2025 16:00 WIB"
     *                         },
     *                         {
     *                             "stage": "Scheduled",
     *                             "actor": "Diskominfo",
     *                             "actor_role": "Diskominfo",
     *                             "status": "completed",
     *                             "timestamp": "2025-11-30 08:00:00",
     *                             "timestamp_formatted": "30 Nov 2025 08:00 WIB",
     *                             "jadwal_mulai": "2025-11-30 08:00:00",
     *                             "jadwal_mulai_formatted": "30 Nov 2025 08:00 WIB",
     *                             "jadwal_selesai": "2025-11-30 17:00:00",
     *                             "jadwal_selesai_formatted": "30 Nov 2025 17:00 WIB",
     *                             "message": "Dijadwalkan: 30 Nov 2025 08:00 - 30 Nov 2025 17:00 WIB"
     *                         },
     *                         {
     *                             "stage": "Implemented",
     *                             "actor": "Teknisi",
     *                             "actor_role": "Teknisi",
     *                             "status": "pending",
     *                             "timestamp": null,
     *                             "timestamp_formatted": null,
     *                             "waktu_mulai_pelaksanaan": null,
     *                             "waktu_mulai_pelaksanaan_formatted": null,
     *                             "message": "Menunggu pelaksanaan"
     *                         },
     *                         {
     *                             "stage": "Post-Implementation Review",
     *                             "actor": "Diskominfo",
     *                             "actor_role": "Diskominfo",
     *                             "status": "pending",
     *                             "timestamp": null,
     *                             "timestamp_formatted": null,
     *                             "message": "Belum dilakukan review"
     *                         },
     *                         {
     *                             "stage": "Completed",
     *                             "actor": "Diskominfo",
     *                             "actor_role": "Diskominfo",
     *                             "status": "pending",
     *                             "timestamp": null,
     *                             "timestamp_formatted": null,
     *                             "waktu_selesai_pelaksanaan": null,
     *                             "waktu_selesai_pelaksanaan_formatted": null,
     *                             "message": "Belum selesai"
     *                         }
     *                     }
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="RFC tidak ditemukan",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="RFC tidak ditemukan.")
     *         )
     *     )
     * )
     */
    public function getTimeline($id)
    {
        $rfc = ChangeManagement::with(['pembuat', 'penyetuju', 'penjadwal', 'pelaksana'])->find($id);
        if (! $rfc) {
            return response()->json(['message' => 'RFC tidak ditemukan.'], 404);
        }

        $timeline = [];
        $currentStatus = $rfc->status;
        $isRejected = $currentStatus === 'rejected';

        // Stage 1: Pemohon (submitted) - selalu completed
        $pemohonName = $rfc->nama_pemohon ?? optional($rfc->pembuat)->name ?? 'Pemohon';
        $pemohonRole = $rfc->opd_pemohon ?? 'OPD';
        $waktuDiajukan = $rfc->waktu_diajukan ?? $rfc->created_at;

        if ($waktuDiajukan) {
            $waktuDiajukan = Carbon::parse($waktuDiajukan)->timezone('Asia/Jakarta');
        }

        $timeline[] = [
            'stage' => 'Pemohon',
            'actor' => $pemohonName,
            'actor_role' => $pemohonRole,
            'status' => 'completed',
            'timestamp' => $waktuDiajukan ? $waktuDiajukan->toDateTimeString() : null,
            'timestamp_formatted' => $waktuDiajukan ? $waktuDiajukan->translatedFormat('d M Y H:i') . ' WIB' : null,
            'message' => $waktuDiajukan ? 'Diajukan pada ' . $waktuDiajukan->translatedFormat('d M Y H:i') . ' WIB' : 'Diajukan',
        ];

        // Stage 2: Admin OPD (approved_internal)
        $adminOpdStatus = 'pending';
        $adminOpdTimestamp = null;
        $adminOpdMessage = 'Menunggu persetujuan Admin OPD';
        $adminOpdActor = 'Admin OPD';
        $adminOpdRole = $rfc->opd_pemohon ?? 'OPD';

        if ($isRejected && $rfc->approved_by_opd !== 'Y' && $rfc->approved_by_diskominfo !== 'Y') {
            // Rejected at Admin OPD stage (both approvals are N)
            $adminOpdStatus = 'rejected';
            $rejectionTime =  $rfc->updated_at;
            if ($rejectionTime) {
                $adminOpdTimestamp = Carbon::parse($rejectionTime)->timezone('Asia/Jakarta');
                $adminOpdMessage = 'RFC ditolak pada ' . $adminOpdTimestamp->translatedFormat('d M Y H:i') . ' WIB';
            } else {
                $adminOpdMessage = 'RFC ditolak';
            }
        } elseif ($rfc->approved_by_opd === 'Y' || in_array($currentStatus, ['approved_internal', 'approved_final', 'scheduled', 'implemented', 'completed', 'post_implementation_review'])) {
            $adminOpdStatus = 'completed';
            $adminOpdMessage = 'Disetujui pada ' . $rfc->updated_at->translatedFormat('d M Y H:i') . ' WIB';
            if ($rfc->created_at) {
                $adminOpdTimestamp = Carbon::parse($rfc->updated_at)->timezone('Asia/Jakarta');
            }
        }

        $timeline[] = [
            'stage' => 'Verifikasi Admin OPD',
            'actor' => $adminOpdActor,
            'actor_role' => $adminOpdRole,
            'status' => $adminOpdStatus,
            'timestamp' => $adminOpdTimestamp ? $adminOpdTimestamp->toDateTimeString() : null,
            'timestamp_formatted' => $adminOpdTimestamp ? $adminOpdTimestamp->translatedFormat('d M Y H:i') . ' WIB' : null,
            'message' => $adminOpdMessage,
        ];

        // Stage 3: Diskominfo (approved_final)
        $diskominfoStatus = 'pending';
        $diskominfoTimestamp = null;
        $diskominfoMessage = 'Menunggu persetujuan Diskominfo';
        $diskominfoActor = 'Diskominfo';

        if ($isRejected && $rfc->approved_by_opd === 'Y' && $rfc->approved_by_diskominfo !== 'Y') {
            // Rejected at Diskominfo stage (OPD approved but Diskominfo rejected)
            $diskominfoStatus = 'rejected';
            $rejectionTime = $rfc->updated_at;
            if ($rejectionTime) {
                $diskominfoTimestamp = Carbon::parse($rejectionTime)->timezone('Asia/Jakarta');
                $diskominfoMessage = 'RFC ditolak pada ' . $diskominfoTimestamp->translatedFormat('d M Y H:i') . ' WIB';
            } else {
                $diskominfoMessage = 'Proses dihentikan';
            }
        } elseif ($rfc->approved_by_diskominfo === 'Y' || in_array($currentStatus, ['approved_final', 'scheduled', 'implemented', 'completed', 'post_implementation_review'])) {
            $diskominfoStatus = 'completed';
            $diskominfoMessage = 'Disetujui oleh Diskominfo';
            if ($rfc->waktu_disetujui) {
                $diskominfoTimestamp = Carbon::parse($rfc->waktu_disetujui)->timezone('Asia/Jakarta');
                $diskominfoMessage = 'Disetujui pada ' . $diskominfoTimestamp->translatedFormat('d M Y H:i') . ' WIB';
            }
        } elseif ($isRejected && $rfc->approved_by_opd !== 'Y') {
            // If rejected at Admin OPD, Diskominfo stage shows pending with message
            $diskominfoMessage = 'Proses dihentikan';
        } elseif ($rfc->approved_by_opd !== 'Y') {
            $diskominfoMessage = 'Belum diverifikasi Diskominfo';
        }

        $timeline[] = [
            'stage' => 'Verifikasi Diskominfo',
            'actor' => $diskominfoActor,
            'actor_role' => 'Diskominfo',
            'status' => $diskominfoStatus,
            'timestamp' => $diskominfoTimestamp ? $diskominfoTimestamp->toDateTimeString() : null,
            'timestamp_formatted' => $diskominfoTimestamp ? $diskominfoTimestamp->translatedFormat('d M Y H:i') . ' WIB' : null,
            'message' => $diskominfoMessage,
        ];

        // Stage 4: Scheduled (penjadwalan)
        $scheduledStatus = 'pending';
        $scheduledTimestamp = null;
        $scheduledEndTimestamp = null;
        $scheduledMessage = 'Belum dijadwalkan';
        $scheduledActor = optional($rfc->penjadwal)->name ?? 'Diskominfo';

        if ($isRejected) {
            // Tetap pending jika RFC rejected
            $scheduledMessage = 'Proses dihentikan';
        } elseif (in_array($currentStatus, ['scheduled', 'implemented', 'completed', 'post_implementation_review'])) {
            $scheduledStatus = 'completed';
            if ($rfc->jadwal_mulai) {
                $scheduledTimestamp = Carbon::parse($rfc->jadwal_mulai)->timezone('Asia/Jakarta');

                if ($rfc->jadwal_selesai) {
                    $scheduledEndTimestamp = Carbon::parse($rfc->jadwal_selesai)->timezone('Asia/Jakarta');
                    $scheduledMessage = 'Dijadwalkan: ' . $scheduledTimestamp->translatedFormat('d M Y H:i') . ' - ' . $scheduledEndTimestamp->translatedFormat('d M Y H:i') . ' WIB';
                } else {
                    $scheduledMessage = 'Dijadwalkan pada ' . $scheduledTimestamp->translatedFormat('d M Y H:i') . ' WIB';
                }
            } else {
                $scheduledMessage = 'Terjadwal';
            }
        } elseif (in_array($currentStatus, ['approved_final'])) {
            $scheduledMessage = 'Menunggu penjadwalan';
        }

        $timeline[] = [
            'stage' => 'Scheduled',
            'actor' => $scheduledActor,
            'actor_role' => 'Diskominfo',
            'status' => $scheduledStatus,
            'timestamp' => $scheduledTimestamp ? $scheduledTimestamp->toDateTimeString() : null,
            'timestamp_formatted' => $scheduledTimestamp ? $scheduledTimestamp->translatedFormat('d M Y H:i') . ' WIB' : null,
            'jadwal_mulai' => $scheduledTimestamp ? $scheduledTimestamp->toDateTimeString() : null,
            'jadwal_mulai_formatted' => $scheduledTimestamp ? $scheduledTimestamp->translatedFormat('d M Y H:i') . ' WIB' : null,
            'jadwal_selesai' => $scheduledEndTimestamp ? $scheduledEndTimestamp->toDateTimeString() : null,
            'jadwal_selesai_formatted' => $scheduledEndTimestamp ? $scheduledEndTimestamp->translatedFormat('d M Y H:i') . ' WIB' : null,
            'message' => $scheduledMessage,
        ];

        // Stage 5: Implemented (pelaksanaan dimulai)
        $implementedStatus = 'pending';
        $implementedTimestamp = null;
        $implementedMessage = 'Belum dilaksanakan';
        $implementedActor = optional($rfc->pelaksana)->name ?? 'Teknisi';

        if ($isRejected) {
            // Tetap pending jika RFC rejected
            $implementedMessage = 'Proses dihentikan';
        } elseif (in_array($currentStatus, ['implemented', 'completed', 'post_implementation_review'])) {
            $implementedStatus = 'completed';
            if ($rfc->waktu_mulai_pelaksanaan) {
                $implementedTimestamp = Carbon::parse($rfc->waktu_mulai_pelaksanaan)->timezone('Asia/Jakarta');
                $implementedMessage = 'Pelaksanaan dimulai pada ' . $implementedTimestamp->translatedFormat('d M Y H:i') . ' WIB';
            } else {
                $implementedMessage = 'Pelaksanaan dimulai';
            }
        } elseif ($currentStatus === 'scheduled') {
            $implementedMessage = 'Menunggu pelaksanaan';
        }

        $timeline[] = [
            'stage' => 'Implemented',
            'actor' => $implementedActor,
            'actor_role' => 'Teknisi',
            'status' => $implementedStatus,
            'timestamp' => $implementedTimestamp ? $implementedTimestamp->toDateTimeString() : null,
            'timestamp_formatted' => $implementedTimestamp ? $implementedTimestamp->translatedFormat('d M Y H:i') . ' WIB' : null,
            'waktu_mulai_pelaksanaan' => $implementedTimestamp ? $implementedTimestamp->toDateTimeString() : null,
            'waktu_mulai_pelaksanaan_formatted' => $implementedTimestamp ? $implementedTimestamp->translatedFormat('d M Y H:i') . ' WIB' : null,
            'message' => $implementedMessage,
        ];

        // Stage 6: Post-Implementation Review (hanya untuk Major dan Emergency)
        if (in_array($rfc->jenis_perubahan, ['Major', 'Emergency'])) {
            $pirStatus = 'pending';
            $pirTimestamp = null;
            $pirMessage = 'Belum dilakukan review';
            $pirActor = 'Diskominfo';

            if ($isRejected) {
                // Tetap pending jika RFC rejected
                $pirMessage = 'Proses dihentikan';
            } elseif (in_array($currentStatus, ['completed'])) {
                $pirStatus = 'completed';
                if ($rfc->updated_at) {
                    $pirTimestamp = Carbon::parse($rfc->updated_at)->timezone('Asia/Jakarta');
                    $pirMessage = 'Review selesai pada ' . $pirTimestamp->translatedFormat('d M Y H:i') . ' WIB';
                } else {
                    $pirMessage = 'Review selesai';
                }
            } elseif ($currentStatus === 'post_implementation_review') {
                $pirStatus = 'pending';
                $pirMessage = 'Sedang dalam proses review';
            } elseif ($currentStatus === 'implemented') {
                $pirMessage = 'Menunggu penyelesaian implementasi';
            }

            $timeline[] = [
                'stage' => 'Post-Implementation Review',
                'actor' => $pirActor,
                'actor_role' => 'Diskominfo',
                'status' => $pirStatus,
                'timestamp' => $pirTimestamp ? $pirTimestamp->toDateTimeString() : null,
                'timestamp_formatted' => $pirTimestamp ? $pirTimestamp->translatedFormat('d M Y H:i') . ' WIB' : null,
                'message' => $pirMessage,
            ];
        }

        // Stage 7: Completed (selesai)
        $completedStatus = 'pending';
        $completedTimestamp = null;
        $completedMessage = 'Belum selesai';

        // Untuk Major/Emergency yang completed dilakukan Diskominfo, selain itu Teknisi
        if (in_array($rfc->jenis_perubahan, ['Major', 'Emergency'])) {
            $completedActor = 'Diskominfo';
            $completedActorRole = 'Diskominfo';
        } else {
            $completedActor = optional($rfc->pelaksana)->name ?? 'Teknisi';
            $completedActorRole = 'Teknisi';
        }

        if ($isRejected) {
            // Tetap pending jika RFC rejected
            $completedMessage = 'Proses dihentikan';
        } elseif (in_array($currentStatus, ['completed'])) {
            $completedStatus = 'completed';
            if ($rfc->waktu_selesai_pelaksanaan) {
                $completedTimestamp = Carbon::parse($rfc->waktu_selesai_pelaksanaan)->timezone('Asia/Jakarta');
                $completedMessage = 'Selesai pada ' . $completedTimestamp->translatedFormat('d M Y H:i') . ' WIB';
            } else {
                $completedMessage = 'Selesai';
            }
        } elseif ($currentStatus === 'post_implementation_review') {
            $completedMessage = 'Menunggu selesai review';
            if ($rfc->waktu_selesai_pelaksanaan) {
                $completedTimestamp = Carbon::parse($rfc->waktu_selesai_pelaksanaan)->timezone('Asia/Jakarta');
            }
        } elseif ($currentStatus === 'implemented') {
            $completedMessage = 'Sedang dalam pelaksanaan';
        }

        $timeline[] = [
            'stage' => 'Completed',
            'actor' => $completedActor,
            'actor_role' => $completedActorRole,
            'status' => $completedStatus,
            'timestamp' => $completedTimestamp ? $completedTimestamp->toDateTimeString() : null,
            'timestamp_formatted' => $completedTimestamp ? $completedTimestamp->translatedFormat('d M Y H:i') . ' WIB' : null,
            'waktu_selesai_pelaksanaan' => $completedTimestamp ? $completedTimestamp->toDateTimeString() : null,
            'waktu_selesai_pelaksanaan_formatted' => $completedTimestamp ? $completedTimestamp->translatedFormat('d M Y H:i') . ' WIB' : null,
            'message' => $completedMessage,
        ];

        return response()->json([
            'message' => 'Timeline berhasil diambil.',
            'data' => [
                'rfc_id' => $rfc->id,
                'nomor_rfc' => $rfc->nomor_rfc,
                'judul_perubahan' => $rfc->judul_perubahan,
                'jenis_perubahan' => $rfc->jenis_perubahan,
                'status_rfc' => $rfc->status,
                'status_label' => $rfc->status_label,
                'timeline' => $timeline,
            ],
        ], 200);
    }

    /** Helper to determine exposure */
    private function tentukanExposure($ciRelation)
    {
        if ($ciRelation == 0) return 1;
        elseif ($ciRelation == 1) return 2;
        elseif ($ciRelation <= 3) return 3;
        else return 4;
    }
}
