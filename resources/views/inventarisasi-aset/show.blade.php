@extends('layouts.app')

@section('title', 'Detail Aset')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-info-circle mr-2"></i>Detail Aset - {{ $asset->nama_asset }}
                        </h5>
                        <div>
                            <a href="{{ route('inventarisasi-aset.edit', $asset) }}" class="btn btn-warning btn-sm me-2">
                                <i class="fas fa-edit me-1"></i>Edit Aset
                            </a>
                            <a href="{{ route('inventarisasi-aset.index') }}" class="btn btn-secondary btn-sm">
                                <i class="fas fa-arrow-left me-1"></i>Kembali
                            </a>
                        </div>
                    </div>

                    <div class="card-body">
                        <!-- Asset Information Header -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card border-0"
                                    style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                    <div class="card-body text-white">
                                        <div class="d-flex align-items-center mb-3">
                                            <div class="mr-3 text-center" style="width: 10px;">
                                                @if ($asset->jenis == 'sdm')
                                                    <i class="fas fa-user-circle fa-4x text-white opacity-75"></i>
                                                @else
                                                    <i class="fas fa-box fa-4x text-white opacity-75"></i>
                                                @endif
                                            </div>
                                            <div class="flex-grow-1">
                                                <h4 class="text-white mb-1 font-weight-bold">{{ $asset->nama_asset }}</h4>
                                                <p class="text-white-50 mb-0 h6">
                                                    {{ $asset->unitKerja->nama ?? 'Unit Kerja tidak ditemukan' }}
                                                </p>
                                            </div>
                                        </div>

                                        <!-- Basic Asset Info Grid -->
                                        <div class="row g-3">
                                            <div class="col-md-3 col-sm-6">
                                                <div class="d-flex flex-column">
                                                    <span class="text-white-50 small">Kode BMD</span>
                                                    <span class="fw-bold">{{ $asset->kode_bmd ?? '-' }}</span>
                                                </div>
                                            </div>
                                            <div class="col-md-6 col-sm-6">
                                                <div class="d-flex flex-column">
                                                    <span class="text-white-50 small">Nomor Seri</span>
                                                    <span class="fw-bold">{{ $asset->nomor_seri ?? '-' }}</span>
                                                </div>
                                            </div>
                                            {{-- <div class="col-md-3 col-sm-6">
                                                <div class="d-flex flex-column">
                                                    <span class="text-white-50 small">Kategori</span>
                                                    <span class="badge bg-light text-dark">
                                                        {{ strtoupper($asset->kategori) }}
                                                    </span>
                                                </div>
                                            </div> --}}
                                            <div class="col-md-3 col-sm-6">
                                                <div class="d-flex flex-column">
                                                    <span class="text-white-50 small">Status</span>
                                                    @switch($asset->status)
                                                        @case('aktif')
                                                            <span class="badge bg-success">
                                                                <i class="fas fa-check-circle"></i> Aktif
                                                            </span>
                                                        @break

                                                        @case('pending')
                                                            <span class="badge bg-warning">
                                                                <i class="fas fa-clock"></i> Pending
                                                            </span>
                                                        @break

                                                        @case('non_aktif')
                                                            <span class="badge bg-secondary">
                                                                <i class="fas fa-pause-circle"></i> Non Aktif
                                                            </span>
                                                        @break

                                                        @case('rusak')
                                                            <span class="badge bg-danger">
                                                                <i class="fas fa-times-circle"></i> Rusak
                                                            </span>
                                                        @break

                                                        @default
                                                            <span class="badge bg-light text-dark">{{ $asset->status }}</span>
                                                    @endswitch
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Detail Information Tabs -->
                        <ul class="nav nav-tabs" id="assetTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="general-tab" data-toggle="tab" data-target="#general"
                                    type="button" role="tab" aria-controls="general" aria-selected="true">
                                    <i class="fas fa-info-circle"></i> Informasi Umum
                                </button>
                            </li>
                            @if ($asset->jenis == 'barang' && $asset->assetBarang)
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="barang-tab" data-toggle="tab" data-target="#barang"
                                        type="button" role="tab" aria-controls="barang" aria-selected="false">
                                        <i class="fas fa-box"></i> Detail Barang
                                    </button>
                                </li>
                            @endif
                            @if ($asset->jenis == 'sdm' && $asset->assetSdm)
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="sdm-tab" data-toggle="tab" data-target="#sdm"
                                        type="button" role="tab" aria-controls="sdm" aria-selected="false">
                                        <i class="fas fa-user"></i> Detail SDM
                                    </button>
                                </li>
                            @endif
                        </ul>

                        <div class="tab-content mt-3" id="assetTabsContent">
                            <!-- General Information Tab -->
                            <div class="tab-pane fade show active" id="general" role="tabpanel"
                                aria-labelledby="general-tab">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="card h-100">
                                            <div class="card-header bg-primary text-white">
                                                <h6 class="mb-0"><i class="fas fa-info-circle"></i> Informasi Dasar</h6>
                                            </div>
                                            <div class="card-body">
                                                <table class="table table-borderless">
                                                    <tr>
                                                        <td width="40%" class="text-muted">ID Aset</td>
                                                        <td><strong>{{ $asset->id }}</strong></td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">Nama Aset</td>
                                                        <td><strong>{{ $asset->nama_asset }}</strong></td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">Kategori</td>
                                                        <td class="text-uppercase">
                                                            <strong>{{ $asset->kategori }}</strong>
                                                        </td>

                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">Sub Kategori</td>
                                                        <td>{{ $asset->assetBarang->subKategori->nama }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">Jenis</td>
                                                        <td>
                                                            @if ($asset->jenis == 'barang')
                                                                <span class="badge bg-primary text-light">
                                                                    <i class="fas fa-box"></i> Barang
                                                                </span>
                                                            @else
                                                                <span class="badge bg-info">
                                                                    <i class="fas fa-user"></i> SDM
                                                                </span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="card h-100">
                                            <div class="card-header bg-success text-white">
                                                <h6 class="mb-0"><i class="fas fa-building"></i> Informasi Organisasi
                                                </h6>
                                            </div>
                                            <div class="card-body">
                                                <table class="table table-borderless">
                                                    <tr>
                                                        <td width="40%" class="text-muted">Unit Kerja</td>
                                                        <td><strong>{{ $asset->unitKerja->nama ?? '-' }}</strong></td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">Penanggung Jawab</td>
                                                        <td>{{ $asset->penanggung_jawab ?? '-' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">Periode Pemeliharaan</td>
                                                        <td>
                                                            @if ($asset->periode_pemeliharaan)
                                                                {{ $asset->periode_pemeliharaan }} bulan
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">Tanggal Dibuat</td>
                                                        <td>{{ $asset->created_at->format('d M Y H:i') }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td class="text-muted">Terakhir Diubah</td>
                                                        <td>{{ $asset->updated_at->format('d M Y H:i') }}</td>
                                                    </tr>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Barang Details Tab -->
                            @if ($asset->jenis == 'barang' && $asset->assetBarang)
                                <div class="tab-pane fade" id="barang" role="tabpanel" aria-labelledby="barang-tab">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="card h-100">
                                                <div class="card-header bg-warning text-light">
                                                    <h6 class="mb-0"><i class="fas fa-box"></i> Spesifikasi Barang</h6>
                                                </div>
                                                <div class="card-body">
                                                    <table class="table table-borderless">
                                                        <tr>
                                                            <td width="40%" class="text-muted">Sub Kategori</td>
                                                            <td><strong>{{ $asset->assetBarang->subKategori->nama ?? '-' }}</strong>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="text-muted">Vendor</td>
                                                            <td>{{ $asset->assetBarang->vendor->nama ?? '-' }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td class="text-muted">Lokasi</td>
                                                            <td>{{ $asset->assetBarang->lokasi->nama ?? '-' }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td class="text-muted">Kondisi</td>
                                                            <td>
                                                                @if ($asset->assetBarang->kondisi)
                                                                    <span
                                                                        class="badge bg-light text-dark">{{ $asset->assetBarang->kondisi }}</span>
                                                                @else
                                                                    <span class="text-muted">-</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card h-100">
                                                <div class="card-header bg-info text-white">
                                                    <h6 class="mb-0"><i class="fas fa-dollar-sign"></i> Informasi
                                                        Finansial</h6>
                                                </div>
                                                <div class="card-body">
                                                    <table class="table table-borderless">
                                                        <tr>
                                                            <td width="40%" class="text-muted">Nilai Perolehan</td>
                                                            <td>
                                                                @if ($asset->assetBarang->nilai_perolehan)
                                                                    <strong class="text-success">
                                                                        Rp
                                                                        {{ number_format($asset->assetBarang->nilai_perolehan, 0, ',', '.') }}
                                                                    </strong>
                                                                @else
                                                                    <span class="text-muted">-</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="text-muted">Tanggal Perolehan</td>
                                                            <td>
                                                                @if ($asset->assetBarang->tanggal_perolehan)
                                                                    {{ $asset->assetBarang->tanggal_perolehan->format('d M Y') }}
                                                                @else
                                                                    <span class="text-muted">-</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    </table>

                                                    @if ($asset->assetBarang->keterangan)
                                                        <div class="mt-3">
                                                            <h6 class="text-muted">Keterangan:</h6>
                                                            <p class="text-muted">{{ $asset->assetBarang->keterangan }}
                                                            </p>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <!-- SDM Details Tab -->
                            @if ($asset->jenis == 'sdm' && $asset->assetSdm)
                                <div class="tab-pane fade" id="sdm" role="tabpanel" aria-labelledby="sdm-tab">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="card h-100">
                                                <div class="card-header bg-info text-white">
                                                    <h6 class="mb-0"><i class="fas fa-user"></i> Informasi Pribadi</h6>
                                                </div>
                                                <div class="card-body">
                                                    <table class="table table-borderless">
                                                        <tr>
                                                            <td width="40%" class="text-muted">Nama Lengkap</td>
                                                            <td><strong>{{ $asset->assetSdm->nama_lengkap ?? '-' }}</strong>
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="text-muted">NIP</td>
                                                            <td>
                                                                @if ($asset->assetSdm->nip)
                                                                    <code
                                                                        class="bg-light p-1">{{ $asset->assetSdm->nip }}</code>
                                                                @else
                                                                    <span class="text-muted">-</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td class="text-muted">Jabatan</td>
                                                            <td>{{ $asset->assetSdm->jabatan ?? '-' }}</td>
                                                        </tr>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card h-100">
                                                <div class="card-header bg-warning text-dark">
                                                    <h6 class="mb-0"><i class="fas fa-cogs"></i> Keahlian & Kompetensi
                                                    </h6>
                                                </div>
                                                <div class="card-body">
                                                    <table class="table table-borderless">
                                                        <tr>
                                                            <td width="40%" class="text-muted">Bidang Keahlian</td>
                                                            <td>{{ $asset->assetSdm->bidang_keahlian ?? '-' }}</td>
                                                        </tr>
                                                        <tr>
                                                            <td class="text-muted">Level Keahlian</td>
                                                            <td>
                                                                @if ($asset->assetSdm->level_keahlian)
                                                                    @switch($asset->assetSdm->level_keahlian)
                                                                        @case('beginner')
                                                                            <span class="badge bg-secondary">Pemula</span>
                                                                        @break

                                                                        @case('intermediate')
                                                                            <span class="badge bg-primary">Menengah</span>
                                                                        @break

                                                                        @case('advanced')
                                                                            <span class="badge bg-warning">Lanjutan</span>
                                                                        @break

                                                                        @case('expert')
                                                                            <span class="badge bg-success">Ahli</span>
                                                                        @break

                                                                        @default
                                                                            <span
                                                                                class="badge bg-light text-dark">{{ $asset->assetSdm->level_keahlian }}</span>
                                                                    @endswitch
                                                                @else
                                                                    <span class="text-muted">-</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    </table>

                                                    @if ($asset->assetSdm->sertifikasi)
                                                        <div class="mt-3">
                                                            <h6 class="text-muted">Sertifikasi:</h6>
                                                            <p class="text-muted">{{ $asset->assetSdm->sertifikasi }}</p>
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .nav-tabs .nav-link {
            color: #495057;
            border: 1px solid transparent;
            border-top-left-radius: 0.375rem;
            border-top-right-radius: 0.375rem;
        }

        .nav-tabs .nav-link:hover {
            border-color: #e9ecef #e9ecef #dee2e6;
            isolation: isolate;
        }

        .nav-tabs .nav-link.active {
            color: #495057;
            background-color: #fff;
            border-color: #dee2e6 #dee2e6 #fff;
        }

        .card .card-header {
            font-weight: 600;
        }

        .table td {
            padding: 0.5rem;
            vertical-align: middle;
        }
    </style>
@endsection
