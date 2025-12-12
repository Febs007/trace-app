@extends('layouts.app')

@section('title', 'Buat Configuration Item')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="ri-settings-3-line me-2"></i>Buat Configuration Item dari Asset
                        </h5>
                        <a href="{{ route('configuration-items.index') }}" class="btn btn-secondary btn-sm">
                            <i class="ri-arrow-left-line me-1"></i>Kembali
                        </a>
                    </div>

                    <div class="card-body">
                        <!-- Flash Messages -->
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('success') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="Close"></button>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                {{ session('error') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="Close"></button>
                            </div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <strong>Terjadi kesalahan validasi:</strong>
                                <ul class="mb-0 mt-2">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"
                                    aria-label="Close"></button>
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

                                                @if ($assetBarang->nilai_perolehan)
                                                    <div class="col-md-3 col-sm-6">
                                                        <div class="d-flex flex-column">
                                                            <span class="text-white-50 small">Nilai Perolehan</span>
                                                            <span class="fw-medium">Rp
                                                                {{ number_format($assetBarang->nilai_perolehan, 0, ',', '.') }}</span>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- CI Creation Form -->
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-transparent border-0 pb-0">
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                                        <i class="ri-settings-3-line text-primary"></i>
                                    </div>
                                    <h5 class="text-primary mb-0 fw-bold">Configuration Item Details</h5>
                                </div>
                            </div>

                            <div class="card-body pt-3">
                                <form action="{{ route('configuration-items.store') }}" method="POST"
                                    onsubmit="console.log('Form submitted'); return true;">
                                    @csrf
                                    <input type="hidden" name="asset_id" value="{{ $asset->id }}">

                                    <!-- Debug Info -->
                                    <div class="alert alert-info d-none" id="debug-info">
                                        <strong>Debug Info:</strong><br>
                                        Form Action: {{ route('configuration-items.store') }}<br>
                                        Asset ID: {{ $asset->id }}<br>
                                        CSRF Token: {{ csrf_token() }}
                                    </div>

                                    <!-- Basic Information Section -->
                                    <div class="mb-4">
                                        <h6 class="text-primary mb-3 fw-semibold">
                                            <i class="ri-information-line me-2"></i>Basic Information
                                        </h6>
                                        <!-- Name field -->
                                        <div class="mb-3">
                                            <label for="name" class="form-label fw-medium">Name (CI)</label>
                                            <input type="text"
                                                class="form-control border-start-0 @error('name') is-invalid @enderror"
                                                id="name" name="name" value="{{ old('name') }}"
                                                placeholder="Nama Configuration Item">
                                            @error('name')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="row g-3">
                                            <!-- Status -->
                                            <div class="col-md-6">
                                                <label for="status" class="form-label fw-medium">
                                                    Status CI <span class="text-danger">*</span>
                                                </label>
                                                <div class="input-group">
                                                    <select
                                                        class="form-control border-start-0 @error('status') is-invalid @enderror"
                                                        id="status_display" disabled>
                                                        <option value="active" selected>Active</option>
                                                    </select>
                                                    <!-- Hidden input untuk memastikan nilai terkirim -->
                                                    <input type="hidden" name="status" value="active">
                                                </div>
                                                @error('status')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <!-- Hostname -->
                                            <div class="col-md-6">
                                                <label for="hostname" class="form-label fw-medium">Hostname</label>
                                                <div class="input-group">

                                                    <input type="text"
                                                        class="form-control border-start-0 @error('hostname') is-invalid @enderror"
                                                        id="hostname" name="hostname" value="{{ old('hostname') }}"
                                                        placeholder="Masukkan hostname">
                                                </div>
                                                @error('hostname')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Network Information Section -->
                                    <div class="mb-4">
                                        <h6 class="text-primary mb-3 fw-semibold">
                                            <i class="ri-wifi-line me-2"></i>Network Information
                                        </h6>
                                        <div class="row g-3">
                                            <!-- IP Address -->
                                            <div class="col-md-6">
                                                <label for="ip_address" class="form-label fw-medium">IP Address</label>
                                                <div class="input-group">

                                                    <input type="text"
                                                        class="form-control border-start-0 @error('ip_address') is-invalid @enderror"
                                                        id="ip_address" name="ip_address"
                                                        value="{{ old('ip_address') }}"
                                                        placeholder="Contoh: 192.168.1.100">
                                                </div>
                                                @error('ip_address')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <!-- MAC Address -->
                                            <div class="col-md-6">
                                                <label for="mac_address" class="form-label fw-medium">MAC Address</label>
                                                <div class="input-group">

                                                    <input type="text"
                                                        class="form-control border-start-0 @error('mac_address') is-invalid @enderror"
                                                        id="mac_address" name="mac_address"
                                                        value="{{ old('mac_address') }}"
                                                        placeholder="Contoh: 00:1A:2B:3C:4D:5E">
                                                </div>
                                                @error('mac_address')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <!-- System Specifications Section -->
                                    <div class="mb-4">
                                        <h6 class="text-primary mb-3 fw-semibold">
                                            <i class="ri-cpu-line me-2"></i>System Specifications
                                        </h6>
                                        <div class="row g-3">
                                            <!-- OS Type -->
                                            <div class="col-md-6">
                                                <label for="os_type" class="form-label fw-medium">OS Type</label>
                                                <select class="form-control @error('os_type') is-invalid @enderror"
                                                    id="os_type" name="os_type">
                                                    <option value="">Pilih OS Type</option>
                                                    <option value="windows"
                                                        {{ old('os_type') === 'windows' ? 'selected' : '' }}>Windows
                                                    </option>
                                                    <option value="linux"
                                                        {{ old('os_type') === 'linux' ? 'selected' : '' }}>Linux</option>
                                                    <option value="other"
                                                        {{ old('os_type') === 'other' ? 'selected' : '' }}>Other</option>
                                                </select>
                                                @error('os_type')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <!-- OS Version -->
                                            <div class="col-md-6">
                                                <label for="os_version" class="form-label fw-medium">OS Version</label>
                                                <div class="input-group">

                                                    <input type="text"
                                                        class="form-control border-start-0 @error('os_version') is-invalid @enderror"
                                                        id="os_version" name="os_version"
                                                        value="{{ old('os_version') }}"
                                                        placeholder="Contoh: Windows 11 Pro">
                                                </div>
                                                @error('os_version')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                        </div>

                                        <div class="row g-3 mt-2">
                                            <!-- CPU -->
                                            <div class="col-md-6">
                                                <label for="cpu" class="form-label fw-medium">CPU</label>
                                                <div class="input-group">

                                                    <input type="text"
                                                        class="form-control border-start-0 @error('cpu') is-invalid @enderror"
                                                        id="cpu" name="cpu" value="{{ old('cpu') }}"
                                                        placeholder="Contoh: Intel Core i5-11400">
                                                </div>
                                                @error('cpu')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Hardware Information Section -->
                                    <div class="mb-4">
                                        <h6 class="text-primary mb-3 fw-semibold">
                                            <i class="ri-hard-drive-line me-2"></i>Hardware Information
                                        </h6>
                                        <div class="row g-3">
                                            <!-- RAM -->
                                            <div class="col-md-6">
                                                <label for="ram_gb" class="form-label fw-medium">RAM (GB)</label>
                                                <div class="input-group">

                                                    <input type="number"
                                                        class="form-control border-start-0 @error('ram_gb') is-invalid @enderror"
                                                        id="ram_gb" name="ram_gb" value="{{ old('ram_gb') }}"
                                                        min="0" placeholder="Contoh: 16">
                                                    <span class="input-group-text bg-light">GB</span>
                                                </div>
                                                @error('ram_gb')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <!-- Storage -->
                                            <div class="col-md-6">
                                                <label for="storage_gb" class="form-label fw-medium">Storage (GB)</label>
                                                <div class="input-group">

                                                    <input type="number"
                                                        class="form-control border-start-0 @error('storage_gb') is-invalid @enderror"
                                                        id="storage_gb" name="storage_gb"
                                                        value="{{ old('storage_gb') }}" min="0"
                                                        placeholder="Contoh: 512">
                                                    <span class="input-group-text bg-light">GB</span>
                                                </div>
                                                @error('storage_gb')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Additional Notes Section -->
                                    <div class="mb-4">
                                        <h6 class="text-primary mb-3 fw-semibold">
                                            <i class="ri-file-text-line me-2"></i>Additional Notes
                                        </h6>
                                        <div class="border rounded-3 p-1">
                                            <textarea class="form-control border-0 @error('notes') is-invalid @enderror" id="notes" name="notes"
                                                rows="10" placeholder="Masukkan catatan tambahan mengenai konfigurasi ini..." style="resize: vertical;">{{ old('notes') }}</textarea>
                                        </div>
                                        @error('notes')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Maintenance Schedule Section - Akan diatur saat edit oleh user OPD -->
                                    <div class="mb-4">
                                        <div class="alert alert-info">
                                            <i class="ri-information-line me-2"></i>
                                            <strong>Info:</strong> Jadwal maintenance akan diatur saat edit oleh user dengan
                                            role OPD.
                                        </div>
                                    </div>

                                    <!-- Submit Buttons -->
                                    <div class="border-top pt-4">
                                        <div class="d-flex justify-content-end gap-3">
                                            <a href="{{ route('configuration-items.index') }}"
                                                class="btn btn-outline-secondary px-4 mr-2">
                                                <i class="ri-close-line me-1"></i>Batal
                                            </a>
                                            <button type="submit" class="btn btn-primary px-4 ml-1">
                                                <i class="ri-save-line me-1"></i>Simpan Configuration Item
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Format MAC address input
                const macInput = document.getElementById('mac_address');
                if (macInput) {
                    macInput.addEventListener('input', function(e) {
                        let value = e.target.value.replace(/[^a-fA-F0-9]/g, '');
                        if (value.length > 12) value = value.substring(0, 12);

                        let formatted = '';
                        for (let i = 0; i < value.length; i += 2) {
                            if (i > 0) formatted += ':';
                            formatted += value.substring(i, i + 2);
                        }
                        e.target.value = formatted.toUpperCase();
                    });
                }

                // Validate IP Address format
                const ipInput = document.getElementById('ip_address');
                if (ipInput) {
                    ipInput.addEventListener('blur', function(e) {
                        const ipPattern =
                            /^(?:(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)\.){3}(?:25[0-5]|2[0-4][0-9]|[01]?[0-9][0-9]?)$/;
                        if (e.target.value && !ipPattern.test(e.target.value)) {
                            e.target.classList.add('is-invalid');
                            if (!e.target.nextElementSibling || !e.target.nextElementSibling.classList.contains(
                                    'invalid-feedback')) {
                                const feedback = document.createElement('div');
                                feedback.className = 'invalid-feedback';
                                feedback.textContent = 'Format IP address tidak valid';
                                e.target.parentNode.appendChild(feedback);
                            }
                        } else {
                            e.target.classList.remove('is-invalid');
                            const feedback = e.target.parentNode.querySelector('.invalid-feedback');
                            if (feedback && feedback.textContent === 'Format IP address tidak valid') {
                                feedback.remove();
                            }
                        }
                    });
                }

                // Form submission debugging
                const form = document.querySelector('form');
                if (form) {
                    form.addEventListener('submit', function(e) {
                        console.log('Form submission started');
                        console.log('Form data:', new FormData(form));

                        // Show debug info
                        const debugInfo = document.getElementById('debug-info');
                        if (debugInfo) {
                            debugInfo.classList.remove('d-none');
                        }

                        // Basic form validation (maintenance_period tidak lagi required)
                        console.log('Form validation passed');
                    });
                }
            });
        </script>
    @endpush
