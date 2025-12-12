<?php

namespace App\Http\Controllers;

use App\Models\ChangeManagement;
use App\Models\ChangeCalendarEvent;
use App\Models\User;
use App\Models\RollbackPlan;
use App\Models\Mitigation;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\PostImplementationReview;

class ChangeManagementController extends Controller
{
    /**
     * Display a listing of change management RFCs.
     */
    public function index(Request $request)
    {
        $search = $request->query('search');
        $status = $request->query('status');

        $query = ChangeManagement::query()->orderBy('id', 'desc');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nomor_rfc', 'like', "%{$search}%")
                    ->orWhere('judul_perubahan', 'like', "%{$search}%")
                    ->orWhere('kategori_aset', 'like', "%{$search}%");
            });
        }

        // Apply status filter if provided and not empty
        if (! is_null($status) && $status !== '') {
            $query->where('status', $status);
        }

        $changeManagements = $query->paginate(15)->withQueryString();

        return view('change_managements.index', [
            'changeManagements' => $changeManagements,
            'search' => $search,
            'status' => $status,
        ]);
    }

    /**
     * Display the specified RFC detail.
     */
    public function show($id)
    {
        // Eager load related user (pembuat) and asset to minimize queries in the view
        $rfc = ChangeManagement::with(['pembuat', 'asset', 'rollbackPlan'])->findOrFail($id);

        // load users with role 'diskominfo' for PIC dropdown (query via relation)
        $diskominfoUsers = User::whereHas('role', function ($q) {
            $q->where('name', 'diskominfo');
        })->get();

        return view('change_managements.show', compact('rfc', 'diskominfoUsers'));
    }

    /**
     * Proses RFC: hitung exposure, skor risiko, level dampak, jenis perubahan
     * dan ubah status menjadi in_review. This is the web variant and will
     * redirect back with session flash messages.
     */
    public function prosesRfc($id)
    {
        $rfc = ChangeManagement::findOrFail($id);

        if ($rfc->status !== 'submitted') {
            return redirect()->back()->with('error', 'RFC hanya bisa diproses jika statusnya masih SUBMITTED.');
        }

        // Ambil data risiko dari ARISE (simulasi)
        $riskScoreAset = $rfc->risk_score_aset ?? 0; // nilai risiko aset dari CMDB Arise (misal 1–25)
        // Hitung jumlah relasi CI berdasarkan data aset_terdampak (bisa berupa JSON string atau array)
        $asetList = $rfc->aset_terdampak ?? [];
        if (is_string($asetList)) {
            $decoded = json_decode($asetList, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $asetList = $decoded;
            }
        }
        $ciRelation = is_array($asetList) ? count($asetList) : 0;
        // perhitungan dinamis
        $exposure = $this->tentukanExposure($ciRelation);
        $skorRisikoChange = $riskScoreAset * $exposure;

        // Simulasi hasil analisis risiko dari Haura
        // $exposure = 4;
        // $skorRisikoChange = 70;


        // Hitung level dampak & jenis perubahan
        if ($skorRisikoChange <= 25) $levelDampak = 'Low';
        elseif ($skorRisikoChange <= 60) $levelDampak = 'Medium';
        else $levelDampak = 'High';

        if ($levelDampak == 'Low') $jenisPerubahan = 'Standard';
        elseif ($levelDampak == 'Medium') $jenisPerubahan = 'Minor';
        elseif ($levelDampak == 'High' && $exposure <= 3) $jenisPerubahan = 'Major';
        else $jenisPerubahan = 'Emergency';

        // Update data RFC
        try {
            // common fields to set regardless of next step
            $rfc->fill([
                'risk_score_aset' => $riskScoreAset,
                'exposure' => $exposure,
                'skor_risiko_change' => $skorRisikoChange,
                'level_dampak' => $levelDampak,
                'jenis_perubahan' => $jenisPerubahan,
            ]);

            // Update asset status to maintenance in arise database
            $this->updateAssetStatusToMaintenance($asetList);

            // If Standard: auto-approve and try autoscheduling
            if ($jenisPerubahan === 'Standard') {
                DB::transaction(function () use ($rfc) {
                    // set approved status
                    $rfc->status = 'approved_final';
                    $rfc->approved_by_opd = 'Y';
                    $rfc->waktu_disetujui = now();
                    $rfc->save();

                    // attempt to auto-schedule: find next available 1-day slot (00:00 - 23:59:59)
                    $startCandidate = Carbon::now()->startOfDay();
                    // start searching from next day
                    $startCandidate->addDay();
                    $found = false;
                    $maxDays = 30;

                    // resolve numeric dijadwalkan_oleh for RFC (keep pattern used elsewhere)
                    $userId = Auth::id();
                    if (! $userId) {
                        $userId = $rfc->dibuat_oleh ?? null;
                    }
                    if ($userId && ! User::where('id', $userId)->exists()) {
                        $userId = null;
                    }

                    // display string
                    $authUser = Auth::user();
                    if ($authUser) {
                        $scheduledBy = $authUser->name ?? $authUser->email ?? (string) $authUser->id;
                    } else {
                        $scheduledBy = optional($rfc->pembuat)->name ?? optional($rfc->pembuat)->email ?? ($rfc->dibuat_oleh ? (string) $rfc->dibuat_oleh : null);
                    }

                    for ($i = 0; $i < $maxDays; $i++) {
                        $s = $startCandidate->copy()->addDays($i)->format('Y-m-d') . ' 00:00:00';
                        $e = $startCandidate->copy()->addDays($i)->format('Y-m-d') . ' 23:59:59';

                        $overlap = ChangeCalendarEvent::where('jadwal_mulai', '<', $e)
                            ->where('jadwal_selesai', '>', $s)
                            ->exists();

                        if (! $overlap) {
                            // create calendar event for that day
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

                            // update RFC as scheduled
                            $rfc->status = 'scheduled';
                            $rfc->jadwal_mulai = $s;
                            $rfc->jadwal_selesai = $e;
                            $rfc->dijadwalkan_oleh = $userId;
                            $rfc->save();

                            $found = true;
                            break;
                        }
                    }

                    // if not found, we leave RFC as approved_final (already saved)
                    // and return control to caller with message.
                });

                // After transaction, inspect status to determine message
                if ($rfc->status === 'scheduled') {
                    return redirect()->route('change_managements.show', $rfc->id)
                        ->with('success', 'RFC otomatis disetujui dan dijadwalkan.');
                }

                return redirect()->route('change_managements.show', $rfc->id)
                    ->with('success', 'RFC otomatis disetujui (Standard). Penjadwalan otomatis gagal (konflik), silakan jadwalkan manual.');
            }

            // Non-standard: set to in_review
            $rfc->status = 'in_review';
            $rfc->save();



            return redirect()->route('change_managements.show', $rfc->id)
                ->with('success', 'Perhitungan risiko berhasil. RFC kini berstatus IN REVIEW.');
        } catch (\Throwable $e) {
            // Log error if needed and return with flash
            Log::error('Error processing RFC: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memproses RFC.');
        }
    }

    /**
     * Approve RFC (web): only allowed when status is 'in_review'.
     */
    public function setujui($id)
    {
        // Replace single-step approval with the multi-stage approval flow
        // handled by prosesApprovalBerjenjang. This web variant accepts a
        // Request because some flows (Major/Emergency) require a rollback_plan
        // when approved by Admin OPD.
        return redirect()->route('change_managements.index');
    }

    /**
     * Process hierarchical approvals (web).
     * Mirrors the logic in ChangeManagementDraftController::prosesApprovalBerjenjang
     * and adapts to web redirects and flash messages.
     */
    public function prosesApprovalBerjenjang(Request $request, $id)
    {
        $rfc = ChangeManagement::findOrFail($id);

        // Determine user role (fallback to 'admin dinas' for backward compatibility)
        $role = Auth::user()->role ?? 'admin dinas';

        if (! in_array($rfc->status, ['in_review', 'approved_internal'])) {
            return redirect()->back()->with('error', 'RFC tidak dapat diproses pada status ini.');
        }

        $jenis = $rfc->jenis_perubahan;

        try {
            switch ($jenis) {
                case 'Standard':
                    // Standard changes are verified automatically and mark both approvals
                    $rfc->update([
                        'status' => 'approved_final',
                        'approved_by_opd' => 'Y',
                        // 'approved_by_diskominfo' => 'Y',
                        'waktu_disetujui' => now(),
                    ]);
                    $pesan = 'RFC Standard diverifikasi otomatis.';
                    break;

                case 'Minor':
                    if ($role === 'admin dinas') {
                        // Optional rollback details for Minor
                        $rollback = $request->input('rollback_plan');
                        $titikPemulihan = $request->input('titik_pemulihan');
                        $durasiEstimasi = $request->input('durasi_estimasi');
                        $pic = $request->input('pic_pelaksana');

                        if ($rollback || $titikPemulihan || $durasiEstimasi || $pic) {
                            $picName = $pic;
                            if (! empty($picName) && ! User::whereHas('role', function ($q) {
                                $q->where('name', 'diskominfo');
                            })->where('name', $picName)->exists()) {
                                $picName = null;
                            }

                            RollbackPlan::updateOrCreate([
                                'change_management_id' => $rfc->id,
                            ], [
                                'deskripsi' => $rollback,
                                'titik_pemulihan' => $titikPemulihan,
                                'durasi_estimasi' => $durasiEstimasi,
                                'pic_pelaksana_name' => $picName,
                            ]);
                        }

                        $rfc->update([
                            'status' => 'approved_internal',
                            'approved_by_opd' => 'Y',
                        ]);
                        $pesan = 'RFC Minor disetujui internal oleh Admin OPD. Menunggu approval Diskominfo.';
                    } elseif ($role === 'diskominfo') {
                        $rfc->update([
                            'status' => 'approved_final',
                            'approved_by_diskominfo' => 'Y',
                            'waktu_disetujui' => now(),
                        ]);
                        $pesan = 'RFC Minor disetujui final oleh Diskominfo.';
                    } else {
                        $pesan = 'Peran pengguna tidak dikenali.';
                    }
                    break;

                case 'Major':
                    if ($role === 'admin dinas') {
                        // admin dinas must provide rollback_plan
                        $request->validate([
                            'rollback_plan' => 'required|string|min:10',
                            'rencana_implementasi' => 'required|string|min:10',
                        ]);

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

                        RollbackPlan::updateOrCreate([
                            'change_management_id' => $rfc->id,
                        ], [
                            'deskripsi' => $rollback,
                            'titik_pemulihan' => $titikPemulihan,
                            'durasi_estimasi' => $durasiEstimasi,
                            'pic_pelaksana_name' => $picName,
                        ]);

                        // Save rencana implementasi to RFC and mark as approved_internal
                        $rfc->update([
                            'approved_by_opd' => 'Y',
                            'status' => 'approved_internal',
                            'rencana_implementasi' => $request->input('rencana_implementasi'),
                        ]);
                        $pesan = 'RFC Major disetujui oleh Admin OPD dan menunggu approval Diskominfo.';
                    } elseif ($role === 'diskominfo') {
                        // Diskominfo final approval — for Major allow optional mitigation input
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
                                    Log::warning('Failed to store mitigation attachment: ' . $e->getMessage());
                                    $lampiranPath = null;
                                }
                            }

                            $mit = Mitigation::create([
                                'deskripsi' => $validated['mitigasi_deskripsi'] ?? null,
                                'penanggung_jawab' => $validated['penanggung_jawab'] ?? null,
                                'durasi_estimasi' => $validated['mitigasi_durasi_estimasi'] ?? null,
                                'lampiran' => $lampiranPath,
                            ]);

                            $rfc->update([
                                'status' => 'approved_final',
                                'approved_by_diskominfo' => 'Y',
                                'waktu_disetujui' => now(),
                                'mitigasi_id' => $mit->id,
                            ]);
                        } else {
                            $rfc->update([
                                'status' => 'approved_final',
                                'approved_by_diskominfo' => 'Y',
                                'waktu_disetujui' => now(),
                            ]);
                        }
                        $pesan = 'RFC Major disetujui final oleh Diskominfo. Lanjutkan ke penjadwalan.';
                    } else {
                        $pesan = 'Peran pengguna tidak dikenali.';
                    }
                    break;

                case 'Emergency':
                    if ($role === 'admin dinas') {
                        $request->validate([
                            'rollback_plan' => 'required|string|min:10',
                            'rencana_implementasi' => 'required|string|min:10',
                        ]);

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

                        RollbackPlan::updateOrCreate([
                            'change_management_id' => $rfc->id,
                        ], [
                            'deskripsi' => $rollback,
                            'titik_pemulihan' => $titikPemulihan,
                            'durasi_estimasi' => $durasiEstimasi,
                            'pic_pelaksana_name' => $picName,
                        ]);

                        // Save rencana implementasi to RFC and mark as approved_internal
                        $rfc->update([
                            'approved_by_opd' => 'Y',
                            'status' => 'approved_internal',
                            'rencana_implementasi' => $request->input('rencana_implementasi'),
                        ]);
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
                                    Log::warning('Failed to store mitigation attachment: ' . $e->getMessage());
                                    $lampiranPath = null;
                                }
                            }

                            $mit = Mitigation::create([
                                'deskripsi' => $validated['mitigasi_deskripsi'] ?? null,
                                'penanggung_jawab' => $validated['penanggung_jawab'] ?? null,
                                'durasi_estimasi' => $validated['mitigasi_durasi_estimasi'] ?? null,
                                'lampiran' => $lampiranPath,
                            ]);

                            $rfc->update([
                                'status' => 'approved_final',
                                'approved_by_diskominfo' => 'Y',
                                'waktu_disetujui' => now(),
                                'mitigasi_id' => $mit->id,
                            ]);
                        } else {
                            $rfc->update([
                                'status' => 'approved_final',
                                'approved_by_diskominfo' => 'Y',
                                'waktu_disetujui' => now(),
                            ]);
                        }
                        $pesan = 'RFC Emergency disetujui oleh Diskominfo. Lanjut langsung ke penjadwalan.';
                    } else {
                        $pesan = 'Peran pengguna tidak dikenali.';
                    }
                    break;

                default:
                    $pesan = 'Jenis perubahan tidak valid.';
            }

            return redirect()->route('change_managements.show', $rfc->id)
                ->with('success', $pesan);
        } catch (\Throwable $e) {
            Log::error('Error in hierarchical approval: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat memproses approval.');
        }
    }

    /**
     * Reject RFC (web): accepts alasan_penolakan. Allowed when status is 'submitted' or 'in_review'.
     */
    public function tolak(Request $request, $id)
    {
        $rfc = ChangeManagement::findOrFail($id);

        if (! in_array($rfc->status, ['in_review', 'submitted', 'approved_internal'])) {
            return redirect()->back()->with('error', 'RFC hanya bisa ditolak jika statusnya SUBMITTED atau IN REVIEW.');
        }

        $data = $request->validate([
            'alasan_penolakan' => 'required|string|min:5',
        ]);

        try {
            $rfc->update([
                'status' => 'rejected',
                'alasan_penolakan' => $data['alasan_penolakan'] ?? null,
                'is_closed' => 'Y',
                'updated_at' => now(),
            ]);

            return redirect()->route('change_managements.show', $rfc->id)
                ->with('success', 'RFC telah ditolak.');
        } catch (\Throwable $e) {
            Log::error('Error rejecting RFC: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menolak RFC.');
        }
    }

    /**
     * Penjadwalan RFC (web): hanya boleh dilakukan ketika RFC sudah VERIFIED / approved_final / approved_emergency
     * dan oleh peran admin dinas. Form menerima jadwal_mulai & jadwal_selesai (date).
     */
    public function jadwalkan(Request $request, $id)
    {
        $rfc = ChangeManagement::findOrFail($id);
        // If RFC is not in a schedulable status, reject
        if (! in_array($rfc->status, ['verified', 'approved_final', 'approved_emergency'])) {
            return redirect()->back()->with('error', 'RFC belum siap dijadwalkan.');
        }
        // enforce that only Diskominfo can perform scheduling
        $role = Auth::user()->role ?? null;
        if ($role !== 'diskominfo') {
            return redirect()->back()->with('error', 'Hanya Diskominfo yang dapat melakukan penjadwalan.');
        }

        // If this is an Emergency RFC we schedule it immediately for today
        // without requiring the request to provide dates and without checking
        // for same-day conflicts (Emergency must be handled immediately).
        if ($rfc->jenis_perubahan === 'Emergency') {
            $start = Carbon::now()->toDateTimeString();
            // schedule until end of day
            $end = Carbon::now()->endOfDay()->toDateTimeString();
        } else {
            // Non-emergency: validate provided dates and perform overlap checks
            $data = $request->validate([
                'jadwal_mulai' => 'required|date',
                'jadwal_selesai' => 'required|date|after_or_equal:jadwal_mulai',
            ]);

            $start = $data['jadwal_mulai'];
            $end = $data['jadwal_selesai'];

            // First: date-level overlap check — disallow any event that shares any calendar
            // date with an existing event. This prevents two RFCs on the same day even if
            // their times don't overlap.
            try {
                $startDate = Carbon::parse($start)->format('Y-m-d');
                $endDate = Carbon::parse($end)->format('Y-m-d');

                $dateOverlap = ChangeCalendarEvent::whereDate('jadwal_mulai', '<=', $endDate)
                    ->whereDate('jadwal_selesai', '>=', $startDate)
                    ->exists();

                if ($dateOverlap) {
                    return redirect()->back()->with('error', 'Tanggal yang dipilih bertabrakan dengan kegiatan lain pada kalender. Pastikan tidak ada kegiatan lain pada tanggal yang sama.');
                }
            } catch (\Throwable $e) {
                // If date parsing fails, fall back to the original datetime overlap check below
                Log::warning('Date overlap check failed: ' . $e->getMessage());
            }

            // Fallback: strict datetime overlap check to prevent partial overlaps
            $overlap = ChangeCalendarEvent::where('jadwal_mulai', '<', $end)
                ->where('jadwal_selesai', '>', $start)
                ->exists();

            if ($overlap) {
                return redirect()->back()->with('error', 'Waktu yang dipilih bertabrakan dengan jadwal lain pada kalender.');
            }
        }

        // Ensure one calendar entry per RFC
        $existing = ChangeCalendarEvent::where('change_management_id', $rfc->id)->first();
        if ($existing) {
            return redirect()->back()->with('error', 'RFC ini sudah memiliki jadwal di kalender.');
        }

        try {
            DB::transaction(function () use ($rfc, $start, $end) {
                // numeric user id used for RFC record
                $userId = Auth::id();
                if (! $userId) {
                    $userId = $rfc->dibuat_oleh ?? null;
                }
                if ($userId && ! User::where('id', $userId)->exists()) {
                    $userId = null;
                }

                // display string for calendar event
                $authUser = Auth::user();
                if ($authUser) {
                    $scheduledBy = $authUser->name ?? $authUser->email ?? (string) $authUser->id;
                } else {
                    $scheduledBy = optional($rfc->pembuat)->name ?? optional($rfc->pembuat)->email ?? ($rfc->dibuat_oleh ? (string) $rfc->dibuat_oleh : null);
                }

                // create calendar event (store display string)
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

                // update RFC (keep numeric user id)
                $rfc->update([
                    'status' => 'scheduled',
                    'jadwal_mulai' => $start,
                    'jadwal_selesai' => $end,
                    'dijadwalkan_oleh' => $userId,
                ]);
            });

            return redirect()->route('change_managements.show', $rfc->id)
                ->with('success', 'Jadwal implementasi berhasil disimpan dan ditambahkan ke kalender.');
        } catch (\Throwable $e) {
            Log::error('Error scheduling RFC: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan jadwal.' . $e->getMessage());
        }
    }

    /**
     * Store Post Implementation Review (web).
     */
    public function storePostImplementationReview(Request $request, $id)
    {
        $rfc = ChangeManagement::findOrFail($id);

        if ($rfc->status !== 'post_implementation_review') {
            return redirect()->back()->with('error', 'RFC tidak dalam status Post-Implementation Review.');
        }

        // Only allow Diskominfo to submit PIR (adjust as needed)
        $role = Auth::user()->role ?? null;
        if ($role !== 'diskominfo') {
            return redirect()->back()->with('error', 'Hanya Diskominfo yang dapat melakukan Post-Implementation Review.');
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

                // link PIR to RFC if using post_implementation_review_id on change_managements
                $rfc->post_implementation_review_id = $pir->id;
                $rfc->status = 'completed';
                $rfc->is_closed = 'Y';
                $rfc->save();
            });

            return redirect()->route('change_managements.show', $rfc->id)
                ->with('success', 'Post-Implementation Review berhasil disimpan dan RFC ditutup.');
        } catch (\Throwable $e) {
            Log::error('Error saving PIR: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan PIR.');
        }
    }

    /**
     * Helper: tentukan exposure berdasarkan jumlah relasi CI
     */
    private function tentukanExposure($ciRelation)
    {
        if ($ciRelation == 0) return 1; // Rendah
        elseif ($ciRelation == 1) return 2; // Sedang
        elseif ($ciRelation <= 3) return 3; // Tinggi
        else return 4; // Sangat Tinggi
    }

    /**
     * Helper: update asset status to maintenance in arise database
     */
    private function updateAssetStatusToMaintenance($asetList)
    {
        if (empty($asetList) || !is_array($asetList)) {
            return;
        }

        try {
            // Connect to arise database and update asset status
            DB::connection('arise')
                ->table('assets')
                ->whereIn('id', $asetList)
                ->update([
                    'status' => 'pemeliharaan',
                    'updated_at' => now()
                ]);

            Log::info('Updated asset status to maintenance for asset IDs: ' . implode(', ', $asetList));
        } catch (\Throwable $e) {
            Log::error('Error updating asset status to maintenance: ' . $e->getMessage());
            // Don't throw exception to avoid breaking the main RFC process
        }
    }
}
