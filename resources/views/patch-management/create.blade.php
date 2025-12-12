@extends('layouts.app')

@section('title', 'Buat Patch Job')

@push('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/select2-bootstrap-theme@0.1.0-beta.10/dist/select2-bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .form-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .form-section h5 {
            color: #495057;
            border-bottom: 2px solid #dee2e6;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .select2-container .select2-selection--single {
            height: calc(1.5em + 0.75rem + 2px);
        }

        .select2-container--bootstrap .select2-selection--single .select2-selection__rendered {
            line-height: calc(1.5em + 0.75rem);
        }

        .ci-card {
            border: 2px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .ci-card:hover {
            border-color: #007bff;
            background-color: #f8f9fa;
        }

        .ci-card.selected {
            border-color: #007bff;
            background-color: #e3f2fd;
        }

        .ci-grid {
            max-height: 400px;
            overflow-y: auto;
        }
    </style>
@endpush

@section('content')
    <section class="section">
        <div class="section-header">
            <div class="section-header-back">
                <a href="{{ route('patch-jobs.index') }}" class="btn btn-icon">
                    <i class="fas fa-arrow-left"></i>
                </a>
            </div>
            <h1><i class="fas fa-plus mr-2"></i>Buat Patch Job</h1>
            <div class="section-header-breadcrumb">
                <div class="breadcrumb-item"><a href="{{ route('patch-jobs.index') }}">Manajemen Patch</a></div>
                <div class="breadcrumb-item active">Buat Patch Job</div>
            </div>
        </div>

        <div class="section-body">
            <form action="{{ route('patch-jobs.store') }}" method="POST" id="patchJobForm">
                @csrf

                <div class="row">
                    <div class="col-md-8">
                        <!-- Basic Information -->
                        <div class="form-section">
                            <h5><i class="fas fa-info-circle mr-2"></i>Informasi Dasar Patch</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="patch_name">Nama Patch <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control @error('patch_name') is-invalid @enderror"
                                            id="patch_name" name="patch_name" value="{{ old('patch_name') }}" required>
                                        @error('patch_name')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="patch_version">Versi Patch / KB Number</label>
                                        <input type="text"
                                            class="form-control @error('patch_version') is-invalid @enderror"
                                            id="patch_version" name="patch_version" value="{{ old('patch_version') }}"
                                            placeholder="contoh: KB5000001, v2.1.0">
                                        @error('patch_version')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="patch_category">Kategori Patch <span
                                                class="text-danger">*</span></label>
                                        <select class="form-control @error('patch_category') is-invalid @enderror"
                                            id="patch_category" name="patch_category" required>
                                            <option value="">Pilih Kategori</option>
                                            <option value="security"
                                                {{ old('patch_category') === 'security' ? 'selected' : '' }}>Security
                                            </option>
                                            <option value="critical"
                                                {{ old('patch_category') === 'critical' ? 'selected' : '' }}>Critical
                                            </option>
                                            <option value="feature"
                                                {{ old('patch_category') === 'feature' ? 'selected' : '' }}>Feature</option>
                                        </select>
                                        @error('patch_category')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="vendor">Vendor <span class="text-danger">*</span></label>
                                        <select class="form-control @error('vendor') is-invalid @enderror" id="vendor"
                                            name="vendor" required>
                                            <option value="">Pilih Vendor</option>
                                            <option value="windows" {{ old('vendor') === 'windows' ? 'selected' : '' }}>
                                                Windows</option>
                                            <option value="linux" {{ old('vendor') === 'linux' ? 'selected' : '' }}>Linux
                                            </option>
                                            <option value="third_party"
                                                {{ old('vendor') === 'third_party' ? 'selected' : '' }}>Third Party
                                            </option>
                                        </select>
                                        @error('vendor')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="environment">Environment <span class="text-danger">*</span></label>
                                        <select class="form-control @error('environment') is-invalid @enderror"
                                            id="environment" name="environment" required>
                                            <option value="">Pilih Environment</option>
                                            <option value="production"
                                                {{ old('environment') === 'production' ? 'selected' : '' }}>Production
                                            </option>
                                            <option value="testing"
                                                {{ old('environment') === 'testing' ? 'selected' : '' }}>Testing</option>
                                            <option value="staging"
                                                {{ old('environment') === 'staging' ? 'selected' : '' }}>Staging</option>
                                        </select>
                                        @error('environment')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="release_note">Release Note</label>
                                <textarea class="form-control @error('release_note') is-invalid @enderror" id="release_note" name="release_note"
                                    rows="3" placeholder="Deskripsi singkat tentang patch ini...">{{ old('release_note') }}</textarea>
                                @error('release_note')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Scheduling -->
                        <div class="form-section">
                            <h5><i class="fas fa-calendar-alt mr-2"></i>Penjadwalan & Maintenance Window</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="start_time">Waktu Mulai <span class="text-danger">*</span></label>
                                        <input type="text"
                                            class="form-control datetime-picker @error('start_time') is-invalid @enderror"
                                            id="start_time" name="start_time" value="{{ old('start_time') }}" required>
                                        @error('start_time')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="end_time">Waktu Selesai <span class="text-danger">*</span></label>
                                        <input type="text"
                                            class="form-control datetime-picker @error('end_time') is-invalid @enderror"
                                            id="end_time" name="end_time" value="{{ old('end_time') }}" required>
                                        @error('end_time')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="estimated_duration">Estimasi Durasi (jam)</label>
                                        <input type="number"
                                            class="form-control @error('estimated_duration') is-invalid @enderror"
                                            id="estimated_duration" name="estimated_duration"
                                            value="{{ old('estimated_duration') }}" step="0.5" min="0"
                                            placeholder="contoh: 2.5">
                                        @error('estimated_duration')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6" id="estimated_downtime_group" style="display: none;">
                                    <div class="form-group">
                                        <label for="estimated_downtime">Estimasi Downtime</label>
                                        <input type="text"
                                            class="form-control @error('estimated_downtime') is-invalid @enderror"
                                            id="estimated_downtime" name="estimated_downtime"
                                            value="{{ old('estimated_downtime') }}" placeholder="contoh: 15 menit">
                                        @error('estimated_downtime')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="form-check">
                                    <input type="checkbox"
                                        class="form-check-input @error('allowed_downtime') is-invalid @enderror"
                                        id="allowed_downtime" name="allowed_downtime" value="1"
                                        {{ old('allowed_downtime') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="allowed_downtime">
                                        Diperbolehkan Downtime
                                    </label>
                                    @error('allowed_downtime')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Deployment Strategy -->
                        <div class="form-section">
                            <h5><i class="fas fa-cogs mr-2"></i>Strategi Deployment</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="rollout_method">Metode Rollout <span
                                                class="text-danger">*</span></label>
                                        <select class="form-control @error('rollout_method') is-invalid @enderror"
                                            id="rollout_method" name="rollout_method" required>
                                            <option value="full"
                                                {{ old('rollout_method') === 'full' ? 'selected' : '' }}>Full Deployment
                                            </option>
                                            <option value="staged"
                                                {{ old('rollout_method') === 'staged' ? 'selected' : '' }}>Staged Rollout
                                            </option>
                                        </select>
                                        @error('rollout_method')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="batch_size">Ukuran Batch</label>
                                        <input type="number"
                                            class="form-control @error('batch_size') is-invalid @enderror"
                                            id="batch_size" name="batch_size" value="{{ old('batch_size') }}"
                                            min="1" placeholder="contoh: 10">
                                        <small class="form-text text-muted">Kosongkan untuk full deployment</small>
                                        @error('batch_size')
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="form-check">
                                    <input type="checkbox"
                                        class="form-check-input @error('auto_retry') is-invalid @enderror"
                                        id="auto_retry" name="auto_retry" value="1"
                                        {{ old('auto_retry') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="auto_retry">
                                        Auto Retry pada Kegagalan
                                    </label>
                                    @error('auto_retry')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="prerequisite_patch_id">Prerequisite Patch</label>
                                <select class="form-control select2 @error('prerequisite_patch_id') is-invalid @enderror"
                                    id="prerequisite_patch_id" name="prerequisite_patch_id">
                                    <option value="">Tidak ada</option>
                                    @foreach ($prerequisitePatches as $patch)
                                        <option value="{{ $patch->id }}"
                                            {{ old('prerequisite_patch_id') == $patch->id ? 'selected' : '' }}>
                                            {{ $patch->patch_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('prerequisite_patch_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Checklists -->
                        <div class="form-section">
                            <h5><i class="fas fa-list-check mr-2"></i>Checklist & Prosedur</h5>
                            <div class="form-group">
                                <label for="pre_patch_checklist">Pre-Patch Checklist</label>
                                <textarea class="form-control @error('pre_patch_checklist') is-invalid @enderror" id="pre_patch_checklist"
                                    name="pre_patch_checklist" rows="4" placeholder="Daftar hal yang harus dicek sebelum patch...">{{ old('pre_patch_checklist') }}</textarea>
                                @error('pre_patch_checklist')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="post_patch_checklist">Post-Patch Checklist</label>
                                <textarea class="form-control @error('post_patch_checklist') is-invalid @enderror" id="post_patch_checklist"
                                    name="post_patch_checklist" rows="4" placeholder="Daftar hal yang harus dicek setelah patch...">{{ old('post_patch_checklist') }}</textarea>
                                @error('post_patch_checklist')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="rollback_plan">Rencana Rollback</label>
                                <textarea class="form-control @error('rollback_plan') is-invalid @enderror" id="rollback_plan" name="rollback_plan"
                                    rows="4" placeholder="Langkah-langkah rollback jika terjadi masalah...">{{ old('rollback_plan') }}</textarea>
                                @error('rollback_plan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="form-group">
                                <label for="additional_notes">Catatan Tambahan</label>
                                <textarea class="form-control @error('additional_notes') is-invalid @enderror" id="additional_notes"
                                    name="additional_notes" rows="3" placeholder="Catatan atau informasi tambahan...">{{ old('additional_notes') }}</textarea>
                                @error('additional_notes')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <!-- Target Selection -->
                        <div class="form-section">
                            <h5><i class="fas fa-bullseye mr-2"></i>Target Configuration Items</h5>

                            <div class="form-group">
                                <label>Pilih Configuration Item</label>
                                <select class="form-control select2" id="ci-search" multiple="multiple"
                                    data-placeholder="Pilih CI yang akan di-patch...">
                                    @foreach ($configurationItems as $ci)
                                        <option value="{{ $ci->id }}" data-hostname="{{ $ci->hostname }}"
                                            data-ip="{{ $ci->ip_address }}" data-os="{{ $ci->os_version }}"
                                            {{ in_array($ci->id, old('target_ci_ids', [])) ? 'selected' : '' }}>
                                            {{ $ci->name ?? ($ci->hostname ?? 'CI-' . $ci->id) }}
                                            @if ($ci->ip_address)
                                                ({{ $ci->ip_address }})
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">Pilih satu atau lebih CI untuk diterapkan patch</small>
                            </div>



                            <!-- Selected CIs will be displayed here -->
                            <div id="selected-ci-display" class="mt-3" style="display: none;">
                                <h6>CI yang Dipilih:</h6>
                                <div id="selected-ci-list" class="list-group list-group-flush">
                                </div>
                            </div>

                            <!-- Hidden inputs for selected CI IDs -->
                            <div id="hidden-ci-inputs">
                            </div>

                            @error('target_ci_ids')
                                <div class="text-danger mt-2">{{ $message }}</div>
                            @enderror

                            <div class="mt-3">
                                <small class="text-muted">
                                    <span id="selected-count">0</span> CI terpilih
                                </small>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="form-section">
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="fas fa-save"></i> Simpan Patch Job
                                </button>
                                <a href="{{ route('patch-jobs.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Batal
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        $(document).ready(function() {
            // Initialize Select2
            $('.select2').select2({
                theme: 'bootstrap'
            });

            // Initialize datetime pickers
            $('.datetime-picker').flatpickr({
                enableTime: true,
                dateFormat: "Y-m-d H:i",
                time_24hr: true,
                minDate: "today"
            });

            // CI Selection functionality
            let selectedCIs = [];

            function updateSelectedCount() {
                const count = $('#ci-search').val() ? $('#ci-search').val().length : 0;
                $('#selected-count').text(count);
            }

            // Update count on page load
            updateSelectedCount();

            // CI card click handler
            $('.ci-card').on('click', function(e) {
                if (e.target.type !== 'checkbox') {
                    const checkbox = $(this).find('.ci-checkbox');
                    checkbox.prop('checked', !checkbox.prop('checked')).trigger('change');
                }
            });

            // Initialize selected CIs on page load
            updateSelectedCIs();
            updateSelectedCount();

            // Initialize Select2 for CI selection
            $('#ci-search').select2({
                placeholder: 'Pilih CI yang akan di-patch...',
                allowClear: true,
                width: '100%'
            });

            // Handle CI selection with Select2
            $('#ci-search').on('change', function() {
                updateSelectedCIs();
                updateSelectedCount();
            });

            function updateSelectedCIs() {
                const selectedOptions = $('#ci-search').select2('data');
                const selectedDisplay = $('#selected-ci-display');
                const selectedList = $('#selected-ci-list');
                const hiddenInputs = $('#hidden-ci-inputs');

                // Clear previous content
                selectedList.empty();
                hiddenInputs.empty();

                if (selectedOptions.length > 0) {
                    selectedDisplay.show();

                    selectedOptions.forEach(function(option) {
                        // Add to display list
                        const hostname = $(option.element).data('hostname') || 'N/A';
                        const ip = $(option.element).data('ip') || 'N/A';
                        const os = $(option.element).data('os') || 'N/A';

                        selectedList.append(`
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>${option.text}</strong><br>
                                    <small class="text-muted">
                                        <i class="fas fa-server"></i> ${hostname} | 
                                        <i class="fas fa-network-wired"></i> ${ip} | 
                                        <i class="fas fa-desktop"></i> ${os}
                                    </small>
                                </div>
                                <span class="badge badge-primary">Selected</span>
                            </div>
                        `);

                        // Add hidden input
                        hiddenInputs.append(
                            `<input type="hidden" name="target_ci_ids[]" value="${option.id}" />`);
                    });
                } else {
                    selectedDisplay.hide();
                }
            }

            // Rollout method change handler
            $('#rollout_method').on('change', function() {
                const batchSizeGroup = $('#batch_size').closest('.form-group');
                if ($(this).val() === 'staged') {
                    batchSizeGroup.show();
                    $('#batch_size').prop('required', true);
                } else {
                    batchSizeGroup.hide();
                    $('#batch_size').prop('required', false);
                }
            });

            // Initialize rollout method visibility
            $('#rollout_method').trigger('change');

            // Toggle estimated downtime field based on allowed downtime checkbox
            $('#allowed_downtime').on('change', function() {
                const downtimeGroup = $('#estimated_downtime_group');
                if ($(this).is(':checked')) {
                    downtimeGroup.show();
                } else {
                    downtimeGroup.hide();
                    $('#estimated_downtime').val(''); // Clear value when hidden
                }
            });

            // Initialize downtime field visibility on page load
            $('#allowed_downtime').trigger('change');

            // Form validation
            $('#patchJobForm').on('submit', function(e) {
                const selectedCIs = $('#ci-search').val() ? $('#ci-search').val().length : 0;

                if (selectedCIs === 0) {
                    e.preventDefault();
                    alert('Pilih minimal satu Configuration Item sebagai target.');
                    return false;
                }

                // Validate datetime
                const startTime = new Date($('#start_time').val());
                const endTime = new Date($('#end_time').val());

                if (startTime >= endTime) {
                    e.preventDefault();
                    alert('Waktu selesai harus lebih besar dari waktu mulai.');
                    return false;
                }
            });

            // Auto-calculate duration
            $('#start_time, #end_time').on('change', function() {
                const startTime = $('#start_time').val();
                const endTime = $('#end_time').val();

                if (startTime && endTime) {
                    const start = new Date(startTime);
                    const end = new Date(endTime);
                    const diffMs = end - start;
                    const diffHours = diffMs / (1000 * 60 * 60);

                    if (diffHours > 0) {
                        $('#estimated_duration').val(diffHours.toFixed(1));
                    }
                }
            });
        });
    </script>
@endpush
