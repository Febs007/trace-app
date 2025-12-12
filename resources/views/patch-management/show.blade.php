@extends('layouts.app')

@section('title', $patchJob->patch_name)

@push('css')
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css">
    <style>
        .patch-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
        }

        .stats-widget {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-left: 4px solid;
            margin-bottom: 20px;
        }

        .stats-widget.success {
            border-left-color: #28a745;
        }

        .stats-widget.warning {
            border-left-color: #ffc107;
        }

        .stats-widget.danger {
            border-left-color: #dc3545;
        }

        .stats-widget.info {
            border-left-color: #17a2b8;
        }

        .stats-widget.secondary {
            border-left-color: #6c757d;
        }

        .progress-circle {
            width: 120px;
            height: 120px;
            margin: 0 auto;
        }

        .target-card {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }

        .target-card:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .activity-item {
            border-left: 3px solid #dee2e6;
            padding-left: 15px;
            margin-bottom: 15px;
            position: relative;
        }

        .activity-item::before {
            content: '';
            position: absolute;
            left: -6px;
            top: 5px;
            width: 8px;
            height: 8px;
            background: #dee2e6;
            border-radius: 50%;
        }

        .activity-item.success::before {
            background: #28a745;
        }

        .activity-item.warning::before {
            background: #ffc107;
        }

        .activity-item.danger::before {
            background: #dc3545;
        }

        .activity-item.info::before {
            background: #17a2b8;
        }

        .control-panel {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }

        .patch-info-table th {
            background: #f8f9fa;
            border: none;
            font-weight: 600;
        }

        .patch-info-table td {
            border: none;
            padding: 12px;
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
            <h1><i class="fas fa-download mr-2"></i>Detail Patch Job</h1>
            <div class="section-header-breadcrumb">
                <div class="breadcrumb-item"><a href="{{ route('patch-jobs.index') }}">Manajemen Patch</a></div>
                <div class="breadcrumb-item active">{{ $patchJob->patch_name }}</div>
            </div>
        </div>

        <!-- Flash Messages -->
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle mr-2"></i>{{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @if (session('warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-triangle mr-2"></i>{{ session('warning') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        @if (session('info'))
            <div class="alert alert-info alert-dismissible fade show" role="alert">
                <i class="fas fa-info-circle mr-2"></i>{{ session('info') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <!-- Patch Header -->
        <div class="patch-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-2">{{ $patchJob->patch_name }}</h2>
                    <div class="d-flex flex-wrap mb-3">
                        <span
                            class="badge badge-{{ $patchJob->patch_category === 'security' ? 'danger' : ($patchJob->patch_category === 'critical' ? 'warning' : 'success') }} mr-2 mb-1">
                            {{ ucfirst($patchJob->patch_category) }}
                        </span>
                        <span class="badge badge-light mr-2 mb-1">
                            <i class="fas fa-server mr-1"></i>{{ ucfirst($patchJob->vendor) }}
                        </span>
                        <span class="badge badge-light mr-2 mb-1">
                            <i class="fas fa-globe mr-1"></i>{{ ucfirst($patchJob->environment) }}
                        </span>
                        @if ($patchJob->patch_version)
                            <span class="badge badge-light mb-1">
                                <i class="fas fa-tag mr-1"></i>{{ $patchJob->patch_version }}
                            </span>
                        @endif
                    </div>
                    <div class="text-white-50">
                        <i class="fas fa-clock mr-1"></i>
                        {{ $patchJob->start_time->format('d/m/Y H:i') }} - {{ $patchJob->end_time->format('d/m/Y H:i') }}
                        @if ($patchJob->formatted_duration)
                            ({{ $patchJob->formatted_duration }})
                        @endif
                    </div>
                </div>
                <div class="col-md-4 text-center">
                    <div class="progress-circle">
                        <canvas id="progressChart" width="120" height="120"></canvas>
                    </div>
                    <div class="mt-2">
                        <h4 class="mb-0">{{ $patchJob->progress_percentage }}%</h4>
                        <small class="text-white-50">Progress</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Statistics -->
            <div class="col-lg-8">
                <div class="row">
                    <div class="col-md-2">
                        <div class="stats-widget secondary">
                            <div class="text-center">
                                <h4 class="mb-1">{{ $targetStats['total'] }}</h4>
                                <small class="text-muted">Total</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stats-widget secondary">
                            <div class="text-center">
                                <h4 class="mb-1">{{ $targetStats['staged'] }}</h4>
                                <small class="text-muted">Menunggu</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stats-widget warning">
                            <div class="text-center">
                                <h4 class="mb-1">{{ $targetStats['deploying'] }}</h4>
                                <small class="text-muted">Deploy</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stats-widget info">
                            <div class="text-center">
                                <h4 class="mb-1">{{ $targetStats['awaiting_reboot'] }}</h4>
                                <small class="text-muted">Reboot</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stats-widget success">
                            <div class="text-center">
                                <h4 class="mb-1">{{ $targetStats['succeeded'] }}</h4>
                                <small class="text-muted">Berhasil</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="stats-widget danger">
                            <div class="text-center">
                                <h4 class="mb-1">{{ $targetStats['failed'] }}</h4>
                                <small class="text-muted">Gagal</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Control Panel -->
                <div class="card">
                    <div class="card-header">
                        <h4><i class="fas fa-cogs mr-2"></i>Kontrol Deployment</h4>
                    </div>
                    <div class="card-body">
                        <div class="control-panel">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <strong>Status Keseluruhan:</strong>
                                        <span
                                            class="ml-2 badge badge-{{ $patchJob->overall_status === 'completed_success'
                                                ? 'success'
                                                : ($patchJob->overall_status === 'in_progress'
                                                    ? 'warning'
                                                    : ($patchJob->overall_status === 'completed_with_failures'
                                                        ? 'danger'
                                                        : 'secondary')) }}">
                                            {{ $patchJob->overall_status === 'completed_success'
                                                ? 'Selesai Sukses'
                                                : ($patchJob->overall_status === 'in_progress'
                                                    ? 'Sedang Berjalan'
                                                    : ($patchJob->overall_status === 'completed_with_failures'
                                                        ? 'Selesai dengan Error'
                                                        : 'Menunggu')) }}
                                        </span>
                                    </div>
                                    <div class="mb-3">
                                        <strong>Rollout Method:</strong>
                                        <span
                                            class="ml-2">{{ $patchJob->rollout_method === 'staged' ? 'Staged Rollout' : 'Full Deployment' }}</span>
                                        @if ($patchJob->rollout_method === 'staged' && $patchJob->batch_size)
                                            <small class="text-muted">(Batch size: {{ $patchJob->batch_size }})</small>
                                        @endif
                                    </div>
                                    <div>
                                        <strong>Auto Retry:</strong>
                                        <span
                                            class="ml-2 badge badge-{{ $patchJob->auto_retry ? 'success' : 'secondary' }}">
                                            {{ $patchJob->auto_retry ? 'Ya' : 'Tidak' }}
                                        </span>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="btn-group-vertical w-100" role="group">
                                        @if ($patchJob->canStart() && $patchJob->overall_status === 'no_targets')
                                            <form action="{{ route('patch-jobs.start', $patchJob) }}" method="POST"
                                                class="w-100 mb-2">
                                                @csrf
                                                <button type="submit" class="btn btn-success d-block w-100 mb-2">
                                                    <i class="fas fa-play mr-2"></i>Mulai Deployment
                                                </button>
                                            </form>
                                        @endif

                                        @if ($patchJob->overall_status === 'in_progress')
                                            <form action="{{ route('patch-jobs.pause', $patchJob) }}" method="POST"
                                                class="w-100 mb-2">
                                                @csrf
                                                <button type="submit" class="btn btn-warning d-block w-100 mb-2">
                                                    <i class="fas fa-pause mr-2"></i>Jeda Deployment
                                                </button>
                                            </form>

                                            @if ($patchJob->rollout_method === 'staged')
                                                <form
                                                    action="{{ route('patch-job-targets.start-next-batch', $patchJob) }}"
                                                    method="POST" class="w-100 mb-2">
                                                    @csrf
                                                    <button type="submit" class="btn btn-primary d-block w-100 mb-2">
                                                        <i class="fas fa-forward mr-2"></i>Batch Selanjutnya
                                                    </button>
                                                </form>
                                            @endif
                                        @endif

                                        @if (in_array($patchJob->overall_status, ['in_progress', 'completed_with_failures']))
                                            <form action="{{ route('patch-jobs.rollback', $patchJob) }}" method="POST"
                                                class="w-100 mb-2"
                                                onsubmit="return confirm('Apakah Anda yakin ingin melakukan rollback?')">
                                                @csrf
                                                <button type="submit" class="btn btn-danger d-block w-100 mb-2">
                                                    <i class="fas fa-undo mr-2"></i>Rollback
                                                </button>
                                            </form>
                                        @endif

                                        <a href="{{ route('patch-job-targets.index', $patchJob) }}"
                                            class="btn btn-info btn-block mb-2">
                                            <i class="fas fa-list mr-2"></i>Lihat Semua Target
                                        </a>

                                        <a href="{{ route('patch-jobs.export-pdf', $patchJob->id) }}"
                                            class="btn btn-secondary btn-block">
                                            <i class="fas fa-file-pdf mr-2"></i>Export Patch Job
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab Navigation -->
                <div class="card">
                    <div class="card-header">
                        <ul class="nav nav-tabs nav-fill" id="patchTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <a class="nav-link active" id="activity-tab" data-toggle="tab" href="#activity"
                                    role="tab" aria-controls="activity" aria-selected="true">
                                    <i class="fas fa-history mr-1"></i>Aktivitas Target <span
                                        class="badge badge-primary ml-1">{{ $recentActivity->count() }}</span>
                                </a>
                            </li>
                            <li class="nav-item" role="presentation">
                                <a class="nav-link" id="remediations-tab" data-toggle="tab" href="#remediations"
                                    role="tab" aria-controls="remediations" aria-selected="false">
                                    <i class="fas fa-tools mr-1"></i>Pelacakan & Remediasi
                                    <span class="badge badge-danger ml-1"
                                        id="remediationCount">{{ $targetStats['failed'] }}</span>
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div class="tab-content" id="patchTabsContent">
                        <!-- Activity Tab -->
                        <div class="tab-pane fade show active" id="activity" role="tabpanel"
                            aria-labelledby="activity-tab">
                            <div class="card-body">
                                @if ($recentActivity->count() > 0)
                                    <div class="activity-timeline">
                                        @foreach ($recentActivity as $target)
                                            <div
                                                class="activity-item {{ $target->status === 'succeeded'
                                                    ? 'success'
                                                    : ($target->status === 'failed'
                                                        ? 'danger'
                                                        : ($target->status === 'deploying'
                                                            ? 'warning'
                                                            : 'info')) }}">
                                                <div class="d-flex justify-content-between">
                                                    <div>
                                                        <strong>{{ $target->ci ? $target->ci->name : 'CI Not Found' }}</strong>
                                                        <span class="badge badge-{{ $target->status_badge_class }} ml-2">
                                                            {{ $target->status_label }}
                                                        </span>
                                                    </div>
                                                    <div class="text-right">
                                                        <small class="text-muted d-block">
                                                            {{ $target->start_time ? $target->start_time->diffForHumans() : '' }}
                                                        </small>
                                                        @if ($target->status === 'failed')
                                                            <div class="mt-1">
                                                                @if ($target->hasRemediation())
                                                                    <span class="badge badge-warning">
                                                                        <i class="fas fa-tools mr-1"></i>Remediasi Aktif
                                                                    </span>
                                                                @else
                                                                    <span class="badge badge-danger">
                                                                        <i
                                                                            class="fas fa-exclamation-triangle mr-1"></i>Perlu
                                                                        Remediasi
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                                @if ($target->error_message)
                                                    <small class="text-danger">{{ $target->error_message }}</small>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-center py-4">
                                        <i class="fas fa-clock fa-2x text-muted mb-2"></i>
                                        <p class="text-muted">Belum ada aktivitas deployment</p>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Remediations Tab -->
                        <div class="tab-pane fade" id="remediations" role="tabpanel" aria-labelledby="remediations-tab">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5 class="mb-0">Manajemen Remediasi</h5>
                                    <div>
                                        @if ($targetStats['failed'] > 0)
                                            <button type="button" class="btn btn-primary btn-sm"
                                                onclick="autoCreateRemediations()">
                                                <i class="fas fa-magic mr-1"></i>Auto-Create Remediasi
                                            </button>
                                        @endif
                                        <button type="button" class="btn btn-outline-secondary btn-sm ml-2"
                                            onclick="refreshRemediations()">
                                            <i class="fas fa-sync mr-1"></i>Refresh
                                        </button>
                                        <button type="button" class="btn btn-outline-info btn-sm ml-2"
                                            onclick="viewRemediationGuide()">
                                            <i class="fas fa-info-circle mr-1"></i>Panduan
                                        </button>
                                    </div>
                                </div>

                                <!-- Remediation Statistics -->
                                <div class="row mb-3" id="remediationStats">
                                    <div class="col-md-3">
                                        <div class="text-center p-2 border rounded">
                                            <h5 class="mb-1 text-danger" id="openCount">-</h5>
                                            <small class="text-muted">Open</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center p-2 border rounded">
                                            <h5 class="mb-1 text-warning" id="inProgressCount">-</h5>
                                            <small class="text-muted">In Progress</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center p-2 border rounded">
                                            <h5 class="mb-1 text-success" id="resolvedCount">-</h5>
                                            <small class="text-muted">Resolved</small>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="text-center p-2 border rounded">
                                            <h5 class="mb-1 text-secondary" id="closedCount">-</h5>
                                            <small class="text-muted">Closed</small>
                                        </div>
                                    </div>
                                </div>

                                <!-- Remediations List -->
                                <div id="remediationsList">
                                    <div class="text-center py-5">
                                        <div class="spinner-border text-primary" role="status">
                                            <span class="sr-only">Loading...</span>
                                        </div>
                                        <p class="text-muted mt-2">Memuat data remediasi...</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Patch Information -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h4><i class="fas fa-info-circle mr-2"></i>Informasi Patch</h4>
                        @if ($patchJob->start_time > now())
                            <div class="card-header-action">
                                <a href="{{ route('patch-jobs.edit', $patchJob) }}" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                            </div>
                        @endif
                    </div>
                    <div class="card-body p-0">
                        <table class="table patch-info-table">
                            <tr>
                                <th>Kategori</th>
                                <td>
                                    <span
                                        class="badge badge-{{ $patchJob->patch_category === 'security' ? 'danger' : ($patchJob->patch_category === 'critical' ? 'warning' : 'success') }}">
                                        {{ ucfirst($patchJob->patch_category) }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th>Vendor</th>
                                <td>{{ ucfirst($patchJob->vendor) }}</td>
                            </tr>
                            <tr>
                                <th>Environment</th>
                                <td>{{ ucfirst($patchJob->environment) }}</td>
                            </tr>
                            @if ($patchJob->patch_version)
                                <tr>
                                    <th>Versi</th>
                                    <td>{{ $patchJob->patch_version }}</td>
                                </tr>
                            @endif
                            <tr>
                                <th>Waktu Mulai</th>
                                <td>{{ $patchJob->start_time->format('d/m/Y H:i') }}</td>
                            </tr>
                            <tr>
                                <th>Waktu Selesai</th>
                                <td>{{ $patchJob->end_time->format('d/m/Y H:i') }}</td>
                            </tr>
                            @if ($patchJob->estimated_duration)
                                <tr>
                                    <th>Estimasi Durasi</th>
                                    <td>{{ $patchJob->formatted_duration }}</td>
                                </tr>
                            @endif
                            @if ($patchJob->estimated_downtime)
                                <tr>
                                    <th>Estimasi Downtime</th>
                                    <td>{{ $patchJob->estimated_downtime }}</td>
                                </tr>
                            @endif
                            <tr>
                                <th>Downtime Diizinkan</th>
                                <td>
                                    <span class="badge badge-{{ $patchJob->allowed_downtime ? 'success' : 'secondary' }}">
                                        {{ $patchJob->allowed_downtime ? 'Ya' : 'Tidak' }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                @if ($patchJob->prerequisitePatch)
                    <div class="card">
                        <div class="card-header">
                            <h4><i class="fas fa-link mr-2"></i>Prerequisite Patch</h4>
                        </div>
                        <div class="card-body">
                            <a href="{{ route('patch-jobs.show', $patchJob->prerequisitePatch) }}"
                                class="text-decoration-none">
                                <strong>{{ $patchJob->prerequisitePatch->patch_name }}</strong>
                            </a>
                            <br>
                            <small class="text-muted">
                                Status: <span
                                    class="badge badge-{{ $patchJob->prerequisitePatch->overall_status === 'completed_success' ? 'success' : 'warning' }}">
                                    {{ $patchJob->prerequisitePatch->overall_status === 'completed_success' ? 'Completed' : 'Incomplete' }}
                                </span>
                            </small>
                        </div>
                    </div>
                @endif

                @if ($patchJob->dependentPatches->count() > 0)
                    <div class="card">
                        <div class="card-header">
                            <h4><i class="fas fa-sitemap mr-2"></i>Dependent Patches</h4>
                        </div>
                        <div class="card-body">
                            @foreach ($patchJob->dependentPatches as $dependent)
                                <div class="mb-2">
                                    <a href="{{ route('patch-jobs.show', $dependent) }}" class="text-decoration-none">
                                        {{ $dependent->patch_name }}
                                    </a>
                                    <br>
                                    <small class="text-muted">
                                        {{ $dependent->start_time->format('d/m/Y H:i') }}
                                    </small>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Additional Information -->
                @if (
                    $patchJob->release_note ||
                        $patchJob->pre_patch_checklist ||
                        $patchJob->post_patch_checklist ||
                        $patchJob->rollback_plan ||
                        $patchJob->additional_notes)
                    <div class="card">
                        <div class="card-header">
                            <h4><i class="fas fa-file-alt mr-2"></i>Dokumentasi</h4>
                        </div>
                        <div class="card-body">
                            <div class="accordion" id="documentationAccordion">
                                @if ($patchJob->release_note)
                                    <div class="card mb-2">
                                        <div class="card-header p-2" id="releaseNoteHeader">
                                            <button class="btn btn-link btn-sm" type="button" data-toggle="collapse"
                                                data-target="#releaseNote">
                                                Release Note
                                            </button>
                                        </div>
                                        <div id="releaseNote" class="collapse" data-parent="#documentationAccordion">
                                            <div class="card-body p-3">
                                                {!! nl2br(e($patchJob->release_note)) !!}
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if ($patchJob->pre_patch_checklist)
                                    <div class="card mb-2">
                                        <div class="card-header p-2">
                                            <button class="btn btn-link btn-sm" type="button" data-toggle="collapse"
                                                data-target="#preChecklist">
                                                Pre-Patch Checklist
                                            </button>
                                        </div>
                                        <div id="preChecklist" class="collapse" data-parent="#documentationAccordion">
                                            <div class="card-body p-3">
                                                {!! nl2br(e($patchJob->pre_patch_checklist)) !!}
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if ($patchJob->post_patch_checklist)
                                    <div class="card mb-2">
                                        <div class="card-header p-2">
                                            <button class="btn btn-link btn-sm" type="button" data-toggle="collapse"
                                                data-target="#postChecklist">
                                                Post-Patch Checklist
                                            </button>
                                        </div>
                                        <div id="postChecklist" class="collapse" data-parent="#documentationAccordion">
                                            <div class="card-body p-3">
                                                {!! nl2br(e($patchJob->post_patch_checklist)) !!}
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if ($patchJob->rollback_plan)
                                    <div class="card mb-2">
                                        <div class="card-header p-2">
                                            <button class="btn btn-link btn-sm" type="button" data-toggle="collapse"
                                                data-target="#rollbackPlan">
                                                Rollback Plan
                                            </button>
                                        </div>
                                        <div id="rollbackPlan" class="collapse" data-parent="#documentationAccordion">
                                            <div class="card-body p-3">
                                                {!! nl2br(e($patchJob->rollback_plan)) !!}
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if ($patchJob->additional_notes)
                                    <div class="card mb-2">
                                        <div class="card-header p-2">
                                            <button class="btn btn-link btn-sm" type="button" data-toggle="collapse"
                                                data-target="#additionalNotes">
                                                Catatan Tambahan
                                            </button>
                                        </div>
                                        <div id="additionalNotes" class="collapse" data-parent="#documentationAccordion">
                                            <div class="card-body p-3">
                                                {!! nl2br(e($patchJob->additional_notes)) !!}
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        $(document).ready(function() {
            console.log('Page loaded, initializing...');

            // Test if createRemediation function is available
            if (typeof createRemediation === 'function') {
                console.log('createRemediation function is available');
            } else {
                console.error('createRemediation function is NOT available');
            }

            // Progress Circle Chart
            const ctx = document.getElementById('progressChart').getContext('2d');
            const progress = {{ $patchJob->progress_percentage }};

            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    datasets: [{
                        data: [progress, 100 - progress],
                        backgroundColor: ['#ffffff', 'rgba(255,255,255,0.3)'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: false,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });

            // Auto refresh every 30 seconds if patch is active
            @if ($patchJob->overall_status === 'in_progress')
                setInterval(function() {
                    window.location.reload();
                }, 30000);
            @endif

            // Real-time updates via AJAX (optional)
            function updateTargetStatus() {
                fetch('{{ route('patch-job-targets.get-status', $patchJob) }}')
                    .then(response => response.json())
                    .then(data => {
                        // Update statistics
                        // This would update the stats widgets with new data
                        console.log('Status updated:', data);
                    })
                    .catch(error => console.error('Error:', error));
            }

            // Update every 10 seconds if active
            @if ($patchJob->overall_status === 'in_progress')
                setInterval(updateTargetStatus, 10000);
            @endif

            // Load remediations when tab is clicked
            $('#remediations-tab').on('shown.bs.tab', function(e) {
                loadRemediations();
            });

            // Auto-load remediations if there are failed targets
            @if ($targetStats['failed'] > 0)
                loadRemediations();
            @endif

            // Note: Manual create remediation buttons removed - remediations are now auto-created
        });

        // Remediation Management Functions
        function loadRemediations() {
            fetch('{{ route('patch-jobs.get-remediations', $patchJob) }}')
                .then(response => response.json())
                .then(data => {
                    updateRemediationStats(data.statistics);
                    renderRemediations(data.remediations);
                })
                .catch(error => {
                    console.error('Error loading remediations:', error);
                    showRemediationError('Gagal memuat data remediasi');
                });
        }

        function updateRemediationStats(stats) {
            document.getElementById('openCount').textContent = stats.open;
            document.getElementById('inProgressCount').textContent = stats.in_progress;
            document.getElementById('resolvedCount').textContent = stats.resolved;
            document.getElementById('closedCount').textContent = stats.closed;
            document.getElementById('remediationCount').textContent = stats.total;
        }

        function renderRemediations(remediations) {
            const container = document.getElementById('remediationsList');

            if (remediations.length === 0) {
                container.innerHTML = `
                    <div class="text-center py-5">
                        <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                        <h5 class="text-muted">Tidak ada remediasi diperlukan</h5>
                        <p class="text-muted">Semua target patch berhasil atau belum ada yang gagal.</p>
                    </div>
                `;
                return;
            }

            let html = '';
            remediations.forEach(remediation => {
                html += renderRemediationCard(remediation);
            });

            container.innerHTML = html;
        }

        function renderRemediationCard(remediation) {
            const statusBadge = getStatusBadge(remediation.status);
            const retryStatusBadge = getRetryStatusBadge(remediation.retry_status);

            return `
                <div class="card mb-3 remediation-card" id="remediation-${remediation.id}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <h6 class="card-title">
                                    <i class="fas fa-server mr-2"></i>${remediation.configuration_item.name}
                                    ${statusBadge}
                                </h6>
                                <p class="text-muted mb-2">
                                    <strong>Error:</strong> ${remediation.error_code || 'N/A'} - ${remediation.error_message}
                                </p>
                                <div class="row">
                                    <div class="col-md-6">
                                        <small class="text-muted">
                                            <strong>Failed At:</strong> ${remediation.formatted_failed_at}<br>
                                            <strong>Retry Count:</strong> ${remediation.retry_count} ${retryStatusBadge}
                                        </small>
                                    </div>
                                    <div class="col-md-6">
                                        <small class="text-muted">
                                            <strong>Handler:</strong> ${remediation.handler ? remediation.handler.name : 'Belum ditangani'}<br>
                                            <strong>Last Retry:</strong> ${remediation.formatted_last_retry_at}
                                        </small>
                                    </div>
                                </div>
                                ${remediation.auto_suggestion ? `
                                                                                <div class="alert alert-info alert-sm mt-2">
                                                                                    <i class="fas fa-lightbulb mr-1"></i>
                                                                                    <strong>Saran:</strong> ${remediation.auto_suggestion}
                                                                                </div>
                                                                            ` : ''}
                                ${remediation.notes ? `
                                                                                <div class="mt-2">
                                                                                    <small><strong>Notes:</strong> ${remediation.notes}</small>
                                                                                </div>
                                                                            ` : ''}
                            </div>
                            <div class="ml-3">
                                <div class="btn-group-vertical btn-group-sm">
                                    ${getRemediationActions(remediation)}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        function getStatusBadge(status) {
            const badges = {
                'open': '<span class="badge badge-danger ml-2">Open</span>',
                'in_progress': '<span class="badge badge-warning ml-2">In Progress</span>',
                'resolved': '<span class="badge badge-success ml-2">Resolved</span>',
                'closed': '<span class="badge badge-secondary ml-2">Closed</span>'
            };
            return badges[status] || '<span class="badge badge-dark ml-2">Unknown</span>';
        }

        function getRetryStatusBadge(retryStatus) {
            const badges = {
                'pending': '<span class="badge badge-warning badge-sm">Pending</span>',
                'success': '<span class="badge badge-success badge-sm">Success</span>',
                'failed': '<span class="badge badge-danger badge-sm">Failed</span>'
            };
            return badges[retryStatus] || '';
        }

        function getRemediationActions(remediation) {
            let actions = '';

            if (remediation.status === 'open' || remediation.status === 'in_progress') {
                actions += `
                    <button class="btn btn-warning btn-sm mb-1" onclick="retryRemediation(${remediation.id})" 
                            title="Retry Patch">
                        <i class="fas fa-redo"></i>
                    </button>
                `;
            }

            if (remediation.status !== 'closed') {
                actions += `
                    <button class="btn btn-info btn-sm mb-1" onclick="updateRemediationStatus(${remediation.id})" 
                            title="Update Status">
                        <i class="fas fa-edit"></i>
                    </button>
                `;
            }

            return actions;
        }

        function createRemediation(targetId) {
            console.log('createRemediation called with targetId:', targetId);

            // Check if SweetAlert2 is loaded
            if (typeof Swal === 'undefined') {
                alert('SweetAlert2 belum dimuat. Silakan refresh halaman.');
                return;
            }

            // Show modal or form to create remediation
            Swal.fire({
                title: 'Buat Remediasi',
                html: `
                    <div class="text-left">
                        <div class="form-group">
                            <label for="errorCode">Error Code</label>
                            <input type="text" class="form-control" id="errorCode" placeholder="Optional">
                        </div>
                        <div class="form-group">
                            <label for="errorMessage">Error Message *</label>
                            <textarea class="form-control" id="errorMessage" rows="3" required></textarea>
                        </div>
                        <div class="form-group">
                            <label for="autoSuggestion">Auto Suggestion</label>
                            <textarea class="form-control" id="autoSuggestion" rows="2" placeholder="Optional"></textarea>
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Buat Remediasi',
                cancelButtonText: 'Batal',
                preConfirm: () => {
                    const errorMessage = document.getElementById('errorMessage').value;
                    if (!errorMessage) {
                        Swal.showValidationMessage('Error message harus diisi');
                        return false;
                    }
                    return {
                        error_code: document.getElementById('errorCode').value,
                        error_message: errorMessage,
                        auto_suggestion: document.getElementById('autoSuggestion').value
                    };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    console.log('Sending request to create remediation:', result.value);

                    const url =
                        `{{ route('patch-jobs.create-remediation', ['patchJob' => $patchJob->id, 'target' => '__TARGET_ID__']) }}`
                        .replace('__TARGET_ID__', targetId);
                    console.log('Request URL:', url);

                    fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                    'content'),
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify(result.value)
                        })
                        .then(response => {
                            console.log('Response status:', response.status);
                            return response.json();
                        })
                        .then(data => {
                            console.log('Response data:', data);
                            if (data.success) {
                                Swal.fire('Berhasil!', data.message, 'success');
                                loadRemediations();
                                // Refresh page to update button states
                                setTimeout(() => window.location.reload(), 1500);
                            } else {
                                Swal.fire('Error!', data.message || 'Gagal membuat remediasi', 'error');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            Swal.fire('Error!', 'Gagal membuat remediasi. Silakan coba lagi.', 'error');
                        });
                }
            });
        }

        function viewRemediationGuide() {
            Swal.fire({
                title: 'Panduan Sistem Remediasi',
                html: `
                    <div class="text-left">
                        <h6><i class="fas fa-info-circle text-info mr-2"></i>Alur Otomatis:</h6>
                        <ul class="list-unstyled ml-3">
                            <li><i class="fas fa-chevron-right text-primary mr-2"></i>Ketika target deployment gagal</li>
                            <li><i class="fas fa-chevron-right text-primary mr-2"></i>Sistem otomatis membuat remediasi</li>
                            <li><i class="fas fa-chevron-right text-primary mr-2"></i>Auto-suggestion dibuat berdasarkan error</li>
                            <li><i class="fas fa-chevron-right text-primary mr-2"></i>Status remediasi dapat dimonitor di tab ini</li>
                        </ul>
                        
                        <h6><i class="fas fa-cogs text-warning mr-2"></i>Status Remediasi:</h6>
                        <ul class="list-unstyled ml-3">
                            <li><span class="badge badge-danger mr-2">Open</span>Baru dibuat, perlu ditangani</li>
                            <li><span class="badge badge-warning mr-2">In Progress</span>Sedang ditangani</li>
                            <li><span class="badge badge-success mr-2">Resolved</span>Sudah diselesaikan</li>
                        </ul>
                    </div>
                `,
                width: '600px',
                showCancelButton: false,
                confirmButtonText: 'Mengerti'
            });
        }

        function autoCreateRemediations() {
            Swal.fire({
                title: 'Auto-Create Remediasi',
                text: 'Ini akan membuat remediasi otomatis untuk semua target yang gagal. Lanjutkan?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, Lanjutkan',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`/patch-jobs/{{ $patchJob->id }}/auto-create-remediations`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                    'content')
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire('Berhasil!', data.message, 'success');
                                loadRemediations();
                            } else {
                                Swal.fire('Error!', data.message || 'Gagal membuat remediasi otomatis',
                                    'error');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            Swal.fire('Error!', 'Gagal membuat remediasi otomatis', 'error');
                        });
                }
            });
        }

        function retryRemediation(remediationId) {
            Swal.fire({
                title: 'Retry Patch',
                text: 'Apakah Anda yakin ingin mencoba retry patch ini?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, Retry',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`/patch-jobs/{{ $patchJob->id }}/remediations/${remediationId}/retry`, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                    'content')
                            }
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire('Berhasil!', data.message, 'success');
                            } else {
                                Swal.fire('Info', data.message, 'info');
                            }
                            loadRemediations();
                            // Refresh page to update target status
                            setTimeout(() => window.location.reload(), 2000);
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            Swal.fire('Error!', 'Gagal melakukan retry', 'error');
                        });
                }
            });
        }

        function updateRemediationStatus(remediationId) {
            // Show modal to update status
            Swal.fire({
                title: 'Update Status Remediasi',
                html: `
                    <div class="text-left">
                        <div class="form-group">
                            <label for="status">Pilih Status *</label>
                            <select class="form-control" id="status" required>
                                
                                <option value="resolved">Resolved</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="notes">Notes</label>
                            <textarea class="form-control" id="notes" rows="3" placeholder="Optional"></textarea>
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'Update',
                cancelButtonText: 'Batal',
                preConfirm: () => {
                    return {
                        status: document.getElementById('status').value,
                        notes: document.getElementById('notes').value
                    };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    fetch(`/patch-jobs/{{ $patchJob->id }}/remediations/${remediationId}`, {
                            method: 'PUT',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute(
                                    'content')
                            },
                            body: JSON.stringify(result.value)
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                Swal.fire('Berhasil!', data.message, 'success');
                                loadRemediations();
                            } else {
                                Swal.fire('Error!', data.message || 'Gagal mengupdate status', 'error');
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            Swal.fire('Error!', 'Gagal mengupdate status', 'error');
                        });
                }
            });
        }

        function refreshRemediations() {
            document.getElementById('remediationsList').innerHTML = `
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <p class="text-muted mt-2">Memuat data remediasi...</p>
                </div>
            `;
            loadRemediations();
        }

        function showRemediationError(message) {
            document.getElementById('remediationsList').innerHTML = `
                <div class="text-center py-5">
                    <i class="fas fa-exclamation-triangle fa-2x text-danger mb-2"></i>
                    <p class="text-danger">${message}</p>
                    <button class="btn btn-outline-primary btn-sm" onclick="loadRemediations()">
                        <i class="fas fa-sync mr-1"></i>Coba Lagi
                    </button>
                </div>
            `;
        }

        function exportToPDF() {
            window.open('{{ route('patch-jobs.export-pdf', $patchJob) }}', '_blank');
        }
    </script>
@endpush
