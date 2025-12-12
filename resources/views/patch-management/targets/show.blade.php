@extends('layouts.app')

@section('title', 'Detail Target - ' . ($target->ci ? $target->ci->name : 'Target'))

@push('css')
    <style>
        .status-timeline {
            position: relative;
            padding-left: 20px;
        }

        .status-timeline::before {
            content: '';
            position: absolute;
            left: 8px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #dee2e6;
        }

        .timeline-item {
            position: relative;
            padding-bottom: 20px;
        }

        .timeline-item::before {
            content: '';
            position: absolute;
            left: -16px;
            top: 5px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #6c757d;
            border: 2px solid #fff;
            box-shadow: 0 0 0 2px #dee2e6;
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

        .target-info-table th {
            width: 30%;
            background-color: #f8f9fa;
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
            <h1><i class="fas fa-bullseye mr-2"></i>Detail Target</h1>
            <div class="section-header-breadcrumb">
                <div class="breadcrumb-item"><a href="{{ route('patch-jobs.index') }}">Manajemen Patch</a></div>
                <div class="breadcrumb-item"><a
                        href="{{ route('patch-jobs.show', $patchJob) }}">{{ $patchJob->patch_name }}</a></div>
                <div class="breadcrumb-item"><a href="{{ route('patch-job-targets.index', $patchJob) }}">Target</a></div>
                <div class="breadcrumb-item active">{{ $target->ci->name ?? 'Target Detail' }}</div>
            </div>
        </div>

        <div class="section-body">
            <div class="row">
                <div class="col-md-8">
                    <!-- Target Information -->
                    <div class="card">
                        <div class="card-header">
                            <h4><i class="fas fa-server mr-2"></i>Informasi Target</h4>
                        </div>
                        <div class="card-body p-0">
                            <table class="table target-info-table mb-0">
                                <tr>
                                    <th>Nama CI</th>
                                    <td>{{ $target->ci->name ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Hostname</th>
                                    <td>{{ $target->ci->hostname ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>IP Address</th>
                                    <td>{{ $target->ci->ip_address ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>MAC Address</th>
                                    <td>{{ $target->ci->mac_address ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>OS Version</th>
                                    <td>{{ $target->ci->os_version ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>CPU</th>
                                    <td>{{ $target->ci->cpu ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>RAM</th>
                                    <td>{{ $target->ci->ram_gb ? $target->ci->ram_gb . ' GB' : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Storage</th>
                                    <td>{{ $target->ci->storage_gb ? $target->ci->storage_gb . ' GB' : 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th>Status CI</th>
                                    <td>
                                        <span
                                            class="badge badge-{{ $target->ci->status === 'active' ? 'success' : ($target->ci->status === 'standby' ? 'warning' : 'secondary') }}">
                                            {{ ucfirst($target->ci->status) }}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <!-- Deployment History / Logs -->
                    <div class="card">
                        <div class="card-header">
                            <h4><i class="fas fa-history mr-2"></i>Riwayat Deployment</h4>
                        </div>
                        <div class="card-body">
                            <div class="status-timeline">
                                <div
                                    class="timeline-item {{ $target->status === 'succeeded' ? 'success' : ($target->status === 'failed' ? 'danger' : 'info') }}">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong>Status Saat Ini</strong>
                                            <br>
                                            <span
                                                class="badge badge-{{ $target->status === 'succeeded' ? 'success' : ($target->status === 'failed' ? 'danger' : ($target->status === 'deploying' ? 'warning' : ($target->status === 'awaiting_reboot' ? 'info' : 'secondary'))) }}">
                                                {{ $target->status === 'staged' ? 'Menunggu' : ($target->status === 'deploying' ? 'Deploying' : ($target->status === 'awaiting_reboot' ? 'Menunggu Reboot' : ($target->status === 'succeeded' ? 'Berhasil' : 'Gagal'))) }}
                                            </span>
                                        </div>
                                        <small class="text-muted">
                                            {{ $target->updated_at->format('d/m/Y H:i:s') }}
                                        </small>
                                    </div>
                                    @if ($target->error_message)
                                        <div class="mt-2">
                                            <small class="text-danger">
                                                <strong>Error:</strong> {{ $target->error_message }}
                                                @if ($target->error_code)
                                                    <br><strong>Error Code:</strong> {{ $target->error_code }}
                                                @endif
                                            </small>
                                        </div>
                                    @endif
                                </div>

                                @if ($target->end_time)
                                    <div
                                        class="timeline-item {{ $target->status === 'succeeded' ? 'success' : 'danger' }}">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <strong>Deployment
                                                    {{ $target->status === 'succeeded' ? 'Selesai' : 'Gagal' }}</strong>
                                            </div>
                                            <small class="text-muted">
                                                {{ $target->end_time->format('d/m/Y H:i:s') }}
                                            </small>
                                        </div>
                                    </div>
                                @endif

                                @if ($target->start_time)
                                    <div class="timeline-item warning">
                                        <div class="d-flex justify-content-between">
                                            <div>
                                                <strong>Deployment Dimulai</strong>
                                            </div>
                                            <small class="text-muted">
                                                {{ $target->start_time->format('d/m/Y H:i:s') }}
                                            </small>
                                        </div>
                                    </div>
                                @endif

                                <div class="timeline-item">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong>Target Ditambahkan</strong>
                                        </div>
                                        <small class="text-muted">
                                            {{ $target->created_at->format('d/m/Y H:i:s') }}
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <!-- Current Status -->
                    <div class="card">
                        <div class="card-header">
                            <h4><i class="fas fa-info-circle mr-2"></i>Status Deployment</h4>
                        </div>
                        <div class="card-body text-center">
                            <div class="mb-3">
                                <i
                                    class="fas fa-{{ $target->status === 'succeeded' ? 'check-circle text-success' : ($target->status === 'failed' ? 'times-circle text-danger' : ($target->status === 'deploying' ? 'spinner fa-spin text-warning' : ($target->status === 'awaiting_reboot' ? 'clock text-info' : 'pause-circle text-secondary'))) }} fa-4x"></i>
                            </div>
                            <h5 class="mb-3">
                                {{ $target->status === 'staged' ? 'Menunggu Deployment' : ($target->status === 'deploying' ? 'Sedang Deploying' : ($target->status === 'awaiting_reboot' ? 'Menunggu Reboot' : ($target->status === 'succeeded' ? 'Deployment Berhasil' : 'Deployment Gagal'))) }}
                            </h5>

                            @if ($target->start_time && $target->end_time)
                                <p class="text-muted">
                                    <strong>Durasi:</strong>
                                    {{ $target->formatted_execution_duration ?: '< 1 menit' }}
                                </p>
                            @elseif($target->start_time)
                                <p class="text-muted">
                                    <strong>Berjalan selama:</strong>
                                    {{ $target->start_time->setTimezone('Asia/Jakarta')->diffForHumans() }}
                                </p>
                            @endif
                        </div>
                    </div>

                    <!-- Time Monitor -->
                    <div class="card">
                        <div class="card-header">
                            <h4><i class="fas fa-clock mr-2"></i>Time Monitor</h4>
                        </div>
                        <div class="card-body">
                            <div id="time-status" class="text-center">
                                <div class="mb-2">
                                    <strong>End Time:</strong><br>
                                    <span class="text-primary">{{ $patchJob->end_time->format('d/m/Y H:i:s') }}</span>
                                </div>
                                <div id="countdown-display" class="mb-3">
                                    <span class="badge badge-secondary">Loading...</span>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="forceRefresh()">
                                    <i class="fas fa-sync mr-1"></i>Refresh Manual
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="card">
                        <div class="card-header">
                            <h4><i class="fas fa-cogs mr-2"></i>Actions</h4>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                @if ($target->status === 'staged')
                                    <form action="{{ route('patch-job-targets.start-deployment', [$patchJob, $target]) }}"
                                        method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-block">
                                            <i class="fas fa-play mr-2"></i>Mulai Deployment
                                        </button>
                                    </form>
                                @endif

                                @if ($target->status === 'deploying')
                                    <form
                                        action="{{ route('patch-job-targets.mark-awaiting-reboot', [$patchJob, $target]) }}"
                                        method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-info btn-block">
                                            <i class="fas fa-clock mr-2"></i>Tandai Menunggu Reboot
                                        </button>
                                    </form>
                                    <form action="{{ route('patch-job-targets.mark-succeeded', [$patchJob, $target]) }}"
                                        method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-block">
                                            <i class="fas fa-check mr-2"></i>Tandai Berhasil
                                        </button>
                                    </form>
                                    <button type="button" class="btn btn-danger btn-block" data-toggle="modal"
                                        data-target="#markFailedModal">
                                        <i class="fas fa-times mr-2"></i>Tandai Gagal
                                    </button>
                                @endif

                                @if ($target->status === 'awaiting_reboot')
                                    <form action="{{ route('patch-job-targets.mark-succeeded', [$patchJob, $target]) }}"
                                        method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-success btn-block">
                                            <i class="fas fa-check mr-2"></i>Tandai Berhasil
                                        </button>
                                    </form>
                                    <button type="button" class="btn btn-danger btn-block" data-toggle="modal"
                                        data-target="#markFailedModal">
                                        <i class="fas fa-times mr-2"></i>Tandai Gagal
                                    </button>
                                @endif

                                @if ($target->status === 'failed')
                                    <form action="{{ route('patch-job-targets.retry', [$patchJob, $target]) }}"
                                        method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-warning btn-block">
                                            <i class="fas fa-redo mr-2"></i>Coba Ulang
                                        </button>
                                    </form>
                                @endif

                                <a href="{{ route('patch-job-targets.index', $patchJob) }}"
                                    class="btn btn-secondary btn-block">
                                    <i class="fas fa-list mr-2"></i>Kembali ke Daftar
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Patch Job Info -->
                    <div class="card">
                        <div class="card-header">
                            <h4><i class="fas fa-box mr-2"></i>Info Patch Job</h4>
                        </div>
                        <div class="card-body p-0">
                            <table class="table mb-0">
                                <tr>
                                    <td><strong>Nama:</strong></td>
                                    <td>{{ $patchJob->patch_name }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Kategori:</strong></td>
                                    <td>
                                        <span
                                            class="badge badge-{{ $patchJob->patch_category === 'security' ? 'danger' : ($patchJob->patch_category === 'critical' ? 'warning' : 'success') }}">
                                            {{ ucfirst($patchJob->patch_category) }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>Vendor:</strong></td>
                                    <td>{{ ucfirst($patchJob->vendor) }}</td>
                                </tr>
                                <tr>
                                    <td><strong>Environment:</strong></td>
                                    <td>{{ ucfirst($patchJob->environment) }}</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Mark Failed Modal -->
    <div class="modal fade" id="markFailedModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tandai Deployment Gagal</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <form action="{{ route('patch-job-targets.mark-failed', [$patchJob, $target]) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="error_code">Error Code (Opsional)</label>
                            <input type="text" class="form-control" id="error_code" name="error_code"
                                placeholder="contoh: ERR001">
                        </div>
                        <div class="form-group">
                            <label for="error_message">Pesan Error <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="error_message" name="error_message" rows="3" required
                                placeholder="Jelaskan alasan kegagalan deployment..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">Tandai Gagal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        let autoCompletionInterval;
        let refreshInterval;

        // Function to check if patch job has expired and needs auto completion
        function checkAutoCompletion() {
            fetch(`{{ route('patch-jobs.check-expired', $patchJob->id) }}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.needs_auto_completion) {
                        console.log('Patch job expired, triggering auto completion...');
                        triggerAutoCompletion();
                    }

                    // Update time display
                    updateTimeDisplay(data.current_time, data.end_time, data.has_expired);
                })
                .catch(error => {
                    console.error('Error checking expiration:', error);
                });
        }

        // Function to trigger auto completion
        function triggerAutoCompletion() {
            fetch('{{ route('patch-jobs.auto-complete-expired') }}', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    console.log('Auto completion result:', data);
                    if (data.success && data.completed_count > 0) {
                        // Show notification
                        showAutoCompletionNotification(data);

                        // Refresh page after 2 seconds
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                    }
                })
                .catch(error => {
                    console.error('Error during auto completion:', error);
                });
        }

        // Function to show auto completion notification
        function showAutoCompletionNotification(data) {
            // Create notification element
            const notification = document.createElement('div');
            notification.className = 'alert alert-info alert-dismissible fade show position-fixed';
            notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            notification.innerHTML = `
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
                <strong><i class="fas fa-clock mr-2"></i>Auto Completion</strong><br>
                ${data.completed_count} target telah diselesaikan otomatis karena melewati batas waktu.
                <br><small>Halaman akan di-refresh otomatis...</small>
            `;

            document.body.appendChild(notification);

            // Auto remove after 5 seconds
            setTimeout(() => {
                notification.remove();
            }, 5000);
        }

        // Function to update time display
        function updateTimeDisplay(currentTime, endTime, hasExpired) {
            const countdownDisplay = document.getElementById('countdown-display');
            if (!countdownDisplay) return;

            const currentDateTime = new Date(currentTime);
            const endDateTime = new Date(endTime);
            const timeDiff = endDateTime - currentDateTime;

            if (hasExpired) {
                countdownDisplay.innerHTML = `
                    <span class="badge badge-danger badge-lg">
                        <i class="fas fa-exclamation-triangle mr-2"></i>Waktu Berakhir!
                    </span>
                `;

                // Add expired notification to top
                let expiredAlert = document.getElementById('expired-alert');
                if (!expiredAlert) {
                    expiredAlert = document.createElement('div');
                    expiredAlert.id = 'expired-alert';
                    expiredAlert.className = 'alert alert-danger alert-dismissible fade show';
                    expiredAlert.innerHTML = `
                        <button type="button" class="close" data-dismiss="alert">
                            <span>&times;</span>
                        </button>
                        <strong><i class="fas fa-clock mr-2"></i>Perhatian!</strong>
                        Patch job telah melewati batas waktu. Sistem akan menyelesaikan target otomatis.
                    `;

                    const sectionBody = document.querySelector('.section-body');
                    if (sectionBody) {
                        sectionBody.insertBefore(expiredAlert, sectionBody.firstChild);
                    }
                }
            } else if (timeDiff > 0) {
                const hours = Math.floor(timeDiff / (1000 * 60 * 60));
                const minutes = Math.floor((timeDiff % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((timeDiff % (1000 * 60)) / 1000);

                let badgeClass = 'badge-success';
                if (timeDiff < 600000) { // Less than 10 minutes
                    badgeClass = 'badge-danger';
                } else if (timeDiff < 1800000) { // Less than 30 minutes
                    badgeClass = 'badge-warning';
                }

                countdownDisplay.innerHTML = `
                    <span class="badge ${badgeClass} badge-lg">
                        <i class="fas fa-clock mr-2"></i>
                        ${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}
                    </span>
                    <br><small class="text-muted mt-1">Sisa waktu deployment</small>
                `;
            } else {
                countdownDisplay.innerHTML = `
                    <span class="badge badge-secondary badge-lg">
                        <i class="fas fa-stop mr-2"></i>Berakhir
                    </span>
                `;
            }
        }

        // Real-time countdown function
        function startRealTimeCountdown() {
            const endTime = new Date('{{ $patchJob->end_time->format('Y-m-d H:i:s') }}');

            const updateCountdown = () => {
                const now = new Date();
                const timeDiff = endTime - now;

                const countdownDisplay = document.getElementById('countdown-display');
                if (!countdownDisplay) return;

                if (timeDiff <= 0) {
                    countdownDisplay.innerHTML = `
                        <span class="badge badge-danger badge-lg">
                            <i class="fas fa-exclamation-triangle mr-2"></i>Waktu Berakhir!
                        </span>
                    `;
                    return;
                }

                const hours = Math.floor(timeDiff / (1000 * 60 * 60));
                const minutes = Math.floor((timeDiff % (1000 * 60 * 60)) / (1000 * 60));
                const seconds = Math.floor((timeDiff % (1000 * 60)) / 1000);

                let badgeClass = 'badge-success';
                if (timeDiff < 600000) { // Less than 10 minutes
                    badgeClass = 'badge-danger';
                } else if (timeDiff < 1800000) { // Less than 30 minutes
                    badgeClass = 'badge-warning';
                }

                countdownDisplay.innerHTML = `
                    <span class="badge ${badgeClass} badge-lg">
                        <i class="fas fa-clock mr-2"></i>
                        ${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}
                    </span>
                    <br><small class="text-muted mt-1">Sisa waktu deployment</small>
                `;
            };

            // Update immediately
            updateCountdown();

            // Update every second
            return setInterval(updateCountdown, 1000);
        }

        // Start monitoring when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Start real-time countdown
            const countdownInterval = startRealTimeCountdown();

            // Check auto completion immediately
            checkAutoCompletion();

            // Set up auto completion check every 30 seconds
            autoCompletionInterval = setInterval(checkAutoCompletion, 30000);

            // Auto refresh if deployment is in progress (every 60 seconds, reduced frequency due to real-time countdown)
            @if (in_array($target->status, ['deploying', 'awaiting_reboot', 'staged']))
                refreshInterval = setInterval(() => {
                    // Only reload if no auto completion is pending
                    const now = new Date();
                    const endTime = new Date('{{ $patchJob->end_time->format('Y-m-d H:i:s') }}');

                    if (now < endTime) {
                        window.location.reload();
                    }
                }, 60000); // Increased to 60 seconds
            @endif

            // Clean up countdown interval when leaving page
            window.addEventListener('beforeunload', function() {
                if (countdownInterval) clearInterval(countdownInterval);
            });
        });

        // Clean up intervals when leaving page
        window.addEventListener('beforeunload', function() {
            if (autoCompletionInterval) {
                clearInterval(autoCompletionInterval);
            }
            if (refreshInterval) {
                clearInterval(refreshInterval);
            }
        });

        // Manual refresh button (optional)
        function forceRefresh() {
            window.location.reload();
        }
    </script>
@endpush
