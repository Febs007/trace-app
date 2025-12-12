@extends('layouts.app')

@section('title', 'Targets - ' . $patchJob->patch_name)

@push('css')
    <style>
        .target-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
        }

        .target-card {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            background: white;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .target-card:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
            transform: translateY(-2px);
        }

        .target-card.staged {
            border-left: 4px solid #6c757d;
        }

        .target-card.deploying {
            border-left: 4px solid #ffc107;
        }

        .target-card.awaiting_reboot {
            border-left: 4px solid #17a2b8;
        }

        .target-card.succeeded {
            border-left: 4px solid #28a745;
        }

        .target-card.failed {
            border-left: 4px solid #dc3545;
        }

        .target-card.rolled_back {
            border-left: 4px solid #fd7e14;
        }

        .target-card.skipped {
            border-left: 4px solid #6f42c1;
        }

        .stats-widget {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            text-align: center;
            margin-bottom: 20px;
        }

        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            color: #495057;
        }

        .stats-label {
            font-size: 12px;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .progress-bar-animated {
            animation: progress-bar-stripes 1s linear infinite;
        }

        .filter-panel {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .batch-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }

        .action-buttons {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .timeline-item {
            border-left: 2px solid #dee2e6;
            padding-left: 15px;
            margin-bottom: 15px;
            position: relative;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -6px;
            top: 5px;
            width: 8px;
            height: 8px;
            background: #dee2e6;
            border-radius: 50%;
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
            <h1><i class="fas fa-server mr-2"></i>Target Deployment</h1>
            <div class="section-header-breadcrumb">
                <div class="breadcrumb-item"><a href="{{ route('patch-jobs.index') }}">Patch Management</a></div>
                <div class="breadcrumb-item"><a
                        href="{{ route('patch-jobs.show', $patchJob) }}">{{ $patchJob->patch_name }}</a></div>
                <div class="breadcrumb-item active">Targets</div>
            </div>
        </div>

        <!-- Patch Header -->
        <div class="target-header">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h3 class="mb-2">{{ $patchJob->patch_name }}</h3>
                    <div class="d-flex flex-wrap mb-2">
                        <span class="badge badge-light mr-2 mb-1">
                            <i class="fas fa-server mr-1"></i>{{ $targets->total() }} Total Targets
                        </span>
                        <span class="badge badge-light mr-2 mb-1">
                            <i class="fas fa-clock mr-1"></i>{{ $patchJob->start_time->format('d/m/Y H:i') }}
                        </span>
                        @if ($patchJob->rollout_method === 'staged')
                            <span class="badge badge-light mb-1">
                                <i class="fas fa-layer-group mr-1"></i>Staged ({{ $patchJob->batch_size }} per batch)
                            </span>
                        @endif
                    </div>
                    <div class="progress" style="height: 8px;">
                        <div class="progress-bar bg-success" style="width: {{ $patchJob->progress_percentage }}%"></div>
                    </div>
                    <small class="text-white-50 mt-1">Progress: {{ $patchJob->progress_percentage }}%</small>
                </div>
                <div class="col-md-4 text-right">
                    <h4 class="mb-0">
                        {{ $patchJob->targets->where('status', 'succeeded')->count() }}/{{ $patchJob->targets->count() }}
                    </h4>
                    <small class="text-white-50">Completed Successfully</small>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Statistics Overview -->
            <div class="col-lg-2 col-md-4 col-6">
                <div class="stats-widget">
                    <div class="stats-number">{{ $statistics['total'] }}</div>
                    <div class="stats-label">Total</div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <div class="stats-widget">
                    <div class="stats-number text-secondary">{{ $statistics['staged'] }}</div>
                    <div class="stats-label">Staged</div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <div class="stats-widget">
                    <div class="stats-number text-warning">{{ $statistics['deploying'] }}</div>
                    <div class="stats-label">Deploying</div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <div class="stats-widget">
                    <div class="stats-number text-info">{{ $statistics['awaiting_reboot'] }}</div>
                    <div class="stats-label">Rebooting</div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <div class="stats-widget">
                    <div class="stats-number text-success">{{ $statistics['succeeded'] }}</div>
                    <div class="stats-label">Success</div>
                </div>
            </div>
            <div class="col-lg-2 col-md-4 col-6">
                <div class="stats-widget">
                    <div class="stats-number text-danger">{{ $statistics['failed'] }}</div>
                    <div class="stats-label">Failed</div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-9">
                <!-- Filter Panel -->
                <div class="filter-panel">
                    <div class="row align-items-end">
                        <div class="col-md-3">
                            <label for="status_filter">Filter Status</label>
                            <select class="form-control" id="status_filter">
                                <option value="">Semua Status</option>
                                <option value="staged">Staged</option>
                                <option value="deploying">Deploying</option>
                                <option value="awaiting_reboot">Awaiting Reboot</option>
                                <option value="succeeded">Succeeded</option>
                                <option value="failed">Failed</option>
                                <option value="rolled_back">Rolled Back</option>
                                <option value="skipped">Skipped</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label for="search_ci">Cari CI</label>
                            <input type="text" class="form-control" id="search_ci"
                                placeholder="Nama, IP, atau hostname...">
                        </div>
                        <div class="col-md-2">
                            <label for="batch_filter">Batch</label>
                            <select class="form-control" id="batch_filter">
                                <option value="">Semua Batch</option>
                                @for ($i = 1; $i <= $maxBatch; $i++)
                                    <option value="{{ $i }}">Batch {{ $i }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-primary btn-block" id="apply_filter">
                                <i class="fas fa-filter mr-1"></i>Filter
                            </button>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-secondary btn-block" id="reset_filter">
                                <i class="fas fa-times mr-1"></i>Reset
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Batch Information (for staged rollout) -->
                @if ($patchJob->rollout_method === 'staged')
                    <div class="batch-info">
                        <div class="row">
                            <div class="col-md-8">
                                <h6 class="mb-2"><i class="fas fa-layer-group mr-2"></i>Informasi Batch</h6>
                                <div class="d-flex flex-wrap">
                                    @foreach ($batchInfo as $batch => $info)
                                        <span
                                            class="badge badge-{{ $info['status'] === 'completed' ? 'success' : ($info['status'] === 'active' ? 'warning' : 'secondary') }} mr-2 mb-1">
                                            Batch {{ $batch }}: {{ $info['completed'] }}/{{ $info['total'] }}
                                            @if ($info['status'] === 'active')
                                                <i class="fas fa-spinner fa-spin ml-1"></i>
                                            @elseif($info['status'] === 'completed')
                                                <i class="fas fa-check ml-1"></i>
                                            @endif
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                            <div class="col-md-4 text-right">
                                @if ($nextBatch)
                                    <span class="text-muted">Next Batch: {{ $nextBatch }}</span>
                                @else
                                    <span class="text-success">All Batches Complete</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                <!-- Target List -->
                <div id="target_list">
                    @foreach ($targets as $target)
                        <div class="target-card {{ $target->status }}" data-target-id="{{ $target->id }}">
                            <div class="row align-items-center">
                                <div class="col-md-1">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input target-checkbox"
                                            id="target_{{ $target->id }}" value="{{ $target->id }}">
                                        <label class="custom-control-label" for="target_{{ $target->id }}"></label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="d-flex align-items-center">
                                        <div class="mr-3">
                                            <i class="fas fa-server fa-2x text-primary"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-1">{{ $target->ci->name }}</h6>
                                            <small class="text-muted">
                                                <i
                                                    class="fas fa-network-wired mr-1"></i>{{ $target->ci->ip_address ?? 'N/A' }}
                                                @if ($target->ci->hostname)
                                                    | <i class="fas fa-desktop mr-1"></i>{{ $target->ci->hostname }}
                                                @endif
                                            </small>
                                            @if ($patchJob->rollout_method === 'staged')
                                                <br><small class="text-info">Batch {{ $target->batch_number }}</small>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <span class="badge badge-{{ $target->status_badge_class }} badge-lg">
                                        {{ $target->status_label }}
                                    </span>
                                    @if ($target->progress_percentage)
                                        <div class="progress mt-1" style="height: 4px;">
                                            <div class="progress-bar {{ $target->status === 'deploying' ? 'progress-bar-animated progress-bar-striped' : '' }}"
                                                style="width: {{ $target->progress_percentage }}%"></div>
                                        </div>
                                    @endif
                                </div>
                                <div class="col-md-2 text-center">
                                    @if ($target->start_time)
                                        <small class="text-muted d-block">Started:</small>
                                        <small class="text-muted">{{ $target->start_time->format('H:i') }}</small>
                                    @endif
                                    @if ($target->end_time)
                                        <small class="text-muted d-block">Ended:</small>
                                        <small class="text-muted">{{ $target->end_time->format('H:i') }}</small>
                                    @endif
                                </div>
                                <div class="col-md-1 text-right">
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-outline-primary dropdown-toggle" type="button"
                                            data-toggle="dropdown">
                                            <i class="fas fa-cogs"></i>
                                        </button>
                                        <div class="dropdown-menu">
                                            <a class="dropdown-item"
                                                href="{{ route('patch-job-targets.show', [$patchJob, $target]) }}">
                                                <i class="fas fa-eye mr-2"></i>Detail
                                            </a>
                                            @if (in_array($target->status, ['staged', 'failed']))
                                                <form
                                                    action="{{ route('patch-job-targets.start-target', [$patchJob, $target]) }}"
                                                    method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item">
                                                        <i class="fas fa-play mr-2"></i>Start
                                                    </button>
                                                </form>
                                            @endif
                                            @if ($target->status === 'failed')
                                                <form
                                                    action="{{ route('patch-job-targets.retry-target', [$patchJob, $target]) }}"
                                                    method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item">
                                                        <i class="fas fa-redo mr-2"></i>Retry
                                                    </button>
                                                </form>
                                            @endif
                                            @if (in_array($target->status, ['staged', 'deploying', 'failed']))
                                                <form
                                                    action="{{ route('patch-job-targets.skip-target', [$patchJob, $target]) }}"
                                                    method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item">
                                                        <i class="fas fa-forward mr-2"></i>Skip
                                                    </button>
                                                </form>
                                            @endif
                                            @if (in_array($target->status, ['succeeded', 'failed']))
                                                <form
                                                    action="{{ route('patch-job-targets.rollback-target', [$patchJob, $target]) }}"
                                                    method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item text-danger"
                                                        onclick="return confirm('Rollback target ini?')">
                                                        <i class="fas fa-undo mr-2"></i>Rollback
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @if ($target->error_message)
                                <div class="row mt-2">
                                    <div class="col-12">
                                        <div class="alert alert-danger alert-sm mb-0">
                                            <i class="fas fa-exclamation-triangle mr-2"></i>
                                            {{ $target->error_message }}
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach

                    <!-- Pagination -->
                    <div class="d-flex justify-content-center">
                        {{ $targets->links() }}
                    </div>
                </div>
            </div>

            <!-- Control Panel -->
            <div class="col-lg-3">
                <!-- Bulk Actions -->
                <div class="action-buttons">
                    <h6><i class="fas fa-tools mr-2"></i>Bulk Actions</h6>
                    <div class="mb-3">
                        <button class="btn btn-outline-primary btn-sm btn-block" id="select_all">
                            <i class="fas fa-check-square mr-1"></i>Select All
                        </button>
                        <button class="btn btn-outline-secondary btn-sm btn-block" id="select_none">
                            <i class="fas fa-square mr-1"></i>Select None
                        </button>
                    </div>
                    <div class="mb-3">
                        <select class="form-control form-control-sm" id="bulk_action">
                            <option value="">Choose Action...</option>
                            <option value="start">Start Selected</option>
                            <option value="retry">Retry Selected</option>
                            <option value="skip">Skip Selected</option>
                            <option value="rollback">Rollback Selected</option>
                        </select>
                    </div>
                    <button class="btn btn-primary btn-sm btn-block" id="execute_bulk_action">
                        <i class="fas fa-play mr-1"></i>Execute Action
                    </button>
                </div>

                <!-- Deployment Controls -->
                @if ($patchJob->overall_status === 'in_progress')
                    <div class="action-buttons">
                        <h6><i class="fas fa-cogs mr-2"></i>Deployment Control</h6>
                        @if ($patchJob->rollout_method === 'staged' && $nextBatch)
                            <form action="{{ route('patch-job-targets.start-next-batch', $patchJob) }}" method="POST"
                                class="mb-2">
                                @csrf
                                <button type="submit" class="btn btn-success btn-sm btn-block">
                                    <i class="fas fa-forward mr-1"></i>Start Batch {{ $nextBatch }}
                                </button>
                            </form>
                        @endif
                        <form action="{{ route('patch-jobs.pause', $patchJob) }}" method="POST" class="mb-2">
                            @csrf
                            <button type="submit" class="btn btn-warning btn-sm btn-block">
                                <i class="fas fa-pause mr-1"></i>Pause Deployment
                            </button>
                        </form>
                        <a href="{{ route('patch-job-targets.export-status', $patchJob) }}"
                            class="btn btn-info btn-sm btn-block">
                            <i class="fas fa-download mr-1"></i>Export Status
                        </a>
                    </div>
                @endif

                <!-- Recent Activity -->
                <div class="card">
                    <div class="card-header">
                        <h4><i class="fas fa-history mr-2"></i>Recent Activity</h4>
                    </div>
                    <div class="card-body p-3">
                        <div style="max-height: 300px; overflow-y: auto;">
                            @if ($recentActivity->count() > 0)
                                @foreach ($recentActivity as $activity)
                                    <div
                                        class="timeline-item {{ $activity->status === 'succeeded'
                                            ? 'success'
                                            : ($activity->status === 'failed'
                                                ? 'danger'
                                                : ($activity->status === 'deploying'
                                                    ? 'warning'
                                                    : 'info')) }}">
                                        <small class="d-block font-weight-bold">{{ $activity->ci->name }}</small>
                                        <small class="text-muted">
                                            {{ $activity->status_label }}
                                            @if ($activity->start_time)
                                                - {{ $activity->start_time->diffForHumans() }}
                                            @endif
                                        </small>
                                    </div>
                                @endforeach
                            @else
                                <div class="text-center text-muted py-3">
                                    <i class="fas fa-clock fa-2x mb-2"></i>
                                    <p>No recent activity</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Auto-refresh every 30 seconds for active deployments
            @if ($patchJob->overall_status === 'in_progress')
                setInterval(function() {
                    refreshTargetList();
                }, 30000);
            @endif

            // Filter functionality
            $('#apply_filter').click(function() {
                applyFilter();
            });

            $('#reset_filter').click(function() {
                $('#status_filter').val('');
                $('#search_ci').val('');
                $('#batch_filter').val('');
                applyFilter();
            });

            // Bulk selection
            $('#select_all').click(function() {
                $('.target-checkbox').prop('checked', true);
                updateBulkActionButton();
            });

            $('#select_none').click(function() {
                $('.target-checkbox').prop('checked', false);
                updateBulkActionButton();
            });

            $('.target-checkbox').change(function() {
                updateBulkActionButton();
            });

            // Bulk action execution
            $('#execute_bulk_action').click(function() {
                const action = $('#bulk_action').val();
                const selected = $('.target-checkbox:checked').map(function() {
                    return $(this).val();
                }).get();

                if (!action || selected.length === 0) {
                    alert('Please select an action and at least one target');
                    return;
                }

                if (confirm(`Are you sure you want to ${action} ${selected.length} targets?`)) {
                    executeBulkAction(action, selected);
                }
            });

            // Real-time status updates
            function refreshTargetList() {
                fetch(`{{ route('patch-job-targets.get-status', $patchJob) }}`)
                    .then(response => response.json())
                    .then(data => {
                        updateTargetStatuses(data);
                    })
                    .catch(error => console.error('Error:', error));
            }

            function updateTargetStatuses(data) {
                data.targets.forEach(function(target) {
                    const card = $(`.target-card[data-target-id="${target.id}"]`);
                    if (card.length) {
                        // Update status badge
                        const badge = card.find('.badge');
                        badge.removeClass().addClass(`badge badge-${target.status_badge_class} badge-lg`);
                        badge.text(target.status_label);

                        // Update progress bar
                        const progressBar = card.find('.progress-bar');
                        if (target.progress_percentage) {
                            progressBar.css('width', target.progress_percentage + '%');
                            if (target.status === 'deploying') {
                                progressBar.addClass('progress-bar-animated progress-bar-striped');
                            } else {
                                progressBar.removeClass('progress-bar-animated progress-bar-striped');
                            }
                        }

                        // Update card border color
                        card.removeClass(
                            'staged deploying awaiting_reboot succeeded failed rolled_back skipped');
                        card.addClass(target.status);
                    }
                });

                // Update statistics
                updateStatistics(data.statistics);
            }

            function updateStatistics(stats) {
                Object.keys(stats).forEach(function(key) {
                    $(`.stats-number:contains('${key}')`).text(stats[key]);
                });
            }

            function applyFilter() {
                const status = $('#status_filter').val();
                const search = $('#search_ci').val();
                const batch = $('#batch_filter').val();

                const params = new URLSearchParams(window.location.search);
                if (status) params.set('status', status);
                else params.delete('status');

                if (search) params.set('search', search);
                else params.delete('search');

                if (batch) params.set('batch', batch);
                else params.delete('batch');

                window.location.href = window.location.pathname + '?' + params.toString();
            }

            function updateBulkActionButton() {
                const selected = $('.target-checkbox:checked').length;
                const button = $('#execute_bulk_action');

                if (selected > 0) {
                    button.prop('disabled', false);
                    button.html(`<i class="fas fa-play mr-1"></i>Execute Action (${selected})`);
                } else {
                    button.prop('disabled', true);
                    button.html('<i class="fas fa-play mr-1"></i>Execute Action');
                }
            }

            function executeBulkAction(action, targetIds) {
                $.ajax({
                    url: '{{ route('patch-job-targets.bulk-action', $patchJob) }}',
                    method: 'POST',
                    data: {
                        action: action,
                        target_ids: targetIds,
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    beforeSend: function() {
                        $('#execute_bulk_action').prop('disabled', true).html(
                            '<i class="fas fa-spinner fa-spin mr-1"></i>Processing...');
                    },
                    success: function(response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert('Error: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('An error occurred while processing the bulk action');
                    },
                    complete: function() {
                        $('#execute_bulk_action').prop('disabled', false);
                        updateBulkActionButton();
                    }
                });
            }

            // Initialize bulk action button state
            updateBulkActionButton();

            // Set filter values from URL parameters
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has('status')) $('#status_filter').val(urlParams.get('status'));
            if (urlParams.has('search')) $('#search_ci').val(urlParams.get('search'));
            if (urlParams.has('batch')) $('#batch_filter').val(urlParams.get('batch'));
        });
    </script>
@endpush
