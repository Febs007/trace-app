<!-- RFC Menunggu Persetujuan - Modern Table Design -->
<div class="rfc-table-wrapper">
    <div class="rfc-header-section">
        <div class="rfc-header-info">
            <div class="rfc-header-icon">
                <i class="fas fa-file-contract"></i>
            </div>
            <div>
                <h4 class="rfc-header-title">RFC Menunggu Persetujuan</h4>
                <p class="rfc-header-subtitle">Top 5 Permintaan Perubahan Terbaru</p>
            </div>
        </div>
        <a href="{{ route('change_managements.index', ['status' => 'in_review']) }}" class="btn-lihat-semua">
            <span>Lihat Semua</span>
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>

    @if ($topInReviewRfc->isNotEmpty())
        <div class="table-responsive-wrapper">
            <table class="rfc-table">
                <thead>
                    <tr>
                        <th class="col-rfc-id">RFC ID</th>
                        <th class="col-pemohon">Pemohon</th>
                        <th class="col-judul">Judul Perubahan</th>
                        <th class="col-jenis">Jenis</th>
                        <th class="col-dampak">Level Dampak</th>
                        <th class="col-aksi">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($topInReviewRfc as $rfc)
                        <tr class="rfc-table-row">
                            <!-- RFC ID -->
                            <td class="cell-rfc-id">
                                <span class="badge-rfc-id">{{ $rfc->nomor_rfc }}</span>
                            </td>

                            <!-- Pemohon -->
                            <td class="cell-pemohon">
                                <div class="pemohon-wrapper">
                                    <div class="pemohon-avatar">
                                        {{ strtoupper(substr($rfc->pembuat->name ?? 'U', 0, 2)) }}
                                    </div>
                                    <div class="pemohon-info">
                                        <div class="pemohon-name">{{ $rfc->pembuat->name ?? 'Unknown' }}</div>
                                        <div class="pemohon-email">{{ $rfc->pembuat->email ?? 'N/A' }}</div>
                                    </div>
                                </div>
                            </td>

                            <!-- Judul Perubahan -->
                            <td class="cell-judul">
                                <span class="judul-text" title="{{ $rfc->judul_perubahan }}">
                                    {{ Str::limit($rfc->judul_perubahan, 50, '...') }}
                                </span>
                            </td>

                            <!-- Jenis Perubahan -->
                            <td class="cell-jenis">
                                @switch($rfc->jenis_perubahan)
                                    @case('Standard')
                                        <span class="badge badge-jenis badge-standard">Standard</span>
                                    @break

                                    @case('Minor')
                                        <span class="badge badge-jenis badge-minor">Minor</span>
                                    @break

                                    @case('Major')
                                        <span class="badge badge-jenis badge-major">Major</span>
                                    @break

                                    @case('Emergency')
                                        <span class="badge badge-jenis badge-emergency">Emergency</span>
                                    @break
                                @endswitch
                            </td>

                            <!-- Level Dampak -->
                            <td class="cell-dampak">
                                @switch($rfc->level_dampak)
                                    @case('Low')
                                        <span class="badge badge-dampak badge-rendah">
                                            <i class="fas fa-check-circle"></i> Rendah
                                        </span>
                                    @break

                                    @case('Medium')
                                        <span class="badge badge-dampak badge-sedang">
                                            <i class="fas fa-exclamation-circle"></i> Sedang
                                        </span>
                                    @break

                                    @case('High')
                                        <span class="badge badge-dampak badge-tinggi">
                                            <i class="fas fa-times-circle"></i> Tinggi
                                        </span>
                                    @break

                                    @default
                                        <span class="badge badge-dampak badge-unknown">{{ $rfc->level_dampak ?? 'N/A' }}</span>
                                @endswitch
                            </td>

                            <!-- Aksi -->
                            <td class="cell-aksi">
                                <a href="{{ route('change_managements.show', $rfc->id) }}" class="btn-detail">
                                    <i class="fas fa-eye"></i>
                                    <span>Detail</span>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="rfc-empty-state">
            <div class="empty-icon">
                <i class="fas fa-inbox"></i>
            </div>
            <div class="empty-message">
                <h5>Tidak Ada RFC Menunggu Persetujuan</h5>
                <p>Semua permintaan perubahan sudah diproses dengan baik</p>
            </div>
        </div>
    @endif
</div>

<style>
    .rfc-table-wrapper {
        background: white;
        border-radius: 12px;
        padding: 28px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        margin-top: 20px;
        border: 1px solid #e8ecf1;
    }

    .rfc-header-section {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 28px;
        padding-bottom: 20px;
        border-bottom: 2px solid #f0f3f7;
    }

    .rfc-header-info {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .rfc-header-icon {
        width: 48px;
        height: 48px;
        background: linear-gradient(135deg, #0066cc 0%, #0052a3 100%);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        color: white;
        box-shadow: 0 4px 12px rgba(0, 102, 204, 0.15);
        flex-shrink: 0;
    }

    .rfc-header-title {
        font-size: 18px;
        font-weight: 700;
        color: #1a202c;
        margin: 0;
        letter-spacing: -0.3px;
    }

    .rfc-header-subtitle {
        font-size: 13px;
        color: #718096;
        margin: 6px 0 0 0;
        font-weight: 400;
    }

    .btn-lihat-semua {
        background: linear-gradient(135deg, #0066cc 0%, #0052a3 100%);
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
        text-decoration: none;
        box-shadow: 0 2px 8px rgba(0, 102, 204, 0.2);
    }

    .btn-lihat-semua:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 102, 204, 0.3);
        text-decoration: none;
        color: white;
    }

    .table-responsive-wrapper {
        overflow-x: auto;
        border-radius: 8px;
    }

    .rfc-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 14px;
    }

    .rfc-table thead {
        background: linear-gradient(135deg, #f8fafb 0%, #f3f6f9 100%);
        border-bottom: 2px solid #e8ecf1;
    }

    .rfc-table thead th {
        padding: 16px 12px;
        text-align: left;
        font-weight: 700;
        color: #4a5568;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        white-space: nowrap;
    }

    .col-rfc-id {
        width: 12%;
    }

    .col-pemohon {
        width: 20%;
    }

    .col-judul {
        width: 30%;
    }

    .col-jenis {
        width: 12%;
    }

    .col-dampak {
        width: 14%;
    }

    .col-aksi {
        width: 12%;
    }

    .rfc-table tbody tr {
        border-bottom: 1px solid #e8ecf1;
        transition: all 0.2s ease;
    }

    .rfc-table tbody tr:hover {
        background-color: #f8fafb;
        box-shadow: inset 0 0 0 1px #f0f3f7;
    }

    .rfc-table tbody tr:last-child {
        border-bottom: none;
    }

    .rfc-table-row td {
        padding: 16px 12px;
        vertical-align: middle;
    }

    .cell-rfc-id {
        text-align: center;
    }

    .badge-rfc-id {
        background: linear-gradient(135deg, #0066cc 0%, #0052a3 100%);
        color: white;
        padding: 8px 14px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 12px;
        letter-spacing: 0.5px;
        box-shadow: 0 2px 8px rgba(0, 102, 204, 0.2);
        display: inline-block;
    }

    .pemohon-wrapper {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .pemohon-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, #0066cc 0%, #0052a3 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 13px;
        flex-shrink: 0;
        box-shadow: 0 2px 6px rgba(0, 102, 204, 0.2);
    }

    .pemohon-info {
        min-width: 0;
    }

    .pemohon-name {
        font-weight: 600;
        color: #1a202c;
        font-size: 13px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .pemohon-email {
        font-size: 12px;
        color: #718096;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .judul-text {
        color: #2d3748;
        font-weight: 500;
        line-height: 1.4;
        display: block;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: normal;
        word-wrap: break-word;
    }

    .badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        white-space: nowrap;
    }

    .badge-jenis {
        font-size: 12px;
    }

    .badge-standard {
        background: #dcfce7;
        color: #166534;
    }

    .badge-minor {
        background: #cffafe;
        color: #164e63;
    }

    .badge-major {
        background: #fef3c7;
        color: #92400e;
    }

    .badge-emergency {
        background: #fee2e2;
        color: #991b1b;
    }

    .badge-dampak {
        font-size: 11px;
    }

    .badge-rendah {
        background: #f0fdf4;
        color: #166534;
    }

    .badge-sedang {
        background: #fffbeb;
        color: #92400e;
    }

    .badge-tinggi {
        background: #fef2f2;
        color: #991b1b;
    }

    .badge-unknown {
        background: #f3f4f6;
        color: #6b7280;
    }

    .cell-aksi {
        text-align: center;
    }

    .btn-detail {
        background: linear-gradient(135deg, #0066cc 0%, #0052a3 100%);
        color: white;
        border: none;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
        text-decoration: none;
    }

    .btn-detail:hover {
        transform: translateY(-2px);
        box-shadow: 0 2px 8px rgba(0, 102, 204, 0.25);
        text-decoration: none;
        color: white;
    }

    .btn-detail i {
        font-size: 11px;
    }

    .rfc-empty-state {
        text-align: center;
        padding: 60px 30px;
    }

    .empty-icon {
        font-size: 64px;
        color: #cbd5e0;
        margin-bottom: 20px;
    }

    .empty-message h5 {
        color: #4a5568;
        font-size: 18px;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .empty-message p {
        color: #718096;
        font-size: 14px;
        margin: 0;
    }

    @media (max-width: 768px) {
        .rfc-header-section {
            flex-direction: column;
            align-items: flex-start;
            gap: 16px;
        }

        .btn-lihat-semua {
            width: 100%;
            justify-content: center;
        }

        .rfc-table {
            font-size: 12px;
        }

        .rfc-table thead th {
            padding: 12px 8px;
            font-size: 11px;
        }

        .rfc-table-row td {
            padding: 12px 8px;
        }

        .col-rfc-id,
        .col-pemohon,
        .col-judul,
        .col-jenis,
        .col-dampak,
        .col-aksi {
            width: auto;
        }
    }
</style>
