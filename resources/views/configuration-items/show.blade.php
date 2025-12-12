@extends('layouts.app')

@section('title', 'Detail Configuration Item')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="ri-settings-3-line me-2"></i>Detail Configuration Item
                        </h5>
                        <div>
                            @if ($configurationItem)
                                <a href="{{ route('configuration-items.edit', $asset->id) }}"
                                    class="btn btn-warning btn-sm me-2">
                                    <i class="ri-edit-line me-1"></i>Edit CI
                                </a>
                            @else
                                <a href="{{ route('configuration-items.create', $asset->id) }}"
                                    class="btn btn-success btn-sm me-2">
                                    <i class="ri-add-line me-1"></i>Buat CI
                                </a>
                            @endif
                            <a href="{{ route('configuration-items.index') }}" class="btn btn-secondary btn-sm">
                                <i class="ri-arrow-left-line me-1"></i>Kembali
                            </a>
                        </div>
                    </div>

                    <div class="card-body">
                        <!-- Flash Messages -->
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible show fade">
                                <div class="alert-body">
                                    <button class="close" data-dismiss="alert">
                                        <span>&times;</span>
                                    </button>
                                    {{ session('success') }}
                                </div>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible show fade">
                                <div class="alert-body">
                                    <button class="close" data-dismiss="alert">
                                        <span>&times;</span>
                                    </button>
                                    {{ session('error') }}
                                </div>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger alert-dismissible show fade">
                                <div class="alert-body">
                                    <button class="close" data-dismiss="alert">
                                        <span>&times;</span>
                                    </button>
                                    <strong>Terjadi kesalahan validasi:</strong>
                                    <ul class="mb-0 mt-2">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        @endif

                        <!-- Asset Information -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card border-0"
                                    style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                    <div class="card-body text-white">
                                        <h5 class="card-title text-white mb-3">
                                            <i class="ri-information-line me-2"></i>Informasi Dasar Asset
                                        </h5>

                                        <!-- Basic Asset Info Grid - Row 1 -->
                                        <div class="row g-4">
                                            <div class="col-md-3 col-sm-6">
                                                <div class="d-flex flex-column">
                                                    <span class="text-white-50 small">Nama Asset</span>
                                                    <span class="fw-bold fs-6">{{ $asset->nama_asset }}</span>
                                                </div>
                                            </div>

                                            <div class="col-md-3 col-sm-6">
                                                <div class="d-flex flex-column">
                                                    <span class="text-white-50 small">Dinas</span>
                                                    <span
                                                        class="fw-medium">{{ $asset->unitKerja->dinas->nama ?? 'N/A' }}</span>
                                                </div>
                                            </div>

                                            <div class="col-md-3 col-sm-6">
                                                <div class="d-flex flex-column">
                                                    <span class="text-white-50 small">Kode BMD</span>
                                                    <span class="badge bg-info badge-sm d-inline-block"
                                                        style="width: fit-content;">{{ $asset->kode_bmd ?? 'N/A' }}</span>
                                                </div>
                                            </div>

                                            <div class="col-md-3 col-sm-6">
                                                <div class="d-flex flex-column">
                                                    <span class="text-white-50 small">Unit Kerja</span>
                                                    <span class="fw-medium">{{ $asset->unitKerja->nama ?? 'N/A' }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Row 2 -->
                                        <div class="row g-4 mt-2">
                                            <div class="col-md-3 col-sm-6">
                                                <div class="d-flex flex-column">
                                                    <span class="text-white-50 small">Nomor Seri</span>
                                                    <span class="fw-medium">{{ $asset->nomor_seri ?? 'N/A' }}</span>
                                                </div>
                                            </div>

                                            <div class="col-md-3 col-sm-6">
                                                <div class="d-flex flex-column">
                                                    <span class="text-white-50 small">Lokasi</span>
                                                    <span
                                                        class="fw-medium">{{ $asset->lokasi->nama ?? ($assetBarang->lokasi->nama ?? 'N/A') }}</span>
                                                </div>
                                            </div>

                                            <div class="col-md-3 col-sm-6">
                                                <div class="d-flex flex-column">
                                                    <span class="text-white-50 small">Kategori</span>
                                                    <span
                                                        class="badge bg-{{ $asset->kategori == 'ti' ? 'success' : 'light text-dark' }} badge-sm d-inline-block"
                                                        style="width: fit-content;">
                                                        {{ strtoupper($asset->kategori) }}
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="col-md-3 col-sm-6">
                                                <div class="d-flex flex-column">
                                                    <span class="text-white-50 small">Penanggung Jawab</span>
                                                    <span class="fw-medium">{{ $asset->penanggung_jawab ?? 'N/A' }}</span>
                                                </div>
                                            </div>
                                        </div>

                                        @if ($assetBarang)
                                            <!-- Row 3 -->
                                            <div class="row g-4 mt-2">
                                                <div class="col-md-3 col-sm-6">
                                                    <div class="d-flex flex-column">
                                                        <span class="text-white-50 small">Sub Kategori</span>
                                                        <span
                                                            class="fw-medium">{{ $assetBarang->subKategori->nama ?? 'N/A' }}</span>
                                                    </div>
                                                </div>

                                                {{-- <div class="col-md-3 col-sm-6">
                                                    <div class="d-flex flex-column">
                                                        <span class="text-white-50 small">Vendor</span>
                                                        <span
                                                            class="fw-medium">{{ $assetBarang->vendor->nama ?? 'N/A' }}</span>
                                                    </div>
                                                </div> --}}

                                                <div class="col-md-3 col-sm-6">
                                                    <div class="d-flex flex-column">
                                                        <span class="text-white-50 small">Status</span>
                                                        <span
                                                            class="badge bg-{{ $asset->status == 'aktif' ? 'success' : ($asset->status == 'pending' ? 'warning' : ($asset->status == 'ditolak' ? 'danger' : 'secondary')) }} badge-sm d-inline-block"
                                                            style="width: fit-content;">
                                                            {{ ucfirst($asset->status) }}
                                                        </span>
                                                    </div>
                                                </div>

                                                <div class="col-md-3 col-sm-6">
                                                    <div class="d-flex flex-column">
                                                        <span class="text-white-50 small">Dibuat</span>
                                                        <span
                                                            class="fw-medium">{{ $asset->created_at ? $asset->created_at->format('d M Y H:i') : 'N/A' }}</span>
                                                    </div>
                                                </div>
                                                <div class="col-md-3 col-sm-6">
                                                    <div class="d-flex flex-column">
                                                        <span class="text-white-50 small">Diupdate</span>
                                                        <span
                                                            class="fw-medium">{{ $asset->updated_at ? $asset->updated_at->format('d M Y H:i') : 'N/A' }}</span>
                                                    </div>
                                                </div>
                                            </div>


                                            <!-- Row 4 -->
                                            <div class="row g-4 mt-2">
                                                <div class="col-md-3 col-sm-6">
                                                    <div class="d-flex flex-column">
                                                        <span class="text-white-50 small">Kondisi</span>
                                                        <span
                                                            class="badge bg-{{ $assetBarang->kondisi == 'baik' ? 'success' : ($assetBarang->kondisi == 'rusak' ? 'danger' : 'warning') }} badge-sm d-inline-block"
                                                            style="width: fit-content;">
                                                            {{ ucfirst($assetBarang->kondisi ?? 'N/A') }}
                                                        </span>
                                                    </div>
                                                </div>


                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Detailed Asset Information -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="d-flex align-items-center mb-4">
                                    <h6 class="mb-0 text-primary fw-bold">Informasi Detail Barang</h6>
                                </div>

                                @if ($assetBarang)
                                    <div class="row g-4">
                                        <!-- Nilai Perolehan -->
                                        <div class="col-xl-3 col-lg-4 col-md-6">
                                            <div class="card border-0 shadow-sm h-100"
                                                style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                                <div class="card-body text-white p-4">
                                                    <div class="d-flex align-items-center">
                                                        <div class="flex-grow-1">
                                                            <strong class="text-white-50  mb-3">Nilai
                                                                Perolehan</strong>
                                                            <h6 class="text-white mb-0 fw-bold">
                                                                {{ $assetBarang->nilai_perolehan ? 'Rp ' . number_format($assetBarang->nilai_perolehan, 0, ',', '.') : 'N/A' }}
                                                            </h6>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Tanggal Perolehan -->
                                        <div class="col-xl-3 col-lg-4 col-md-6">
                                            <div class="card border-0 shadow-sm h-100"
                                                style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                                <div class="card-body text-white p-4">
                                                    <div class="d-flex align-items-center">
                                                        <div class="flex-grow-1">
                                                            <strong class="text-white-50  mb-3">Tanggal
                                                                Perolehan</strong>
                                                            <h6 class="text-white mb-0 fw-bold">
                                                                {{ $assetBarang->tanggal_perolehan ? \Carbon\Carbon::parse($assetBarang->tanggal_perolehan)->format('d M Y') : 'N/A' }}
                                                            </h6>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Vendor -->
                                        <div class="col-xl-3 col-lg-4 col-md-6">
                                            <div class="card border-0 shadow-sm h-100"
                                                style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                                <div class="card-body text-white p-4">
                                                    <div class="d-flex align-items-center">
                                                        <div class="flex-grow-1">
                                                            <strong class="text-white-50  mb-3">Vendor</strong>
                                                            <h6 class="text-white mb-0 fw-bold">
                                                                {{ $assetBarang->vendor->nama ?? 'N/A' }}
                                                            </h6>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Sub Kategori -->
                                        <div class="col-xl-3 col-lg-4 col-md-6">
                                            <div class="card border-0 shadow-sm h-100"
                                                style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                                <div class="card-body text-white p-4">
                                                    <div class="d-flex align-items-center">
                                                        <div class="flex-grow-1">
                                                            <strong class="text-white-50  mb-3">Sub Kategori</strong>
                                                            <h6 class="text-white mb-0 fw-bold">
                                                                {{ $assetBarang->subKategori->nama ?? 'N/A' }}
                                                            </h6>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Action Cards Row -->
                                    <div class="row g-4 mt-2">
                                        <!-- Lampiran File -->
                                        <div class="col-lg-6">
                                            <div class="card border-0 shadow-sm h-100">
                                                <div class="card-body p-4">
                                                    <div class="d-flex align-items-center">
                                                        <div class="flex-grow-1">
                                                            <h6 class="mb-1 fw-bold">Lampiran File</h6>
                                                            @if ($assetBarang->lampiran_file)
                                                                <a href="{{ asset('storage/' . $assetBarang->lampiran_file) }}"
                                                                    target="_blank" class="btn btn-success btn-sm">
                                                                    Download File
                                                                </a>
                                                            @else
                                                                <span class="text-muted">Tidak ada lampiran file</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Lampiran Link -->
                                        <div class="col-lg-6">
                                            <div class="card border-0 shadow-sm h-100">
                                                <div class="card-body p-4">
                                                    <div class="d-flex align-items-center">
                                                        <div class="flex-grow-1">
                                                            <h6 class="mb-1 fw-bold">Lampiran Link</h6>
                                                            @if ($assetBarang->lampiran_link)
                                                                <a href="{{ $assetBarang->lampiran_link }}"
                                                                    target="_blank" class="btn btn-info btn-sm">
                                                                    Buka Link
                                                                </a>
                                                            @else
                                                                <span class="text-muted">Tidak ada lampiran link</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="text-center py-5">
                                        <h6 class="text-muted mb-2">Data Detail Barang Tidak Tersedia</h6>
                                        <p class="text-muted small">Informasi detail untuk aset ini belum dilengkapi</p>
                                    </div>
                                @endif
                            </div>
                        </div>

                        @if ($assetBarang && $assetBarang->keterangan)
                            <div class="row mt-3">
                                <div class="col-12">
                                    <div class="card border-light shadow-sm">
                                        <div class="card-body p-3">
                                            <div class="d-flex align-items-start">
                                                <div class="bg-info bg-opacity-10 rounded-circle p-2 me-3 mt-1">
                                                    <i class="ri-file-text-line text-info"></i>
                                                </div>
                                                <div class="flex-grow-1">
                                                    <span class="text-muted small d-block mb-1">Keterangan</span>
                                                    <p class="mb-0">{{ $assetBarang->keterangan }}</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                @if ($configurationItem)
                    <!-- Configuration Item Details -->
                    <div class="row">
                        <div class="col-12">
                            <h6 class="mb-3">
                                <i class="ri-settings-3-line me-2"></i>Configuration Item Details
                            </h6>

                            <div class="row">
                                <!-- Name -->
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-2 text-muted">Name</h6>
                                            <p class="card-text">{{ $configurationItem->name ?? 'N/A' }}</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Status -->
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-2 text-muted">Status CI</h6>
                                            @php
                                                // Use current_status attribute which considers maintenance_date
                                                $currentStatus = $configurationItem->current_status;
                                                $statusClass = match ($currentStatus) {
                                                    'active' => 'success',
                                                    'standby' => 'warning',
                                                    'retired' => 'danger',
                                                    'maintenance' => 'warning',
                                                    default => 'secondary',
                                                };
                                            @endphp
                                            <span class="badge bg-{{ $statusClass }} fs-6 text-light">
                                                @if ($currentStatus === 'maintenance')
                                                    <i class="ri-tools-line me-1"></i>
                                                @endif
                                                {{ $configurationItem->current_status_label }}
                                            </span>
                                            @if ($currentStatus === 'maintenance')
                                                <small class="d-block text-warning mt-1">
                                                    <i class="ri-calendar-check-line me-1"></i>
                                                    @if ($configurationItem->status === 'maintenance')
                                                        Maintenance insidental sedang berlangsung
                                                    @else
                                                        Jadwal maintenance hari ini
                                                    @endif
                                                </small>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <!-- Hostname -->
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-2 text-muted">Hostname</h6>
                                            <p class="card-text">{{ $configurationItem->hostname ?? 'N/A' }}</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- IP Address -->
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-2 text-muted">IP Address</h6>
                                            <p class="card-text">{{ $configurationItem->ip_address ?? 'N/A' }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">

                                <!-- MAC Address -->
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-2 text-muted">MAC Address</h6>
                                            <p class="card-text">{{ $configurationItem->mac_address ?? 'N/A' }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <!-- OS Type -->
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-2 text-muted">OS Type</h6>
                                            <p class="card-text">
                                                @if ($configurationItem->os_type)
                                                    {{ ucfirst($configurationItem->os_type) }}
                                                @else
                                                    N/A
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <!-- OS Version -->
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-2 text-muted">OS Version</h6>
                                            <p class="card-text">{{ $configurationItem->os_version ?? 'N/A' }}</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- CPU -->
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-2 text-muted">CPU</h6>
                                            <p class="card-text">{{ $configurationItem->cpu ?? 'N/A' }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <!-- RAM -->
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-2 text-muted">RAM</h6>
                                            <p class="card-text">{{ $configurationItem->formatted_ram }}</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Storage -->
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-2 text-muted">Storage</h6>
                                            <p class="card-text">{{ $configurationItem->formatted_storage }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Maintenance Schedule Section -->
                            <div class="row">
                                <!-- Maintenance Period -->
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-2 text-muted">Periode Maintenance</h6>
                                            <p class="card-text text-light">
                                                @if ($configurationItem->maintenance_period)
                                                    <span class="badge bg-info fs-6 ">
                                                        {{ $configurationItem->maintenance_period === 'weekly' ? 'Mingguan (7 hari)' : 'Bulanan (1 bulan)' }}
                                                    </span>
                                                @else
                                                    <span class="text-muted">Tidak diatur</span>
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Maintenance Date -->
                                <div class="col-md-6 mb-3">
                                    <div
                                        class="card h-100 {{ $configurationItem->maintenance_date && $configurationItem->maintenance_date->isToday() ? 'border-warning' : '' }}">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-2 text-muted">Tanggal Maintenance Berikutnya</h6>
                                            <p class="card-text">
                                                @if ($configurationItem->maintenance_date)
                                                    <i class="ri-calendar-line me-1"></i>
                                                    {{ $configurationItem->maintenance_date->format('d M Y') }}
                                                    <small class="d-block text-muted">
                                                        ({{ $configurationItem->maintenance_date->diffForHumans() }})
                                                    </small>
                                                    @if ($configurationItem->shouldShowMaintenanceButton())
                                                        <div class="mt-2">
                                                            <button type="button" class="btn btn-warning btn-sm"
                                                                data-toggle="modal" data-target="#maintenanceModal">
                                                                <i class="ri-tools-line me-1"></i>
                                                                @if ($configurationItem->status === 'maintenance')
                                                                    Selesaikan Maintenance
                                                                @else
                                                                    Mulai Maintenance
                                                                @endif
                                                            </button>
                                                        </div>
                                                    @elseif ($configurationItem->canStartMaintenance())
                                                        <!-- Insidental Maintenance Button -->
                                                        <div class="mt-2">
                                                            <form method="POST"
                                                                action="{{ route('configuration-items.start-maintenance', $asset->id) }}"
                                                                class="d-inline">
                                                                @csrf
                                                                <button type="submit" class="btn btn-warning btn-sm"
                                                                    onclick="return confirm('Yakin ingin memulai maintenance insidental?')">
                                                                    <i class="ri-tools-line me-1"></i>Maintenance Sekarang
                                                                </button>
                                                            </form>
                                                        </div>
                                                    @endif
                                                @else
                                                    <span class="text-muted">Tidak dijadwalkan</span>
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @if ($configurationItem->notes)
                                <div class="row">
                                    <div class="col-12 mb-3">
                                        <div class="card">
                                            <div class="card-body">
                                                <h6 class="card-subtitle mb-2 text-muted">Catatan</h6>
                                                <p class="card-text">{{ $configurationItem->notes }}</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            <!-- Metadata -->
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-2 text-muted">Dibuat</h6>
                                            <p class="card-text">
                                                {{ $configurationItem->created_at ? $configurationItem->created_at->format('d M Y H:i') : 'N/A' }}<br>
                                                <small class="text-muted">
                                                    oleh: {{ $configurationItem->creator->name ?? 'N/A' }}
                                                </small>
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body">
                                            <h6 class="card-subtitle mb-2 text-muted">Terakhir Diperbarui</h6>
                                            <p class="card-text">
                                                {{ $configurationItem->updated_at ? $configurationItem->updated_at->format('d M Y H:i') : 'N/A' }}<br>
                                                <small class="text-muted">
                                                    oleh: {{ $configurationItem->updater->name ?? 'N/A' }}
                                                </small>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @else
                    <!-- No Configuration Item -->
                    <div class="row">
                        <div class="col-12">
                            <div class="alert alert-warning text-center">
                                <h5 class="alert-heading">
                                    <i class="ri-alert-line me-2"></i>Configuration Item Belum Dibuat
                                </h5>
                                <p class="mb-3">Asset ini belum memiliki Configuration Item. Silakan buat CI
                                    untuk
                                    melengkapi data CMDB.</p>
                                <a href="{{ route('configuration-items.create', $asset->id) }}" class="btn btn-success">
                                    <i class="ri-add-line me-1"></i>Buat Configuration Item
                                </a>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
    </div>
    </div>

    <!-- Maintenance Modal -->
    @if ($configurationItem)
        <div class="modal fade" id="maintenanceModal" tabindex="-1" aria-labelledby="maintenanceModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-warning text-white">
                        <h5 class="modal-title" id="maintenanceModalLabel">
                            <i class="ri-tools-line me-2"></i>Maintenance Configuration Item
                        </h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <form action="{{ route('configuration-items.maintenance', $asset->id) }}" method="POST">
                        @csrf
                        <div class="modal-body">
                            <div class="alert alert-info">
                                <i class="ri-information-line me-2"></i>
                                Maintenance untuk <strong>{{ $configurationItem->name ?? $asset->nama_asset }}</strong>
                                dijadwalkan hari ini.
                                Silakan isi detail maintenance yang akan dilakukan.
                            </div>

                            <div class="mb-3">
                                <label for="start_time" class="form-label fw-medium">
                                    Waktu Mulai <span class="text-danger">*</span>
                                </label>
                                <input type="datetime-local"
                                    class="form-control @error('start_time') is-invalid @enderror" id="start_time"
                                    name="start_time" value="{{ old('start_time', now()->format('Y-m-d\\TH:i')) }}"
                                    required>
                                @error('start_time')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">
                                    @if ($configurationItem && $configurationItem->maintenance_date)
                                        Jadwal maintenance terjadwal:
                                        <strong>{{ $configurationItem->maintenance_date->format('d M Y') }}</strong><br>
                                        Isi tanggal <strong>sama</strong> dengan jadwal untuk maintenance
                                        <strong>periode</strong>,
                                        atau tanggal <strong>berbeda</strong> untuk maintenance <strong>insidental</strong>.
                                    @endif
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="end_time" class="form-label fw-medium">Waktu Selesai</label>
                                <input type="datetime-local" class="form-control @error('end_time') is-invalid @enderror"
                                    id="end_time" name="end_time" value="{{ old('end_time') }}">
                                @error('end_time')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Kosongkan jika maintenance masih berlangsung</div>
                            </div>

                            <div class="mb-3">
                                <label for="notes" class="form-label fw-medium">Catatan Maintenance</label>
                                <textarea class="form-control @error('notes') is-invalid @enderror" id="notes" name="notes" rows="4"
                                    placeholder="Jelaskan maintenance yang dilakukan, masalah yang ditemukan, atau tindakan perbaikan...">{{ old('notes') }}</textarea>
                                @error('notes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">
                                <i class="ri-close-line me-1"></i>Batal
                            </button>
                            <button type="submit" class="btn btn-warning">
                                <i class="ri-save-line me-1"></i>Simpan Maintenance
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto show maintenance modal if there are validation errors
            @if ($errors->any() && old('start_time'))
                $('#maintenanceModal').modal('show');
            @endif
        });
    </script>
@endpush
