@extends('layouts.app')

@section('title', 'Target Detail - ' . $target->ci->name)

@push('css')
    <style>
        .target-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
        }

        .info-card {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
        }

        .status-timeline {
            position: relative;
            padding-left: 30px;
        }

        .timeline-item {
            position: relative;
            padding-bottom: 20px;
            border-left: 2px solid #dee2e6;
            padding-left: 25px;
            margin-bottom: 15px;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -8px;
            top: 8px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #dee2e6;
            border: 2px solid white;
        }

        .timeline-item.active::before {
            background: #007bff;
        }

        .timeline-item.success::before {
            background: #28a745;
        }

        .timeline-item.warning::before {
            background: #ffc107;
        }

        .timeline-item.danger::before {
            background: #dc3545;
        }

        .timeline-item.info::before {
            background: #17a2b8;
        }

        .progress-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .log-viewer {
            background: #1a1a1a;
            color: #00ff00;
            border-radius: 8px;
            padding: 15px;
            font-family: 'Courier New', monospace;
            font-size: 12px;
            max-height: 300px;
            overflow-y: auto;
            white-space: pre-wrap;
        }

        .ci-info-table th {
            background: #f8f9fa;
            border: none;
            font-weight: 600;
            width: 30%;
        }

        .ci-info-table td {
            border: none;
            padding: 12px;
        }

        .action-panel {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .status-badge-lg {
            padding: 8px 16px;
            font-size: 14px;
            border-radius: 20px;
        }

        .metric-card {
            text-align: center;
            padding: 15px;
            border-radius: 8px;
            background: #f8f9fa;
            margin-bottom: 15px;
        }

        .metric-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: #495057;
        }

        .metric-label {
            font-size: 12px;
            color: #6c757d;
            text-transform: uppercase;
        }
    </style>
@endpush

@section('content')
    <section class="section">
        <div class="section-header">
            <div class="section-header-back">
                <a href="{{ route('patch-job-targets.index', $patchJob) }}" class="btn btn-icon">
                    <i class="fas fa-arrow-left"></i>
                </a>
            </div>
            <h1><i class="fas fa-server mr-2"></i>Target Detail</h1>
            <div class="section-header-breadcrumb">
                <div class="breadcrumb-item"><a href="{{ route('patch-jobs.index') }}">Patch Management</a></div>
                <div class="breadcrumb-item"><a
                        href="{{ route('patch-jobs.show', $patchJob) }}">{{ $patchJob->patch_name }}</a></div>
                <div class="breadcrumb-item"><a href="{{ route('patch-job-targets.index', $patchJob) }}">Targets</a></div>
                <div class="breadcrumb-item active">{{ $target->ci->name }}</div>
            </div>
        </div>

        <!-- Target Header -->
        <div class="target-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h2 class="mb-2">{{ $target->ci->name }}</h2>
                    <div class="d-flex flex-wrap mb-3">
                        <span class="badge badge-light mr-2 mb-1">
                            <i class="fas fa-network-wired mr-1"></i>{{ $target->ci->ip_address ?? 'N/A' }}
                        </span>
                        @if ($target->ci->hostname)
                            <span class="badge badge-light mr-2 mb-1">
                                <i class="fas fa-desktop mr-1"></i>{{ $target->ci->hostname }}
                            </span>
                        @endif
                        <span class="badge badge-light mr-2 mb-1">
                            <i class="fas fa-tag mr-1"></i>{{ ucfirst($target->ci->type) }}
                        </span>
                        @if ($patchJob->rollout_method === 'staged')
                            <span class="badge badge-light mb-1">
                                <i class="fas fa-layer-group mr-1"></i>Batch {{ $target->batch_number }}
                            </span>
                        @endif
                    </div>
                    <div class="mb-3">
                        <span class="status-badge-lg badge badge-{{ $target->status_badge_class }}">
                            {{ $target->status_label }}
                        </span>
                    </div>
                    @if ($target->progress_percentage)
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar {{ $target->status === 'deploying' ? 'progress-bar-animated progress-bar-striped' : '' }}"
                                style="width: {{ $target->progress_percentage }}%"></div>
                        </div>
                        <small class="text-white-50 mt-1">Progress: {{ $target->progress_percentage }}%</small>
                    @endif
                </div>
                <div class="col-md-4 text-center">
                    @if ($target->start_time && $target->end_time)
                        <h4 class="mb-0">{{ $target->formatted_duration }}</h4>
                        <small class="text-white-50">Duration</small>
                    @elseif($target->start_time)
                        <h4 class="mb-0">{{ $target->start_time->diffForHumans() }}</h4>
                        <small class="text-white-50">Started</small>
                    @else
                        <h4 class="mb-0">Not Started</h4>
                        <small class="text-white-50">Status</small>
                    @endif
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Main Content -->
            <div class="col-lg-8">
                <!-- Deployment Progress -->
                <div class="info-card">
                    <h5><i class="fas fa-chart-line mr-2"></i>Deployment Progress</h5>
                    @if ($target->status !== 'staged')
                        <div class="progress-section">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="metric-card">
                                        <div class="metric-number">{{ $target->retry_count }}</div>
                                        <div class="metric-label">Retry Count</div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="metric-card">
                                        <div class="metric-number">{{ $target->progress_percentage ?? 0 }}%</div>
                                        <div class="metric-label">Progress</div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="metric-card">
                                        <div class="metric-number">
                                            @if ($target->start_time && $target->end_time)
                                                {{ $target->start_time->diffInMinutes($target->end_time) }}m
                                            @elseif($target->start_time)
                                                {{ $target->start_time->diffInMinutes(now()) }}m
                                            @else
                                                0m
                                            @endif
                                        </div>
                                        <div class="metric-label">Duration</div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="metric-card">
                                        <div
                                            class="metric-number text-{{ $target->status === 'succeeded' ? 'success' : ($target->status === 'failed' ? 'danger' : 'warning') }}">
                                            @if ($target->status === 'succeeded')
                                                <i class="fas fa-check-circle"></i>
                                            @elseif($target->status === 'failed')
                                                <i class="fas fa-times-circle"></i>
                                            @else
                                                <i class="fas fa-clock"></i>
                                            @endif
                                        </div>
                                        <div class="metric-label">Status</div>
                                    </div>
                                </div>
                            </div>

                            @if ($target->progress_percentage)
                                <div class="progress mt-3" style="height: 15px;">
                                    <div class="progress-bar {{ $target->status === 'deploying' ? 'progress-bar-animated progress-bar-striped' : '' }}"
                                        style="width: {{ $target->progress_percentage }}%">
                                        {{ $target->progress_percentage }}%
                                    </div>
                                </div>
                            @endif
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-clock fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Deployment Not Started</h5>
                            <p class="text-muted">This target is waiting to be deployed</p>
                        </div>
                    @endif
                </div>

                <!-- Status Timeline -->
                <div class="info-card">
                    <h5><i class="fas fa-history mr-2"></i>Status History</h5>
                    <div class="status-timeline">
                        @foreach ($statusHistory as $history)
                            <div
                                class="timeline-item {{ $history['status'] === 'succeeded'
                                    ? 'success'
                                    : ($history['status'] === 'failed'
                                        ? 'danger'
                                        : ($history['status'] === 'deploying'
                                            ? 'warning'
                                            : ($history['status'] === 'awaiting_reboot'
                                                ? 'info'
                                                : 'active'))) }}">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <strong>{{ $history['label'] }}</strong>
                                        @if ($history['message'])
                                            <br><small class="text-muted">{{ $history['message'] }}</small>
                                        @endif
                                    </div>
                                    <small class="text-muted">{{ $history['time'] }}</small>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Error Details (if failed) -->
                @if ($target->error_message)
                    <div class="info-card">
                        <h5><i class="fas fa-exclamation-triangle text-danger mr-2"></i>Error Details</h5>
                        <div class="alert alert-danger">
                            <strong>Error Message:</strong><br>
                            {{ $target->error_message }}
                        </div>
                        @if ($target->error_details)
                            <h6>Technical Details:</h6>
                            <div class="log-viewer">{{ $target->error_details }}</div>
                        @endif
                    </div>
                @endif

                <!-- Deployment Logs -->
                @if ($deploymentLogs)
                    <div class="info-card">
                        <h5><i class="fas fa-file-alt mr-2"></i>Deployment Logs</h5>
                        <div class="log-viewer" id="deployment_logs">{{ $deploymentLogs }}</div>
                        <div class="mt-2">
                            <button class="btn btn-sm btn-secondary" onclick="refreshLogs()">
                                <i class="fas fa-sync mr-1"></i>Refresh Logs
                            </button>
                            <button class="btn btn-sm btn-info" onclick="downloadLogs()">
                                <i class="fas fa-download mr-1"></i>Download Logs
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <!-- Action Panel -->
                <div class="action-panel">
                    <h6><i class="fas fa-cogs mr-2"></i>Target Actions</h6>
                    <div class="d-grid gap-2">
                        @if (in_array($target->status, ['staged', 'failed']))
                            <form action="{{ route('patch-job-targets.start-target', [$patchJob, $target]) }}"
                                method="POST">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm btn-block">
                                    <i class="fas fa-play mr-2"></i>Start Deployment
                                </button>
                            </form>
                        @endif

                        @if ($target->status === 'failed')
                            <form action="{{ route('patch-job-targets.retry-target', [$patchJob, $target]) }}"
                                method="POST">
                                @csrf
                                <button type="submit" class="btn btn-warning btn-sm btn-block">
                                    <i class="fas fa-redo mr-2"></i>Retry Deployment
                                </button>
                            </form>
                        @endif

                        @if (in_array($target->status, ['staged', 'deploying', 'failed']))
                            <form action="{{ route('patch-job-targets.skip-target', [$patchJob, $target]) }}"
                                method="POST">
                                @csrf
                                <button type="submit" class="btn btn-secondary btn-sm btn-block">
                                    <i class="fas fa-forward mr-2"></i>Skip Target
                                </button>
                            </form>
                        @endif

                        @if (in_array($target->status, ['succeeded', 'failed']))
                            <form action="{{ route('patch-job-targets.rollback-target', [$patchJob, $target]) }}"
                                method="POST">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-sm btn-block"
                                    onclick="return confirm('Are you sure you want to rollback this target?')">
                                    <i class="fas fa-undo mr-2"></i>Rollback
                                </button>
                            </form>
                        @endif

                        <a href="{{ route('patch-job-targets.index', $patchJob) }}"
                            class="btn btn-outline-primary btn-sm btn-block">
                            <i class="fas fa-list mr-2"></i>Back to Target List
                        </a>
                    </div>
                </div>

                <!-- CI Information -->
                <div class="card">
                    <div class="card-header">
                        <h4><i class="fas fa-info-circle mr-2"></i>Configuration Item</h4>
                        <div class="card-header-action">
                            <a href="{{ route('configuration-items.show', $target->ci) }}"
                                class="btn btn-primary btn-sm">
                                <i class="fas fa-external-link-alt"></i> View CI
                            </a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <table class="table ci-info-table">
                            <tr>
                                <th>Name</th>
                                <td>{{ $target->ci->name }}</td>
                            </tr>
                            <tr>
                                <th>Type</th>
                                <td>{{ ucfirst($target->ci->type) }}</td>
                            </tr>
                            <tr>
                                <th>IP Address</th>
                                <td>{{ $target->ci->ip_address ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Hostname</th>
                                <td>{{ $target->ci->hostname ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Operating System</th>
                                <td>{{ $target->ci->operating_system ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Environment</th>
                                <td>{{ $target->ci->environment ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Status</th>
                                <td>
                                    <span
                                        class="badge badge-{{ $target->ci->status === 'active' ? 'success' : 'secondary' }}">
                                        {{ ucfirst($target->ci->status) }}
                                    </span>
                                </td>
                            </tr>
                            @if ($target->ci->location)
                                <tr>
                                    <th>Location</th>
                                    <td>{{ $target->ci->location }}</td>
                                </tr>
                            @endif
                        </table>
                    </div>
                </div>

                <!-- Patch Information -->
                <div class="card">
                    <div class="card-header">
                        <h4><i class="fas fa-download mr-2"></i>Patch Information</h4>
                    </div>
                    <div class="card-body p-0">
                        <table class="table ci-info-table">
                            <tr>
                                <th>Patch Name</th>
                                <td>{{ $patchJob->patch_name }}</td>
                            </tr>
                            <tr>
                                <th>Category</th>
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
                            @if ($patchJob->patch_version)
                                <tr>
                                    <th>Version</th>
                                    <td>{{ $patchJob->patch_version }}</td>
                                </tr>
                            @endif
                            <tr>
                                <th>Scheduled Time</th>
                                <td>{{ $patchJob->start_time->format('d/m/Y H:i') }}</td>
                            </tr>
                            @if ($patchJob->rollout_method === 'staged')
                                <tr>
                                    <th>Batch Number</th>
                                    <td>{{ $target->batch_number }}</td>
                                </tr>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Auto-refresh for active deployments
            @if (in_array($target->status, ['deploying', 'awaiting_reboot']))
                setInterval(function() {
                    refreshTargetStatus();
                }, 10000); // Every 10 seconds

                setInterval(function() {
                    refreshLogs();
                }, 30000); // Every 30 seconds
            @endif

            // Auto-scroll logs to bottom
            const logsContainer = document.getElementById('deployment_logs');
            if (logsContainer) {
                logsContainer.scrollTop = logsContainer.scrollHeight;
            }
        });

        function refreshTargetStatus() {
            fetch(`{{ route('patch-job-targets.show', [$patchJob, $target]) }}`, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status !== '{{ $target->status }}') {
                        // Status changed, reload the page
                        window.location.reload();
                    } else if (data.progress_percentage !== {{ $target->progress_percentage ?? 0 }}) {
                        // Update progress
                        updateProgress(data.progress_percentage);
                    }
                })
                .catch(error => console.error('Error refreshing status:', error));
        }

        function refreshLogs() {
            const logsContainer = document.getElementById('deployment_logs');
            if (!logsContainer) return;

            fetch(`{{ route('patch-job-targets.show', [$patchJob, $target]) }}/logs`)
                .then(response => response.text())
                .then(data => {
                    const wasAtBottom = logsContainer.scrollTop + logsContainer.clientHeight >= logsContainer
                        .scrollHeight - 10;
                    logsContainer.textContent = data;

                    if (wasAtBottom) {
                        logsContainer.scrollTop = logsContainer.scrollHeight;
                    }
                })
                .catch(error => console.error('Error refreshing logs:', error));
        }

        function updateProgress(percentage) {
            $('.progress-bar').css('width', percentage + '%').text(percentage + '%');
            $('.metric-number:contains("%")').text(percentage + '%');
        }

        function downloadLogs() {
            window.open(`{{ route('patch-job-targets.show', [$patchJob, $target]) }}/logs/download`, '_blank');
        }

        // Real-time log streaming (WebSocket implementation would go here)
        function initializeLogStreaming() {
            // This would connect to a WebSocket endpoint for real-time log streaming
            // Example implementation:
            /*
            const socket = new WebSocket('ws://localhost:8080/patch-logs/{{ $target->id }}');
            socket.onmessage = function(event) {
                const logsContainer = document.getElementById('deployment_logs');
                logsContainer.textContent += event.data;
                logsContainer.scrollTop = logsContainer.scrollHeight;
            };
            */
        }

        // Initialize log streaming for active deployments
        @if ($target->status === 'deploying')
            // initializeLogStreaming();
        @endif
    </script>
@endpush
