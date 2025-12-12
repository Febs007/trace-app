@extends('layouts.app')

@section('title', 'Target Deployment - ' . $patchJob->patch_name)

@push('css')
    <style>
        .target-card {
            border-left: 4px solid #dee2e6;
            transition: all 0.3s ease;
        }

        .target-card.staged {
            border-left-color: #6c757d;
        }

        .target-card.deploying {
            border-left-color: #ffc107;
        }

        .target-card.awaiting_reboot {
            border-left-color: #17a2b8;
        }

        .target-card.succeeded {
            border-left-color: #28a745;
        }

        .target-card.failed {
            border-left-color: #dc3545;
        }

        .status-filter {
            margin-bottom: 20px;
        }

        .stats-row .card {
            border: none;
            box-shadow: 0 2px 4px rgba(0, 0, 0, .1);
        }

        .progress-bar {
            transition: width 0.6s ease;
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
            <h1><i class="fas fa-bullseye mr-2"></i>Target Deployment</h1>
            <div class="section-header-breadcrumb">
                <div class="breadcrumb-item"><a href="{{ route('patch-jobs.index') }}">Manajemen Patch</a></div>
                <div class="breadcrumb-item"><a
                        href="{{ route('patch-jobs.show', $patchJob) }}">{{ $patchJob->patch_name }}</a></div>
                <div class="breadcrumb-item active">Target</div>
            </div>
        </div>

        <div class="section-body">
            <!-- Patch Job Info -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h5 class="mb-1">{{ $patchJob->patch_name }}</h5>
                            <p class="text-muted mb-0">
                                <span
                                    class="badge badge-{{ $patchJob->patch_category === 'security' ? 'danger' : ($patchJob->patch_category === 'critical' ? 'warning' : 'success') }}">
                                    {{ ucfirst($patchJob->patch_category) }}
                                </span>
                                <span class="ml-2">{{ ucfirst($patchJob->vendor) }} -
                                    {{ ucfirst($patchJob->environment) }}</span>
                            </p>
                        </div>
                        <div class="col-md-4 text-right">
                            <span
                                class="badge badge-lg badge-{{ $patchJob->overall_status === 'completed_success' ? 'success' : ($patchJob->overall_status === 'in_progress' ? 'warning' : 'secondary') }}">
                                {{ $patchJob->overall_status === 'completed_success' ? 'Selesai Sukses' : ($patchJob->overall_status === 'in_progress' ? 'Sedang Berjalan' : 'Menunggu') }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="row stats-row mb-4">
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="mb-1">{{ $targets->total() }}</h4>
                            <small class="text-muted">Total Target</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="mb-1 text-secondary">{{ $patchJob->targets->where('status', 'staged')->count() }}
                            </h4>
                            <small class="text-muted">Menunggu</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="mb-1 text-warning">{{ $patchJob->targets->where('status', 'deploying')->count() }}
                            </h4>
                            <small class="text-muted">Deploy</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="mb-1 text-info">
                                {{ $patchJob->targets->where('status', 'awaiting_reboot')->count() }}</h4>
                            <small class="text-muted">Reboot</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="mb-1 text-success">{{ $patchJob->targets->where('status', 'succeeded')->count() }}
                            </h4>
                            <small class="text-muted">Berhasil</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="card text-center">
                        <div class="card-body">
                            <h4 class="mb-1 text-danger">{{ $patchJob->targets->where('status', 'failed')->count() }}</h4>
                            <small class="text-muted">Gagal</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Progress Bar -->
            @php
                $totalTargets = $patchJob->targets->count();
                $completedTargets = $patchJob->targets->whereIn('status', ['succeeded', 'failed'])->count();
                $progressPercentage = $totalTargets > 0 ? ($completedTargets / $totalTargets) * 100 : 0;
            @endphp
            <div class="card mb-4">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span><strong>Progress Deployment</strong></span>
                        <span>{{ $completedTargets }}/{{ $totalTargets }}
                            ({{ number_format($progressPercentage, 1) }}%)</span>
                    </div>
                    <div class="progress">
                        <div class="progress-bar bg-success" role="progressbar" style="width: {{ $progressPercentage }}%"
                            aria-valuenow="{{ $progressPercentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                </div>
            </div>

            <!-- Filters and Actions -->
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-filter mr-2"></i>Filter & Actions</h4>
                </div>
                <div class="card-body">
                    <form method="GET" class="row">
                        <div class="col-md-3">
                            <select name="status" class="form-control" onchange="this.form.submit()">
                                <option value="">Semua Status</option>
                                <option value="staged" {{ request('status') === 'staged' ? 'selected' : '' }}>Menunggu
                                </option>
                                <option value="deploying" {{ request('status') === 'deploying' ? 'selected' : '' }}>
                                    Deploying</option>
                                <option value="awaiting_reboot"
                                    {{ request('status') === 'awaiting_reboot' ? 'selected' : '' }}>Menunggu Reboot
                                </option>
                                <option value="succeeded" {{ request('status') === 'succeeded' ? 'selected' : '' }}>
                                    Berhasil</option>
                                <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Gagal
                                </option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <div class="input-group">
                                <input type="text" name="search" class="form-control"
                                    placeholder="Cari nama CI, hostname, atau IP..." value="{{ request('search') }}">
                                <div class="input-group-append">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="btn-group" role="group">
                                <a href="{{ route('patch-jobs.export-pdf', $patchJob->id) }}"
                                    class="btn btn-secondary btn-sm">
                                    <i class="fas fa-file-pdf mr-1"></i>Export Patch Job
                                </a>
                                @if ($patchJob->rollout_method === 'staged' && $patchJob->targets->where('status', 'staged')->count() > 0)
                                    <form action="{{ route('patch-job-targets.start-next-batch', $patchJob) }}"
                                        method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-forward mr-1"></i>Batch Selanjutnya
                                        </button>
                                    </form>
                                @endif
                                <button type="button" class="btn btn-info" onclick="refreshStatus()">
                                    <i class="fas fa-sync-alt mr-1"></i>Refresh
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Targets List -->
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-list mr-2"></i>Daftar Target ({{ $targets->total() }})</h4>
                </div>
                <div class="card-body p-0">
                    @if ($targets->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Target CI</th>
                                        <th>Status</th>
                                        <th>Waktu Mulai</th>
                                        <th>Waktu Selesai</th>
                                        <th>Durasi</th>
                                        <th>Error</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($targets as $target)
                                        <tr class="target-row" data-target-id="{{ $target->id }}">
                                            <td>
                                                <div>
                                                    <strong>{{ $target->ci ? $target->ci->name ?? ($target->ci->hostname ?? 'CI-' . $target->ci->id) : 'CI Not Found' }}</strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <i
                                                            class="fas fa-server mr-1"></i>{{ $target->ci->hostname ?? 'N/A' }}
                                                        |
                                                        <i
                                                            class="fas fa-network-wired mr-1"></i>{{ $target->ci->ip_address ?? 'N/A' }}
                                                        @if ($target->ci->os_version)
                                                            <br><i
                                                                class="fas fa-desktop mr-1"></i>{{ $target->ci->os_version }}
                                                        @endif
                                                    </small>
                                                </div>
                                            </td>
                                            <td>
                                                <span
                                                    class="badge badge-{{ $target->status === 'succeeded' ? 'success' : ($target->status === 'failed' ? 'danger' : ($target->status === 'deploying' ? 'warning' : ($target->status === 'awaiting_reboot' ? 'info' : 'secondary'))) }}">
                                                    {{ $target->status === 'staged' ? 'Menunggu' : ($target->status === 'deploying' ? 'Deploying' : ($target->status === 'awaiting_reboot' ? 'Menunggu Reboot' : ($target->status === 'succeeded' ? 'Berhasil' : 'Gagal'))) }}
                                                </span>
                                            </td>
                                            <td>
                                                {{ $target->start_time ? $target->start_time->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') : '-' }}
                                            </td>
                                            <td>
                                                {{ $target->end_time ? $target->end_time->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') : '-' }}
                                            </td>
                                            <td>
                                                @if ($target->start_time && $target->end_time)
                                                    {{ $target->formatted_execution_duration ?: '< 1m' }}
                                                @elseif($target->start_time)
                                                    {{ $target->start_time->setTimezone('Asia/Jakarta')->diffForHumans() }}
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>
                                                @if ($target->error_message)
                                                    <span class="text-danger" title="{{ $target->error_message }}">
                                                        @if ($target->error_code)
                                                            {{ $target->error_code }}:
                                                        @endif
                                                        {{ Str::limit($target->error_message, 30) }}
                                                    </span>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="{{ route('patch-job-targets.show', [$patchJob, $target]) }}"
                                                        class="btn btn-info" title="Detail">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    @if ($target->status === 'failed')
                                                        <form
                                                            action="{{ route('patch-job-targets.retry', [$patchJob, $target]) }}"
                                                            method="POST" class="d-inline">
                                                            @csrf
                                                            <button type="submit" class="btn btn-warning"
                                                                title="Retry">
                                                                <i class="fas fa-redo"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                    @if ($target->status === 'staged')
                                                        <form
                                                            action="{{ route('patch-job-targets.start-deployment', [$patchJob, $target]) }}"
                                                            method="POST" class="d-inline">
                                                            @csrf
                                                            <button type="submit" class="btn btn-success"
                                                                title="Mulai">
                                                                <i class="fas fa-play"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        <div class="card-footer">
                            {{ $targets->appends(request()->query())->links() }}
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                            <p class="text-muted">
                                @if (request('search') || request('status'))
                                    Tidak ada target yang sesuai dengan filter.
                                @else
                                    Belum ada target yang ditambahkan untuk patch job ini.
                                @endif
                            </p>
                            @if (request('search') || request('status'))
                                <a href="{{ route('patch-job-targets.index', $patchJob) }}" class="btn btn-primary">
                                    <i class="fas fa-times mr-1"></i>Clear Filter
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        function refreshStatus() {
            // Show loading indicator
            const refreshBtn = document.querySelector('[onclick="refreshStatus()"]');
            const originalText = refreshBtn.innerHTML;
            refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i>Refreshing...';
            refreshBtn.disabled = true;

            // Reload the page
            setTimeout(() => {
                window.location.reload();
            }, 1000);
        }

        // Auto refresh every 30 seconds if deployment is in progress
        @if ($patchJob->targets->whereIn('status', ['deploying', 'awaiting_reboot'])->count() > 0)
            setInterval(() => {
                window.location.reload();
            }, 30000);
        @endif
    </script>
@endpush
