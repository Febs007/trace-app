@extends('layouts.app')

@section('title', 'Detail RFC - Change Management')

@section('content')
    <div class="section">
        <div class="section-header">
            <h1>Detail RFC</h1>
        </div>
        <div class="section-body">
            <div class="card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h3 class="mb-0">{{ $rfc->nomor_rfc }} <small class="text-muted">·
                                    {{ $rfc->judul_perubahan }}</small></h3>
                            <p class="mb-0 text-muted">Kategori: <strong>{{ $rfc->kategori_aset }}</strong></p>
                        </div>
                        <div class="text-right">
                            @php
                                $status = $rfc->status_label ?? $rfc->status;
                            @endphp
                            <span class="badge badge-primary"
                                style="font-size:1rem; padding:0.6rem 0.9rem;">{{ $status }}</span>
                        </div>
                    </div>

                    {{-- Flash messages (success / error) --}}
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <strong>Sukses!</strong> {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    <div class="row">
                        <div class="col-md-8">
                            <div class="card mb-3">
                                <div class="card-body">
                                    <h5 class="card-title">Ringkasan Aset</h5>
                                    @if ($rfc->asset_detail)
                                        <dl class="row mb-0">
                                            <dt class="col-4 text-muted">Nama:</dt>
                                            <dd class="col-8"><strong>{{ $rfc->asset_detail['nama'] ?? '-' }}</strong></dd>

                                            <dt class="col-4 text-muted">Kode BMD:</dt>
                                            <dd class="col-8">{{ $rfc->asset_detail['kode_bmd'] ?? '-' }}</dd>

                                            <dt class="col-4 text-muted">No. Seri:</dt>
                                            <dd class="col-8">{{ $rfc->asset_detail['nomor_seri'] ?? '-' }}</dd>

                                            <dt class="col-4 text-muted">Kategori:</dt>
                                            <dd class="col-8">{{ $rfc->asset_detail['kategori'] ?? '-' }}</dd>

                                            <dt class="col-4 text-muted">Jenis:</dt>
                                            <dd class="col-8">{{ $rfc->asset_detail['jenis_asset'] ?? '-' }}</dd>

                                            <dt class="col-4 text-muted">Status:</dt>
                                            <dd class="col-8">{{ $rfc->asset_detail['status'] ?? '-' }}</dd>
                                        </dl>
                                    @else
                                        <p class="text-muted mb-0"><em>Tidak ditemukan di Arise</em></p>
                                    @endif
                                </div>
                            </div>

                            <div class="card mb-3">
                                <div class="card-body">
                                    <h5 class="card-title">Deskripsi & Alasan</h5>
                                    <p><strong>Deskripsi Aset</strong><br>{{ $rfc->deskripsi_aset ?? '-' }}</p>
                                    <p><strong>Alasan Perubahan</strong><br>{{ $rfc->alasan_perubahan ?? '-' }}</p>
                                    <p><strong>Dampak Perubahan</strong><br>{{ $rfc->dampak_perubahan ?? '-' }}</p>
                                    <p><strong>Dampak Jika Tidak</strong><br>{{ $rfc->dampak_jika_tidak ?? '-' }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="card mb-3">
                                <div class="card-body">
                                    <h6 class="text-muted">Pemohon</h6>
                                    <dl class="row mb-0">
                                        <dt class="col-4 text-muted">Nama:</dt>
                                        <dd class="col-8"><strong>{{ $rfc->nama_pemohon ?? '-' }}</strong></dd>

                                        <dt class="col-4 text-muted">NIP:</dt>
                                        <dd class="col-8">{{ $rfc->nip_pemohon ?? '-' }}</dd>

                                        <dt class="col-4 text-muted">OPD:</dt>
                                        <dd class="col-8">{{ $rfc->opd_pemohon ?? '-' }}</dd>

                                        <dt class="col-4 text-muted">No. HP:</dt>
                                        <dd class="col-8">{{ $rfc->no_hp_pemohon ?? '-' }}</dd>

                                        <dt class="col-4 text-muted">Diajukan Oleh:</dt>
                                        <dd class="col-8">{{ $rfc->pembuat?->name ?? $rfc->dibuat_oleh }}</dd>

                                        <dt class="col-4 text-muted">Waktu Diajukan:</dt>
                                        <dd class="col-8 text-muted">@php $wd = $rfc->waktu_diajukan; @endphp
                                            {{ $wd ? \Illuminate\Support\Carbon::parse($wd)->format('Y-m-d H:i') : '-' }}
                                        </dd>
                                    </dl>
                                </div>
                            </div>

                            <div class="card mb-3">
                                <div class="card-body">
                                    <h6 class="text-muted">Jadwal & Estimasi</h6>
                                    @php
                                        $jm = $rfc->jadwal_mulai;
                                        $js = $rfc->jadwal_selesai;
                                    @endphp
                                    <dl class="row mb-0">
                                        <dt class="col-5 text-muted">Jadwal Mulai:</dt>
                                        <dd class="col-7">
                                            {{ $jm ? \Illuminate\Support\Carbon::parse($jm)->format('Y-m-d H:i') : '-' }}
                                        </dd>

                                        <dt class="col-5 text-muted">Jadwal Selesai:</dt>
                                        <dd class="col-7">
                                            {{ $js ? \Illuminate\Support\Carbon::parse($js)->format('Y-m-d H:i') : '-' }}
                                        </dd>

                                        <dt class="col-5 text-muted">Biaya Estimasi:</dt>
                                        <dd class="col-7"><strong>Rp
                                                {{ number_format($rfc->biaya_estimasi ?? 0, 2, ',', '.') }}</strong></dd>
                                    </dl>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="card-title">Aset Terdampak</h6>
                                    @php
                                        $asetList = $rfc->aset_terdampak;
                                        // If value is a JSON string (from seeder), try to decode it
                                        if (is_string($asetList)) {
                                            $decoded = json_decode($asetList, true);
                                            if (json_last_error() === JSON_ERROR_NONE) {
                                                $asetList = $decoded;
                                            }
                                        }
                                    @endphp

                                    @if (is_array($asetList) && count($asetList))
                                        @foreach ($asetList as $item)
                                            <span class="badge badge-light mr-1 mb-1">{{ $item }}</span>
                                        @endforeach
                                    @else
                                        <p class="text-muted mb-0">-</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Action column: tampilkan tombol 'Proses RFC Sekarang' jika status submitted --}}

                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="card-title">Risk & Implementation</h6>
                                    <p class="mb-1">Skor Risiko: <strong>{{ $rfc->skor_risiko_change ?? '-' }}</strong>
                                    </p>
                                    <p class="mb-1">Level Dampak: <strong>{{ $rfc->level_dampak ?? '-' }}</strong></p>
                                    <p class="mb-0">Jenis Perubahan: <strong>{{ $rfc->jenis_perubahan ?? '-' }}</strong>
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-body d-flex flex-column justify-content-between">
                                    <div>
                                        <h6 class="card-title">Aksi</h6>
                                        @php
                                            $role = Auth::user()->role ?? null;
                                            $jenis = $rfc->jenis_perubahan ?? null;
                                        @endphp
                                        @if ($rfc->status === 'submitted')
                                            <p class="text-muted">Tombol ini akan menghitung exposure &amp; risiko dan
                                                mengubah
                                                status RFC menjadi <strong>IN REVIEW</strong>. Proses ini otomatis
                                                menghitung skor risiko berdasarkan data CMDB.</p>
                                            <p class="text-muted mb-0"><strong>Catatan:</strong> Jika saat proses sistem
                                                menetapkan jenis perubahan sebagai <strong>Standard</strong>, RFC akan
                                                otomatis disetujui dan sistem akan mencoba melakukan penjadwalan
                                                otomatis. Jika penjadwalan otomatis gagal karena konflik pada
                                                kalender, RFC tetap disetujui dan perlu dijadwalkan manual oleh
                                                <strong>admin dinas</strong>.
                                            </p>
                                        @elseif ($rfc->status === 'in_review')
                                            @if ($role === 'admin dinas')
                                                @if ($jenis === 'Standard')
                                                    <p class="text-muted">RFC saat ini <strong>IN REVIEW</strong>.
                                                        Sebagai <strong>admin dinas</strong>, Anda dapat menandai RFC
                                                        ini sebagai <strong>VERIFIED</strong> (tidak memerlukan
                                                        approval final dari Diskominfo untuk perubahan Standard).</p>
                                                @elseif ($jenis === 'Minor')
                                                    <p class="text-muted">RFC saat ini <strong>IN REVIEW</strong>.
                                                        Sebagai <strong>admin dinas</strong>, Anda dapat melakukan
                                                        approval internal untuk RFC ini. Setelah itu, Diskominfo akan
                                                        melakukan approval final.</p>
                                                @else
                                                    <p class="text-muted">RFC saat ini <strong>IN REVIEW</strong>.
                                                        Sebagai <strong>admin dinas</strong>, Anda dapat melakukan
                                                        approval internal untuk RFC ini. Untuk perubahan
                                                        <em>Major</em> atau <em>Emergency</em> Anda diwajibkan
                                                        mencantumkan ringkasan <strong>rollback plan</strong> saat
                                                        melakukan approval.
                                                    </p>
                                                @endif
                                            @elseif ($role === 'diskominfo')
                                                <p class="text-muted">RFC saat ini <strong>IN REVIEW</strong>.
                                                    Menunggu approval internal dari OPD (admin dinas). Setelah OPD
                                                    menyetujui (untuk Minor/Major/Emergency), Anda (diskominfo)
                                                    dapat melakukan approval final atau menandai sebagai
                                                    emergency sesuai kebutuhan.</p>
                                            @else
                                                <p class="text-muted">RFC saat ini <strong>IN REVIEW</strong>.
                                                    Tidak ada aksi approval yang tersedia untuk peran Anda
                                                    (<strong>{{ $role ?? '–' }}</strong>). Jika perlu, hubungi OPD
                                                    atau Diskominfo untuk tindak lanjut.</p>
                                            @endif
                                        @elseif ($rfc->status === 'approved_internal')
                                            @if ($role === 'diskominfo')
                                                <p class="text-muted">RFC telah mendapatkan approval internal dari
                                                    OPD. Sebagai <strong>diskominfo</strong>, Anda dapat melakukan
                                                    approval final (atau menandai sebagai emergency jika diperlukan).</p>
                                            @elseif ($role === 'admin dinas')
                                                <p class="text-muted">Anda (admin dinas) telah menyetujui RFC secara
                                                    internal. Menunggu approval final dari Diskominfo.</p>
                                            @else
                                                <p class="text-muted">RFC telah melewati approval internal. Tidak ada
                                                    aksi yang tersedia untuk peran Anda.</p>
                                            @endif
                                        @elseif ($rfc->status === 'approved_final' || $rfc->status === 'approved_internal' || $rfc->status === 'approved_emergency')
                                            <div class="d-flex align-items-center">
                                                <p class="text-muted mb-0">RFC telah <strong>disetujui</strong>. Silakan
                                                    lanjutkan ke penjadwalan pelaksanaan.</p>
                                            </div>
                                        @elseif ($rfc->status === 'rejected')
                                            <p class=" h5 font-weight-bold mb-2">RFC INI<strong class="text-danger"> TELAH
                                                    DITOLAK</strong></p>
                                            <p class="mb-1"><small class="text-danger font-weight-bold">Alasan
                                                    penolakan</small></p>
                                            <div class="alert alert-danger py-3" role="alert"
                                                style="font-size:1.05rem; font-weight:600;">
                                                {{ $rfc->alasan_penolakan ?? '-' }}
                                            </div>
                                        @elseif ($rfc->status === 'scheduled')
                                            <p class="text-muted">RFC telah dijadwalkan. Jadwal:
                                                <strong>{{ $rfc->jadwal_mulai ? \Illuminate\Support\Carbon::parse($rfc->jadwal_mulai)->format('Y-m-d H:i') : '-' }}
                                                    sampai
                                                    {{ $rfc->jadwal_selesai ? \Illuminate\Support\Carbon::parse($rfc->jadwal_selesai)->format('Y-m-d H:i') : '-' }}</strong>.
                                            </p>
                                        @elseif (in_array($rfc->status, ['implementing', 'implemented']))
                                            <p class="text-muted">RFC sedang dalam proses implementasi. Waktu mulai
                                                pelaksanaan:
                                                <strong>{{ $rfc->waktu_mulai_pelaksanaan ? \Illuminate\Support\Carbon::parse($rfc->waktu_mulai_pelaksanaan)->format('Y-m-d H:i') : '-' }}</strong>.
                                            </p>
                                        @elseif ($rfc->status === 'completed')
                                            <p class="text-muted">RFC telah selesai dan ditandai
                                                <strong>COMPLETED</strong>. Waktu selesai:
                                                <strong>{{ $rfc->waktu_selesai ? \Illuminate\Support\Carbon::parse($rfc->waktu_selesai)->format('Y-m-d H:i') : '-' }}</strong>.
                                            </p>
                                        @elseif ($rfc->status === 'failed')
                                            <p class="text-muted">Implementasi RFC dinyatakan <strong>FAILED</strong>.
                                                Silakan cek catatan pelaksanaan untuk detail.</p>
                                        @elseif ($rfc->status === 'closed')
                                            <p class="text-muted">RFC sudah ditutup (<strong>CLOSED</strong>).</p>
                                        @else
                                            <p class="text-muted">Tidak ada aksi tersedia untuk status saat ini.</p>
                                        @endif
                                    </div>

                                    {{-- Inline extra details: Rencana Rollback, Mitigasi, Rencana Implementasi, Post-Implementation Review --}}
                                    @php
                                        $rb = $rfc->rollbackPlan;
                                        $hasRollback = false;
                                        if ($rb) {
                                            $hasRollback =
                                                trim($rb->deskripsi ?? '') !== '' ||
                                                trim($rb->titik_pemulihan ?? '') !== '' ||
                                                trim($rb->durasi_estimasi ?? '') !== '' ||
                                                trim($rb->pic_pelaksana_name ?? '') !== '';
                                        }

                                        $mit = $rfc->mitigasi;
                                        $hasMitigasi = false;
                                        if ($mit) {
                                            $hasMitigasi =
                                                trim($mit->deskripsi ?? '') !== '' ||
                                                trim($mit->penanggung_jawab ?? '') !== '' ||
                                                trim($mit->durasi_estimasi ?? '') !== '' ||
                                                trim($mit->lampiran ?? '') !== '';
                                        }

                                        $hasRencana = trim($rfc->rencana_implementasi ?? '') !== '';

                                        $pir = $rfc->postImplementationReview;
                                        $hasPIR = false;
                                        if ($pir) {
                                            $hasPIR =
                                                trim($pir->status ?? '') !== '' ||
                                                trim($pir->deskripsi_perubahan ?? '') !== '' ||
                                                trim($pir->catatan ?? '') !== '' ||
                                                trim($pir->catatan_rollback ?? '') !== '' ||
                                                trim($pir->rekomendasi ?? '') !== '';
                                        }
                                    @endphp

                                    @if ($hasRollback)
                                        <div class="card mb-2">
                                            <div class="card-body py-2">
                                                <h6 class="mb-1">Rencana Rollback</h6>
                                                @if (trim($rb->deskripsi ?? '') !== '')
                                                    <p class="mb-1"><strong>Ringkasan:</strong></p>
                                                    <p class="text-muted mb-1">{{ $rb->deskripsi }}</p>
                                                @endif
                                                <dl class="row mb-0 small">
                                                    @if (trim($rb->titik_pemulihan ?? '') !== '')
                                                        <dt class="col-4 text-muted">Titik Pemulihan</dt>
                                                        <dd class="col-8">{{ $rb->titik_pemulihan }}</dd>
                                                    @endif

                                                    @if (trim($rb->durasi_estimasi ?? '') !== '')
                                                        <dt class="col-4 text-muted">Durasi Estimasi</dt>
                                                        <dd class="col-8">{{ $rb->durasi_estimasi }}</dd>
                                                    @endif

                                                    @if (trim($rb->pic_pelaksana_name ?? '') !== '')
                                                        <dt class="col-4 text-muted">PIC Rollback</dt>
                                                        <dd class="col-8">{{ $rb->pic_pelaksana_name }}</dd>
                                                    @endif
                                                </dl>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($hasMitigasi)
                                        <div class="card mb-2">
                                            <div class="card-body py-2">
                                                <h6 class="mb-1">Mitigasi Tambahan</h6>
                                                @if (trim($mit->deskripsi ?? '') !== '')
                                                    <p class="mb-1"><strong>Deskripsi:</strong></p>
                                                    <p class="text-muted mb-1">{{ $mit->deskripsi }}</p>
                                                @endif
                                                <dl class="row mb-0 small">
                                                    @if (trim($mit->penanggung_jawab ?? '') !== '')
                                                        <dt class="col-4 text-muted">Penanggung Jawab</dt>
                                                        <dd class="col-8">{{ $mit->penanggung_jawab }}</dd>
                                                    @endif

                                                    @if (trim($mit->durasi_estimasi ?? '') !== '')
                                                        <dt class="col-4 text-muted">Durasi Estimasi</dt>
                                                        <dd class="col-8">{{ $mit->durasi_estimasi }}</dd>
                                                    @endif

                                                    @if (!empty($mit->lampiran))
                                                        <dt class="col-4 text-muted">Lampiran</dt>
                                                        <dd class="col-8">
                                                            <a href="{{ \Illuminate\Support\Facades\Storage::url($mit->lampiran) }}"
                                                                target="_blank">Download Lampiran</a>
                                                        </dd>
                                                    @endif
                                                </dl>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($hasRencana)
                                        <div class="card mb-2">
                                            <div class="card-body py-2">
                                                <h6 class="mb-1">Rencana Implementasi</h6>
                                                <p class="text-muted small mb-0">{{ $rfc->rencana_implementasi }}</p>
                                            </div>
                                        </div>
                                    @endif

                                    @if ($hasPIR)
                                        <div class="card mb-2">
                                            <div class="card-body py-2">
                                                <h6 class="mb-1">Post-Implementation Review</h6>
                                                @if (trim($pir->status ?? '') !== '')
                                                    <p class="mb-1"><strong>Status:</strong> {{ $pir->status }}</p>
                                                @endif
                                                @if (trim($pir->waktu_implementasi ?? '') !== '')
                                                    <p class="mb-1"><strong>Waktu Implementasi:</strong>
                                                        {{ $pir->waktu_implementasi }}</p>
                                                @endif
                                                @if (trim($pir->deskripsi_perubahan ?? '') !== '')
                                                    <p class="mb-1"><strong>Deskripsi Perubahan:</strong></p>
                                                    <p class="text-muted small mb-1">{{ $pir->deskripsi_perubahan }}</p>
                                                @endif
                                                @if (trim($pir->catatan ?? '') !== '')
                                                    <p class="mb-1"><strong>Catatan Pelaksanaan:</strong></p>
                                                    <p class="text-muted small mb-1">{{ $pir->catatan }}</p>
                                                @endif
                                                @if (trim($pir->catatan_rollback ?? '') !== '')
                                                    <p class="mb-1"><strong>Catatan Rollback:</strong></p>
                                                    <p class="text-muted small mb-1">{{ $pir->catatan_rollback }}</p>
                                                @elseif($rb && trim($rb->deskripsi ?? '') !== '')
                                                    <p class="mb-1"><strong>Catatan Rollback:</strong></p>
                                                    <p class="text-muted small mb-1">{{ $rb->deskripsi }}</p>
                                                @endif
                                                @if (trim($pir->rekomendasi ?? '') !== '')
                                                    <p class="mb-1"><strong>Rekomendasi:</strong></p>
                                                    <p class="text-muted small mb-0">{{ $pir->rekomendasi }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    @endif

                                    @if ($rfc->status === 'submitted')
                                        {{-- Trigger modal instead of inline confirm --}}
                                        @if ($role === 'admin dinas')
                                            <button type="button" class="btn btn-warning btn-block" data-toggle="modal"
                                                data-target="#prosesRfcModal">
                                                Proses RFC Sekarang
                                            </button>
                                        @else
                                            <p class="text-muted small mb-0">Hanya <strong>admin dinas</strong> yang dapat
                                                memproses RFC ini ke tahap <strong>IN REVIEW</strong>. Jika Anda adalah
                                                pemohon atau pihak lain, silakan hubungi admin OPD.</p>
                                        @endif
                                    @elseif (in_array($rfc->status, ['in_review', 'approved_internal']))
                                        <div class="d-flex">
                                            {{-- Approve button: show only when role is allowed for the current status --}}
                                            @if (
                                                $rfc->status === 'in_review' &&
                                                    $role === 'admin dinas' &&
                                                    in_array($jenis, ['Standard', 'Minor', 'Major', 'Emergency']))
                                                <button type="button" class="btn btn-success mr-2 flex-fill"
                                                    data-toggle="modal" data-target="#prosesApprovalModal">
                                                    @if ($rfc->jenis_perubahan === 'Emergency' && $role === 'admin dinas')
                                                        Pending Temporary Approval
                                                    @else
                                                        Proses Approval
                                                    @endif
                                                </button>
                                            @elseif ($rfc->status === 'approved_internal' && $role === 'diskominfo' && in_array($jenis, ['Minor', 'Major', 'Emergency']))
                                                <button type="button" class="btn btn-success mr-2 flex-fill"
                                                    data-toggle="modal" data-target="#prosesApprovalModal">Proses
                                                    Approval</button>
                                            @endif

                                            {{-- Reject button: show only when the current role can act at this status/type --}}
                                            @if (
                                                ($rfc->status === 'in_review' && $role === 'admin dinas') ||
                                                    ($rfc->status === 'approved_internal' && $role === 'diskominfo'))
                                                <button type="button" class="btn btn-danger flex-fill"
                                                    data-toggle="modal" data-target="#tolakModal">Tolak</button>
                                            @endif
                                        </div>
                                    @elseif (in_array($rfc->status, ['verified', 'approved_final', 'approved_emergency']))
                                        <div class="d-flex">
                                            @if ($role === 'diskominfo')
                                                @if ($rfc->jenis_perubahan === 'Emergency')
                                                    <form id="jadwalkanEmergencyForm" method="POST" class="w-100"
                                                        action="{{ route('change_managements.jadwalkan', $rfc->id) }}">
                                                        @csrf
                                                        <input type="hidden" name="jadwal_mulai" id="jadwal_mulai_input"
                                                            value="">
                                                        <input type="hidden" name="jadwal_selesai"
                                                            id="jadwal_selesai_input" value="">
                                                        <button type="submit"
                                                            class="btn btn-primary w-full mr-2 flex-fill"
                                                            id="jadwalkanNowBtn">Jadwalkan Sekarang</button>
                                                    </form>
                                                @else
                                                    <a href="{{ url('/change-calendar') }}"
                                                        class="btn btn-primary mr-2 flex-fill">Buka Change Calendar</a>
                                                @endif
                                            @else
                                                <p class="text-muted small mb-0">Menunggu penjadwalan oleh
                                                    <strong>Diskominfo</strong>.
                                                </p>
                                            @endif
                                        </div>
                                    @elseif ($rfc->status === 'post_implementation_review')
                                        <div class="d-flex">
                                            @if ($role === 'diskominfo')
                                                <button type="button" class="btn btn-primary mr-2 flex-fill"
                                                    data-toggle="modal" data-target="#postImplementationReviewModal">
                                                    Lakukan Post-Implementation Review
                                                </button>
                                            @else
                                                <p class="text-muted small mb-0">Menunggu tindakan Post-Implementation
                                                    Review oleh <strong>Diskominfo</strong>.</p>
                                            @endif
                                        </div>
                                    @else
                                        <p class="text-muted">Tidak ada aksi tersedia untuk status saat ini.</p>
                                    @endif
                                </div>
                            </div>
                        </div>

                    </div>


                    <div class="text-right mt-3">
                        <a href="{{ route('change_managements.index') }}" class="btn btn-secondary">Kembali</a>
                    </div>
                </div>
            </div>
        </div>
    </div>



    {{-- Modal placed outside nested cards to avoid z-index/layout issues --}}
    <div class="modal fade" id="prosesRfcModal" tabindex="-1" role="dialog" aria-labelledby="prosesRfcModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="prosesRfcModalLabel">Konfirmasi Proses RFC</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <p>Yakin ingin memproses RFC <strong>{{ $rfc->nomor_rfc }}</strong> sekarang? Proses ini akan
                        menghitung exposure &amp; skor risiko dan mengubah status menjadi <strong>IN REVIEW</strong>.</p>
                </div>
                <div class="modal-footer">
                    <form method="POST" action="{{ route('change_managements.proses', $rfc->id) }}">
                        @csrf
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning">Ya, Proses Sekarang</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Approve / hierarchical approval modal --}}
    <div class="modal fade" id="prosesApprovalModal" tabindex="-1" role="dialog"
        aria-labelledby="prosesApprovalModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="prosesApprovalModalLabel">Proses Approval</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST" action="{{ route('change_managements.prosesApprovalBerjenjang', $rfc->id) }}"
                    enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <p>Anda akan memproses approval untuk RFC <strong>{{ $rfc->nomor_rfc }}</strong>.
                            <br>
                            Jenis perubahan: <strong>{{ $rfc->jenis_perubahan ?? '-' }}</strong>
                        </p>

                        @php $role = Auth::user()->role ?? null; @endphp

                        @if ($role === 'admin dinas')
                            @php
                                $rb = $rfc->rollbackPlan ?? null;
                                $deskripsi = old('rollback_plan', $rb->deskripsi ?? null);
                                $titik = old('titik_pemulihan', $rb->titik_pemulihan ?? null);
                                $durasi = old('durasi_estimasi', $rb->durasi_estimasi ?? null);
                                $selectedPic = old('pic_pelaksana', $rb->pic_pelaksana_name ?? null);
                            @endphp

                            @if (in_array($rfc->jenis_perubahan, ['Major', 'Emergency']))
                                <div class="form-group">
                                    <label for="rencana_implementasi">Rencana Implementasi (wajib)</label>
                                    <textarea name="rencana_implementasi" id="rencana_implementasi" class="form-control" rows="6" required
                                        minlength="10" placeholder="Jelaskan langkah-langkah implementasi yang direncanakan...">{{ old('rencana_implementasi', $rfc->rencana_implementasi ?? '') }}</textarea>
                                </div>
                                <div class="form-group">
                                    <label for="rollback_plan">Rencana Rollback (wajib)</label>
                                    <textarea name="rollback_plan" id="rollback_plan" class="form-control" rows="4" required minlength="10"
                                        placeholder="Masukkan ringkasan rencana rollback...">{{ $deskripsi }}</textarea>
                                </div>
                            @elseif ($rfc->jenis_perubahan === 'Minor')
                                <div class="form-group">
                                    <label for="rollback_plan">Rencana Rollback (opsional)</label>
                                    <textarea name="rollback_plan" id="rollback_plan" class="form-control" rows="4"
                                        placeholder="Opsional: jelaskan langkah rollback jika diperlukan...">{{ $deskripsi }}</textarea>
                                </div>
                            @else
                                <p class="text-muted">Klik "Ya, Proses" untuk melanjutkan sesuai hak Anda.</p>
                            @endif

                            {{-- Additional rollback fields: titik pemulihan, durasi estimasi, PIC (Diskominfo) --}}
                            <div class="form-row">
                                <div class="form-group col-6">
                                    <label for="titik_pemulihan">Titik Pemulihan</label>
                                    <input type="text" name="titik_pemulihan" id="titik_pemulihan"
                                        class="form-control" value="{{ $titik }}"
                                        placeholder="Titik pemulihan (opsional)">
                                </div>
                                <div class="form-group col-6">
                                    <label for="durasi_estimasi">Durasi Estimasi</label>
                                    <input type="text" name="durasi_estimasi" id="durasi_estimasi"
                                        class="form-control" value="{{ $durasi }}"
                                        placeholder="Durasi estimasi (opsional)">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="pic_pelaksana">PIC Rollback (Diskominfo)</label>
                                <select name="pic_pelaksana" id="pic_pelaksana" class="form-control">
                                    <option value="">-- Pilih PIC (opsional) --</option>
                                    @foreach ($diskominfoUsers ?? [] as $u)
                                        <option value="{{ $u->name }}"
                                            @if ((string) $u->name === (string) $selectedPic) selected @endif>
                                            {{ $u->name ?? ($u->email ?? $u->id) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @elseif ($role === 'diskominfo')
                            @if ($rfc->jenis_perubahan === 'Major' || $rfc->jenis_perubahan === 'Emergency')
                                <div class="form-group">
                                    <label for="perlu_mitigasi">Perlu mitigasi tambahan?</label>
                                    <select name="perlu_mitigasi" id="perlu_mitigasi" class="form-control">
                                        <option value="Tidak">Tidak</option>
                                        <option value="Ya">Ya</option>
                                    </select>
                                </div>

                                <div id="mitigasiFields" style="display:none;">
                                    <div class="form-group">
                                        <label for="mitigasi_deskripsi">Deskripsi Mitigasi Tambahan</label>
                                        <textarea name="mitigasi_deskripsi" id="mitigasi_deskripsi" class="form-control" rows="4"
                                            placeholder="Jelaskan langkah-langkah mitigasi tambahan..."></textarea>
                                    </div>

                                    <div class="form-group">
                                        <label for="penanggung_jawab">Penanggung Jawab Mitigasi</label>
                                        <select name="penanggung_jawab" id="penanggung_jawab" class="form-control">
                                            <option value="">-- Pilih Penanggung Jawab --</option>
                                            @foreach ($diskominfoUsers ?? [] as $u)
                                                <option value="{{ $u->name }}">
                                                    {{ $u->name ?? ($u->email ?? $u->id) }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="form-group">
                                        <label for="mitigasi_durasi_estimasi">Durasi Estimasi</label>
                                        <input type="text" name="mitigasi_durasi_estimasi"
                                            id="mitigasi_durasi_estimasi" class="form-control"
                                            placeholder="Tulis waktu untuk mitigasi (opsional)">
                                    </div>

                                    <div class="form-group">
                                        <label for="mitigasi_lampiran">Lampiran pendukung (opsional)</label>
                                        <input type="file" name="mitigasi_lampiran" id="mitigasi_lampiran"
                                            class="form-control-file">
                                    </div>
                                </div>
                            @else
                                <p class="text-muted">Klik "Ya, Proses" untuk melanjutkan sesuai hak Anda.</p>
                            @endif
                        @else
                            <p class="text-muted">Klik "Ya, Proses" untuk melanjutkan sesuai hak Anda.</p>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">Ya, Proses</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Reject modal with alasan_penolakan textarea --}}
    <div class="modal fade" id="tolakModal" tabindex="-1" role="dialog" aria-labelledby="tolakModalLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tolakModalLabel">Konfirmasi Penolakan</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST" action="{{ route('change_managements.tolak', $rfc->id) }}">
                    @csrf
                    <div class="modal-body">
                        <p>Mohon berikan alasan penolakan untuk RFC <strong>{{ $rfc->nomor_rfc }}</strong>:</p>
                        <div class="form-group">
                            <textarea name="alasan_penolakan" class="form-control" rows="4" required minlength="5"
                                placeholder="Masukkan alasan penolakan..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Kirim & Tolak</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Jadwal modal removed — scheduling is handled via Change Calendar (external page) --}}
    {{-- Post-Implementation Review modal --}}
    <div class="modal fade" id="postImplementationReviewModal" tabindex="-1" role="dialog"
        aria-labelledby="postImplementationReviewModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="postImplementationReviewModalLabel">Post-Implementation Review</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form method="POST" action="{{ route('change_managements.postImplementationReview', $rfc->id) }}">
                    @csrf
                    <div class="modal-body">
                        <p>Isi ringkasan hasil implementasi dan rekomendasi untuk RFC
                            <strong>{{ $rfc->nomor_rfc }}</strong>.
                        </p>

                        <div class="form-group">
                            <label for="deskripsi_perubahan">Deskripsi Perubahan</label>
                            <textarea name="deskripsi_perubahan" id="deskripsi_perubahan" class="form-control" rows="4">{{ old('deskripsi_perubahan') }}</textarea>
                        </div>

                        <div class="form-group">
                            <label for="waktu_implementasi">Waktu Implementasi</label>
                            <input type="text" name="waktu_implementasi" id="waktu_implementasi" class="form-control"
                                placeholder="Contoh: 2025-11-25 10:00 - 2025-11-25 11:00"
                                value="{{ old('waktu_implementasi', ($rfc->jadwal_mulai ? \Illuminate\Support\Carbon::parse($rfc->jadwal_mulai)->format('d-m-Y H:i') : '') . ($rfc->jadwal_selesai ? ' - ' . \Illuminate\Support\Carbon::parse($rfc->jadwal_selesai)->format('d-m-Y H:i') : '')) }}">
                        </div>

                        <div class="form-group">
                            <label for="status">Status Implementasi</label>
                            <select name="status" id="status" class="form-control" required>
                                <option value="">-- Pilih Status --</option>
                                <option value="Berhasil">Berhasil</option>
                                <option value="Berhasil dengan Catatan">Berhasil dengan Catatan</option>
                                <option value="Gagal & Rollback dijalankan">Gagal & Rollback dijalankan</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="catatan">Catatan</label>
                            <textarea name="catatan" id="catatan" class="form-control" rows="4">{{ old('catatan') }}</textarea>
                        </div>

                        <div class="form-group">
                            <label for="catatan_rollback">Catatan Rollback</label>
                            <textarea name="catatan_rollback" id="catatan_rollback" class="form-control" rows="4">{{ old('catatan_rollback', $rfc->rollbackPlan?->deskripsi ?? '') }}</textarea>
                        </div>

                        <div class="form-group">
                            <label for="rekomendasi">Rekomendasi Tindak Lanjut</label>
                            <textarea name="rekomendasi" id="rekomendasi" class="form-control" rows="3">{{ old('rekomendasi') }}</textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan & Tutup RFC</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var sel = document.getElementById('perlu_mitigasi');
            if (!sel) return;
            var fields = document.getElementById('mitigasiFields');

            function toggle() {
                if (sel.value === 'Ya') {
                    fields.style.display = '';
                    // make description & penanggung required when visible
                    var desc = document.getElementById('mitigasi_deskripsi');
                    var pj = document.getElementById('penanggung_jawab');
                    if (desc) desc.required = true;
                    if (pj) pj.required = true;
                } else {
                    fields.style.display = 'none';
                    var desc = document.getElementById('mitigasi_deskripsi');
                    var pj = document.getElementById('penanggung_jawab');
                    if (desc) {
                        desc.required = false;
                        desc.value = '';
                    }
                    if (pj) {
                        pj.required = false;
                        pj.value = '';
                    }
                    var dur = document.getElementById('mitigasi_durasi_estimasi');
                    if (dur) dur.value = '';
                    var lamp = document.getElementById('mitigasi_lampiran');
                    if (lamp) lamp.value = null;
                }
            }
            sel.addEventListener('change', toggle);
            toggle();

            // Emergency quick-schedule: set jadwal_mulai = now, jadwal_selesai = end of day
            var jadwalForm = document.getElementById('jadwalkanEmergencyForm');
            if (jadwalForm) {
                jadwalForm.addEventListener('submit', function(e) {
                    var startInput = document.getElementById('jadwal_mulai_input');
                    var endInput = document.getElementById('jadwal_selesai_input');

                    function pad(n) {
                        return n < 10 ? '0' + n : n;
                    }

                    function format(d) {
                        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) +
                            ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
                    }
                    var now = new Date();
                    var end = new Date(now);
                    end.setHours(23, 59, 59, 0);
                    if (startInput) startInput.value = format(now);
                    if (endInput) endInput.value = format(end);
                    // allow the form to submit normally
                });
            }
        });
    </script>
@endpush
