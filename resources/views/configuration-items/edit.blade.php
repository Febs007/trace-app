@extends('layouts.app')

@section('title', 'Edit Configuration Item')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card border-0">
                    <div class="card-header d-flex justify-content-between align-items-center bg-transparent">
                        <h5 class="card-title mb-0">
                            <i class="ri-edit-line me-2"></i>Edit Configuration Item dari Asset
                        </h5>
                        <div>
                            <a href="{{ route('configuration-items.show', $asset->id) }}"
                                class="btn btn-secondary btn-sm me-2">
                                <i class="ri-eye-line me-1"></i>Lihat Detail
                            </a>
                            <a href="{{ route('configuration-items.index') }}" class="btn btn-secondary btn-sm">
                                <i class="ri-arrow-left-line me-1"></i>Kembali
                            </a>
                        </div>
                    </div>

                    <div class="card-body">
                        <!-- Flash Messages -->
                        @if (session('success'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('success') }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif

                        @if (session('error'))
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                {{ session('error') }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif

                        @if (session('debug'))
                            <div class="alert alert-info alert-dismissible fade show" role="alert">
                                <strong>Debug:</strong> {{ session('debug') }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif

                        <!-- Asset Information (gradient) -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <div class="card border-0"
                                    style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                    <div class="card-body text-white">
                                        <h5 class="card-title text-white mb-3">
                                            <i class="ri-information-line me-2"></i>Informasi Dasar Asset
                                        </h5>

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

                        <!-- CI Edit Form (match create layout) -->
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
                                <form action="{{ route('configuration-items.update', $asset->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')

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
                                                id="name" name="name"
                                                value="{{ old('name', $configurationItem->name) }}"
                                                placeholder="Nama Configuration Item">
                                            @error('name')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="row g-3">
                                            <!-- Status -->
                                            <div class="col-md-6">
                                                <label for="status" class="form-label fw-medium">Status CI <span
                                                        class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <select
                                                        class="form-control border-start-0 @error('status') is-invalid @enderror"
                                                        id="status" name="status" required disabled>
                                                        <option value="active" selected>Active</option>
                                                    </select>
                                                    <!-- Hidden input untuk memastikan nilai terkirim -->
                                                    <input type="hidden" name="status"
                                                        value="{{ old('status', $configurationItem->status ?? 'active') }}">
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
                                                        id="hostname" name="hostname"
                                                        value="{{ old('hostname', $configurationItem->hostname) }}"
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
                                                        value="{{ old('ip_address', $configurationItem->ip_address) }}"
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
                                                        value="{{ old('mac_address', $configurationItem->mac_address) }}"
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
                                                        {{ old('os_type', $configurationItem->os_type) === 'windows' ? 'selected' : '' }}>
                                                        Windows</option>
                                                    <option value="linux"
                                                        {{ old('os_type', $configurationItem->os_type) === 'linux' ? 'selected' : '' }}>
                                                        Linux</option>
                                                    <option value="other"
                                                        {{ old('os_type', $configurationItem->os_type) === 'other' ? 'selected' : '' }}>
                                                        Other</option>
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
                                                        value="{{ old('os_version', $configurationItem->os_version) }}"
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
                                                        id="cpu" name="cpu"
                                                        value="{{ old('cpu', $configurationItem->cpu) }}"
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
                                                        id="ram_gb" name="ram_gb"
                                                        value="{{ old('ram_gb', $configurationItem->ram_gb) }}"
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
                                                        value="{{ old('storage_gb', $configurationItem->storage_gb) }}"
                                                        min="0" placeholder="Contoh: 512">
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
                                                rows="10" placeholder="Masukkan catatan tambahan mengenai konfigurasi ini..." style="resize: vertical;">{{ old('notes', $configurationItem->notes) }}</textarea>
                                        </div>
                                        @error('notes')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <!-- Maintenance Schedule Section - Hanya untuk role OPD -->
                                    @if (auth()->user() && auth()->user()->hasRole('admin dinas'))
                                        <div class="mb-4">
                                            <h6 class="text-primary mb-3 fw-semibold">
                                                <i class="ri-calendar-check-line me-2"></i>Jadwal Maintenance
                                            </h6>
                                            <div class="row g-3">
                                                <div class="col-md-12">
                                                    <label for="maintenance_period" class="form-label fw-medium">Periode
                                                        Maintenance
                                                        <span class="text-muted">(opsional)</span>
                                                    </label>
                                                    <select
                                                        class="form-control @error('maintenance_period') is-invalid @enderror"
                                                        id="maintenance_period" name="maintenance_period">
                                                        <option value=""
                                                            {{ old('maintenance_period', $configurationItem->maintenance_period) == '' ? 'selected' : '' }}>
                                                            Pilih Periode</option>
                                                        <option value="weekly"
                                                            {{ old('maintenance_period', $configurationItem->maintenance_period) == 'weekly' ? 'selected' : '' }}>
                                                            Mingguan</option>
                                                        <option value="monthly"
                                                            {{ old('maintenance_period', $configurationItem->maintenance_period) == 'monthly' ? 'selected' : '' }}>
                                                            Bulanan</option>
                                                    </select>
                                                    @error('maintenance_period')
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                    <div class="form-text">
                                                        <i class="ri-information-line me-1"></i>
                                                        Sistem akan otomatis menjadwalkan maintenance dan menghindari
                                                        konflik dengan RFC atau maintenance CI lain dari dinas yang sama.
                                                    </div>
                                                </div>

                                                @if ($configurationItem->maintenance_date)
                                                    <div class="col-md-6">
                                                        <label class="form-label fw-medium">Jadwal Maintenance
                                                            Berikutnya</label>
                                                        <div class="form-control-plaintext bg-light p-2 rounded">
                                                            <i class="ri-calendar-line me-2 text-primary"></i>
                                                            {{ $configurationItem->maintenance_date->format('d M Y') }}
                                                            @if ($configurationItem->isMaintenanceOverdue())
                                                                <span class="badge bg-danger ms-2">Overdue</span>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>

                                            @if ($configurationItem->maintenance_period)
                                                <div class="alert alert-warning mt-3">
                                                    <i class="ri-alert-line me-2"></i>
                                                    <strong>Perhatian:</strong> Jika Anda mengubah periode maintenance,
                                                    sistem akan:
                                                    <ul class="mb-0 mt-2">
                                                        <li>Menghitung ulang jadwal maintenance berdasarkan periode baru
                                                        </li>
                                                        <li>Menghindari konflik dengan RFC atau maintenance CI lain dari
                                                            dinas yang sama</li>
                                                        <li>Otomatis menambahkan jadwal ke kalender maintenance</li>
                                                    </ul>
                                                </div>
                                            @endif
                                        </div>
                                    @else
                                        <div class="mb-4">
                                            <div class="alert alert-info">
                                                <i class="ri-lock-line me-2"></i>
                                                <strong>Akses Terbatas:</strong> Hanya user dengan role Admin Dinas yang
                                                dapat
                                                mengatur jadwal maintenance.
                                                @if ($configurationItem->maintenance_period)
                                                    <br><br>
                                                    <strong>Periode Saat Ini:</strong>
                                                    {{ $configurationItem->maintenance_period_label }}
                                                    @if ($configurationItem->maintenance_date)
                                                        <br><strong>Jadwal Berikutnya:</strong>
                                                        {{ $configurationItem->maintenance_date->format('d M Y') }}
                                                    @endif
                                                @endif
                                            </div>
                                        </div>
                                    @endif

                                    <!-- Submit Buttons -->
                                    <div class="border-top pt-4">
                                        <div class="d-flex justify-content-end gap-3">
                                            <a href="{{ route('configuration-items.index') }}"
                                                class="btn btn-outline-secondary px-4 mr-2">
                                                <i class="ri-close-line me-1"></i>Batal
                                            </a>
                                            <button type="submit" class="btn btn-primary px-4 ml-1"
                                                onclick="console.log('Form submit clicked');">
                                                <i class="ri-save-line me-1"></i>Perbarui Configuration Item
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
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Debug form submission
            const form = document.querySelector('form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    console.log('Form is being submitted');
                    console.log('Form action:', form.action);
                    console.log('Form method:', form.method);

                    alert('Form sedang disubmit. Cek console untuk detail.');

                    // Let the form submit normally
                    // e.preventDefault(); // Remove this to allow submission
                });
            }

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
        });
    </script>
@endpush
