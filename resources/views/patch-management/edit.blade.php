@extends('layouts.app')

@section('title', 'Edit Patch Job')

@push('css')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .form-section {
            background: white;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #007bff;
        }

        .form-section h5 {
            color: #495057;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e9ecef;
        }

        .select2-container--default .select2-selection--single {
            height: 38px;
            border: 1px solid #ced4da;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
            padding-left: 12px;
        }

        .select2-container--default .select2-selection--multiple {
            min-height: 38px;
            border: 1px solid #ced4da;
        }

        .ci-search-container {
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            background: #f8f9fa;
        }

        .ci-item {
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 10px;
            margin-bottom: 8px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .ci-item:hover {
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            border-color: #007bff;
        }

        .ci-item.selected {
            background: #e7f3ff;
            border-color: #007bff;
        }

        .selected-targets {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 15px;
            min-height: 100px;
        }

        .target-badge {
            display: inline-block;
            background: #007bff;
            color: white;
            padding: 5px 10px;
            border-radius: 15px;
            margin: 2px;
            font-size: 12px;
        }

        .target-badge .remove {
            margin-left: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        .form-help {
            font-size: 12px;
            color: #6c757d;
            margin-top: 4px;
        }
    </style>
@endpush

@section('content')
    <section class="section">
        <div class="section-header">
            <div class="section-header-back">
                <a href="{{ route('patch-jobs.show', $patchJob) }}" class="btn btn-icon">
                    <i class="fas fa-arrow-left"></i>
                </a>
            </div>
            <h1><i class="fas fa-edit mr-2"></i>Edit Patch Job</h1>
            <div class="section-header-breadcrumb">
                <div class="breadcrumb-item"><a href="{{ route('patch-jobs.index') }}">Manajemen Patch</a></div>
                <div class="breadcrumb-item"><a
                        href="{{ route('patch-jobs.show', $patchJob) }}">{{ $patchJob->patch_name }}</a></div>
                <div class="breadcrumb-item active">Edit</div>
            </div>
        </div>

        <form action="{{ route('patch-jobs.update', $patchJob) }}" method="POST" id="patchJobForm">
            @csrf
            @method('PUT')

            <!-- Basic Information Section -->
            <div class="form-section">
                <h5><i class="fas fa-info-circle text-primary mr-2"></i>Informasi Dasar</h5>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="patch_name">Nama Patch <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('patch_name') is-invalid @enderror"
                                id="patch_name" name="patch_name" value="{{ old('patch_name', $patchJob->patch_name) }}"
                                required>
                            @error('patch_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="patch_version">Versi Patch</label>
                            <input type="text" class="form-control @error('patch_version') is-invalid @enderror"
                                id="patch_version" name="patch_version"
                                value="{{ old('patch_version', $patchJob->patch_version) }}">
                            @error('patch_version')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="patch_category">Kategori Patch <span class="text-danger">*</span></label>
                            <select class="form-control select2 @error('patch_category') is-invalid @enderror"
                                id="patch_category" name="patch_category" required>
                                <option value="">Pilih Kategori</option>
                                <option value="security"
                                    {{ old('patch_category', $patchJob->patch_category) === 'security' ? 'selected' : '' }}>
                                    Security</option>
                                <option value="critical"
                                    {{ old('patch_category', $patchJob->patch_category) === 'critical' ? 'selected' : '' }}>
                                    Critical</option>
                                <option value="feature"
                                    {{ old('patch_category', $patchJob->patch_category) === 'feature' ? 'selected' : '' }}>
                                    Feature</option>
                            </select>
                            @error('patch_category')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="vendor">Vendor <span class="text-danger">*</span></label>
                            <select class="form-control select2 @error('vendor') is-invalid @enderror" id="vendor"
                                name="vendor" required>
                                <option value="">Pilih Vendor</option>
                                <option value="windows"
                                    {{ old('vendor', $patchJob->vendor) === 'windows' ? 'selected' : '' }}>Windows
                                </option>
                                <option value="linux"
                                    {{ old('vendor', $patchJob->vendor) === 'linux' ? 'selected' : '' }}>Linux</option>
                                <option value="third_party"
                                    {{ old('vendor', $patchJob->vendor) === 'third_party' ? 'selected' : '' }}>Third Party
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
                            <select class="form-control select2 @error('environment') is-invalid @enderror" id="environment"
                                name="environment" required>
                                <option value="">Pilih Environment</option>
                                <option value="production"
                                    {{ old('environment', $patchJob->environment) === 'production' ? 'selected' : '' }}>
                                    Production</option>
                                <option value="testing"
                                    {{ old('environment', $patchJob->environment) === 'testing' ? 'selected' : '' }}>
                                    Testing</option>
                                <option value="staging"
                                    {{ old('environment', $patchJob->environment) === 'staging' ? 'selected' : '' }}>
                                    Staging</option>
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
                        rows="3" placeholder="Deskripsi singkat tentang patch ini...">{{ old('release_note', $patchJob->release_note) }}</textarea>
                    @error('release_note')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <!-- Scheduling Section -->
            <div class="form-section">
                <h5><i class="fas fa-calendar-alt text-primary mr-2"></i>Penjadwalan</h5>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="start_time">Waktu Mulai <span class="text-danger">*</span></label>
                            <input type="text"
                                class="form-control datetime-picker @error('start_time') is-invalid @enderror"
                                id="start_time" name="start_time"
                                value="{{ old('start_time', $patchJob->start_time->format('Y-m-d H:i')) }}" required>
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
                                id="end_time" name="end_time"
                                value="{{ old('end_time', $patchJob->end_time->format('Y-m-d H:i')) }}" required>
                            @error('end_time')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="estimated_duration">Estimasi Durasi (menit)</label>
                            <input type="number" class="form-control @error('estimated_duration') is-invalid @enderror"
                                id="estimated_duration" name="estimated_duration"
                                value="{{ old('estimated_duration', $patchJob->estimated_duration) }}" min="1">
                            <div class="form-help">Durasi estimasi dalam menit</div>
                            @error('estimated_duration')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="estimated_downtime">Estimasi Downtime (menit)</label>
                            <input type="text" class="form-control @error('estimated_downtime') is-invalid @enderror"
                                id="estimated_downtime" name="estimated_downtime"
                                value="{{ old('estimated_downtime', $patchJob->estimated_downtime) }}">
                            <div class="form-help">Downtime yang diperkirakan dalam menit</div>
                            @error('estimated_downtime')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                </div>

                <div class="form-group">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input @error('allowed_downtime') is-invalid @enderror"
                            id="allowed_downtime" name="allowed_downtime" value="1"
                            {{ old('allowed_downtime', $patchJob->allowed_downtime) ? 'checked' : '' }}>
                        <label class="form-check-label" for="allowed_downtime">
                            Patch ini memerlukan downtime sistem
                        </label>
                        @error('allowed_downtime')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Deployment Strategy Section -->
            <div class="form-section">
                <h5><i class="fas fa-cogs text-primary mr-2"></i>Strategi Deployment</h5>
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="rollout_method">Metode Rollout <span class="text-danger">*</span></label>
                            <select class="form-control select2 @error('rollout_method') is-invalid @enderror"
                                id="rollout_method" name="rollout_method" required>
                                <option value="">Pilih Metode</option>
                                <option value="full"
                                    {{ old('rollout_method', $patchJob->rollout_method) === 'full' ? 'selected' : '' }}>
                                    Full Rollout</option>
                                <option value="staged"
                                    {{ old('rollout_method', $patchJob->rollout_method) === 'staged' ? 'selected' : '' }}>
                                    Staged Rollout</option>
                            </select>
                            @error('rollout_method')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                    <div class="col-md-6" id="batch_size_group"
                        style="{{ old('rollout_method', $patchJob->rollout_method) === 'staged' ? '' : 'display: none;' }}">
                        <div class="form-group">
                            <label for="batch_size">Ukuran Batch</label>
                            <input type="number" class="form-control @error('batch_size') is-invalid @enderror"
                                id="batch_size" name="batch_size" value="{{ old('batch_size', $patchJob->batch_size) }}"
                                min="1">
                            <div class="form-help">Jumlah target per batch untuk staged rollout</div>
                            @error('batch_size')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input @error('auto_retry') is-invalid @enderror"
                            id="auto_retry" name="auto_retry" value="1"
                            {{ old('auto_retry', $patchJob->auto_retry) ? 'checked' : '' }}>
                        <label class="form-check-label" for="auto_retry">
                            Auto retry jika deployment gagal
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
                                {{ old('prerequisite_patch_id', $patchJob->prerequisite_patch_id) == $patch->id ? 'selected' : '' }}>
                                {{ $patch->patch_name }}
                            </option>
                        @endforeach
                    </select>
                    @error('prerequisite_patch_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <!-- Checklists and Documentation Section -->
            <div class="form-section">
                <h5><i class="fas fa-list-check text-primary mr-2"></i>Checklist & Prosedur</h5>
                <div class="form-group">
                    <label for="pre_patch_checklist">Pre-Patch Checklist</label>
                    <textarea class="form-control @error('pre_patch_checklist') is-invalid @enderror" id="pre_patch_checklist"
                        name="pre_patch_checklist" rows="4" placeholder="Daftar hal yang harus dicek sebelum patch...">{{ old('pre_patch_checklist', $patchJob->pre_patch_checklist) }}</textarea>
                    @error('pre_patch_checklist')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="post_patch_checklist">Post-Patch Checklist</label>
                    <textarea class="form-control @error('post_patch_checklist') is-invalid @enderror" id="post_patch_checklist"
                        name="post_patch_checklist" rows="4" placeholder="Daftar hal yang harus dicek setelah patch...">{{ old('post_patch_checklist', $patchJob->post_patch_checklist) }}</textarea>
                    @error('post_patch_checklist')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="rollback_plan">Rencana Rollback</label>
                    <textarea class="form-control @error('rollback_plan') is-invalid @enderror" id="rollback_plan" name="rollback_plan"
                        rows="4" placeholder="Langkah-langkah rollback jika terjadi masalah...">{{ old('rollback_plan', $patchJob->rollback_plan) }}</textarea>
                    @error('rollback_plan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="additional_notes">Catatan Tambahan</label>
                    <textarea class="form-control @error('additional_notes') is-invalid @enderror" id="additional_notes"
                        name="additional_notes" rows="3" placeholder="Catatan atau informasi tambahan...">{{ old('additional_notes', $patchJob->additional_notes) }}</textarea>
                    @error('additional_notes')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <!-- Target Configuration Items (Only if deployment hasn't started) -->
            @if ($patchJob->start_time > now() || in_array($patchJob->overall_status, ['no_targets', 'staged']))
                <div class="form-section">
                    <h5><i class="fas fa-server text-primary mr-2"></i>Target Configuration Items</h5>

                    <div class="form-group">
                        <label>Pilih Configuration Item</label>
                        <select class="form-control select2" id="ci-search" multiple="multiple"
                            data-placeholder="Pilih CI yang akan di-patch...">
                            @foreach ($configurationItems as $ci)
                                <option value="{{ $ci->id }}" data-hostname="{{ $ci->hostname }}"
                                    data-ip="{{ $ci->ip_address }}" data-os="{{ $ci->os_version }}"
                                    {{ in_array($ci->id, $selectedCiIds) ? 'selected' : '' }}>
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
                    <div id="target_ci_inputs">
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
            @else
                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-2"></i>
                    Target CI tidak dapat diubah karena deployment sudah dimulai.
                    Saat ini ada <strong>{{ $patchJob->targets->count() }}</strong> target yang terkonfigurasi.
                </div>
            @endif

            <!-- Submit Buttons -->
            <div class="form-section">
                <div class="row">
                    <div class="col-md-12 text-right">
                        <a href="{{ route('patch-jobs.show', $patchJob) }}" class="btn btn-secondary mr-2">
                            <i class="fas fa-times mr-1"></i>Batal
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save mr-1"></i>Update Patch Job
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </section>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        $(document).ready(function() {
            // Initialize Select2
            $('.select2').select2({
                theme: 'bootstrap4',
                width: '100%'
            });

            // Initialize DateTime Picker
            $('.datetime-picker').flatpickr({
                enableTime: true,
                dateFormat: 'Y-m-d H:i',
                time_24hr: true,
                minuteIncrement: 15
            });

            // Toggle batch size field based on rollout method
            $('#rollout_method').change(function() {
                const batchSizeGroup = $('#batch_size');
                if ($(this).val() === 'staged') {
                    $('#batch_size_group').show();
                    batchSizeGroup.prop('required', true);
                } else {
                    $('#batch_size_group').hide();
                    batchSizeGroup.prop('required', false);
                }
            });

            // Initialize rollout method visibility on page load
            $('#rollout_method').trigger('change');

            // CI Selection functionality
            function updateSelectedCount() {
                const count = $('#ci-search').val() ? $('#ci-search').val().length : 0;
                $('#selected-count').text(count);
            }

            // Update count on page load
            updateSelectedCount();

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
                const hiddenInputs = $('#target_ci_inputs');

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

            // Form validation
            $('#patchJobForm').submit(function(e) {
                const startTime = new Date($('#start_time').val());
                const endTime = new Date($('#end_time').val());

                if (endTime <= startTime) {
                    e.preventDefault();
                    alert('Waktu selesai harus lebih besar dari waktu mulai');
                    return false;
                }

                return true;
            });
        });
    </script>
@endpush
