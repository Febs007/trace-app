@extends('layouts.app')

@section('title', 'Dashboard Patch Management')

@push('css')
    <style>
        .dashboard-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-left: 4px solid;
            margin-bottom: 25px;
            transition: all 0.3s ease;
        }

        .dashboard-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }

        .dashboard-card.primary {
            border-left-color: #007bff;
        }

        .dashboard-card.success {
            border-left-color: #28a745;
        }

        .dashboard-card.warning {
            border-left-color: #ffc107;
        }

        .dashboard-card.danger {
            border-left-color: #dc3545;
        }

        .dashboard-card.info {
            border-left-color: #17a2b8;
        }

        .dashboard-card.secondary {
            border-left-color: #6c757d;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            line-height: 1;
            margin-bottom: 10px;
        }

        .stat-label {
            color: #6c757d;
            font-size: 14px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-change {
            font-size: 12px;
            padding: 2px 8px;
            border-radius: 10px;
        }

        .chart-container {
            position: relative;
            height: 300px;
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .quick-action-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .quick-action-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.3);
        }

        .quick-action-card .btn {
            background: rgba(255, 255, 255, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: white;
            border-radius: 25px;
            padding: 10px 25px;
            font-weight: 600;
        }

        .quick-action-card .btn:hover {
            background: white;
            color: #667eea;
        }

        .activity-feed {
            max-height: 400px;
            overflow-y: auto;
        }

        .activity-item {
            border-left: 3px solid #dee2e6;
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
            border-radius: 0 8px 8px 0;
            position: relative;
        }

        .activity-item::before {
            content: '';
            position: absolute;
            left: -6px;
            top: 20px;
            width: 8px;
            height: 8px;
            background: #dee2e6;
            border-radius: 50%;
        }

        .activity-item.success {
            border-left-color: #28a745;
        }

        .activity-item.success::before {
            background: #28a745;
        }

        .activity-item.warning {
            border-left-color: #ffc107;
        }

        .activity-item.warning::before {
            background: #ffc107;
        }

        .activity-item.danger {
            border-left-color: #dc3545;
        }

        .activity-item.danger::before {
            background: #dc3545;
        }

        .activity-item.info {
            border-left-color: #17a2b8;
        }

        .activity-item.info::before {
            background: #17a2b8;
        }

        .progress-ring {
            width: 120px;
            height: 120px;
        }

        .upcoming-patch {
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 10px;
            background: white;
            transition: all 0.3s ease;
        }

        .upcoming-patch:hover {
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            border-color: #007bff;
        }

        .system-health {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
        }

        .filter-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
        }
    </style>
@endpush

@section('content')
    <section class="section">
        <div class="section-header">
            <h1><i class="fas fa-chart-pie mr-2"></i>Dashboard Patch Management</h1>
            <div class="section-header-breadcrumb">
                <div class="breadcrumb-item active">Dashboard</div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <div class="row align-items-end">
                <div class="col-md-3">
                    <label for="filter_period">Periode</label>
                    <select class="form-control" id="filter_period">
                        <option value="7">7 Hari Terakhir</option>
                        <option value="30" selected>30 Hari Terakhir</option>
                        <option value="90">90 Hari Terakhir</option>
                        <option value="365">1 Tahun Terakhir</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="filter_environment">Environment</label>
                    <select class="form-control" id="filter_environment">
                        <option value="">Semua Environment</option>
                        <option value="production">Production</option>
                        <option value="staging">Staging</option>
                        <option value="development">Development</option>
                        <option value="test">Test</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="filter_category">Kategori</label>
                    <select class="form-control" id="filter_category">
                        <option value="">Semua Kategori</option>
                        <option value="security">Security</option>
                        <option value="critical">Critical</option>
                        <option value="regular">Regular</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button class="btn btn-primary btn-block" id="apply_filter">
                        <i class="fas fa-filter mr-1"></i>Terapkan Filter
                    </button>
                </div>
            </div>
        </div>

        <!-- Overview Statistics -->
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card primary">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number text-primary" id="total_patches">{{ $stats['total_patches'] }}</div>
                            <div class="stat-label">Total Patch Jobs</div>
                            @if ($stats['patches_change'] !== 0)
                                <span
                                    class="stat-change badge badge-{{ $stats['patches_change'] > 0 ? 'success' : 'danger' }}">
                                    {{ $stats['patches_change'] > 0 ? '+' : '' }}{{ $stats['patches_change'] }}%
                                </span>
                            @endif
                        </div>
                        <div>
                            <i class="fas fa-download fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card success">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number text-success" id="success_rate">
                                {{ number_format($stats['success_rate'], 1) }}%</div>
                            <div class="stat-label">Success Rate</div>
                            @if ($stats['success_rate_change'] !== 0)
                                <span
                                    class="stat-change badge badge-{{ $stats['success_rate_change'] > 0 ? 'success' : 'danger' }}">
                                    {{ $stats['success_rate_change'] > 0 ? '+' : '' }}{{ number_format($stats['success_rate_change'], 1) }}%
                                </span>
                            @endif
                        </div>
                        <div>
                            <i class="fas fa-check-circle fa-2x text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card warning">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number text-warning" id="active_patches">{{ $stats['active_patches'] }}</div>
                            <div class="stat-label">Patches Aktif</div>
                        </div>
                        <div>
                            <i class="fas fa-cog fa-spin fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card info">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number text-info" id="total_targets">{{ $stats['total_targets'] }}</div>
                            <div class="stat-label">Total Target</div>
                        </div>
                        <div>
                            <i class="fas fa-server fa-2x text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Remediation Statistics -->
        <div class="row">
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card danger">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number text-danger" id="open_remediations">
                                {{ $remediationStats['open_remediations'] ?? 0 }}</div>
                            <div class="stat-label">Remediasi Open</div>
                        </div>
                        <div>
                            <i class="fas fa-exclamation-triangle fa-2x text-danger"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card warning">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number text-warning" id="inprogress_remediations">
                                {{ $remediationStats['in_progress_remediations'] ?? 0 }}</div>
                            <div class="stat-label">Sedang Ditangani</div>
                        </div>
                        <div>
                            <i class="fas fa-tools fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card success">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number text-success" id="resolved_remediations">
                                {{ $remediationStats['resolved_remediations'] ?? 0 }}</div>
                            <div class="stat-label">Resolved</div>
                        </div>
                        <div>
                            <i class="fas fa-check-circle fa-2x text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card secondary">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="stat-number text-secondary" id="total_failed_targets">
                                {{ $remediationStats['failed_targets'] ?? 0 }}</div>
                            <div class="stat-label">Target Gagal</div>
                        </div>
                        <div>
                            <i class="fas fa-times-circle fa-2x text-secondary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Health Overview -->
        <div class="row">
            <div class="col-lg-12">
                <div class="system-health">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h4 class="mb-3">Ringkasan Kesehatan Sistem</h4>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="text-center">
                                        <h5 class="mb-1">{{ $systemHealth['healthy_systems'] }}</h5>
                                        <small>Sistem Sehat</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center">
                                        <h5 class="mb-1">{{ $systemHealth['pending_patches'] }}</h5>
                                        <small>Patches Tertunda</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center">
                                        <h5 class="mb-1">{{ $systemHealth['critical_systems'] }}</h5>
                                        <small>Sistem Kritis</small>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="text-center">
                                        <h5 class="mb-1">{{ number_format($systemHealth['compliance_rate'], 1) }}%</h5>
                                        <small>Tingkat Kepatuhan</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-center">
                            <div class="progress-ring">
                                <canvas id="healthChart" width="120" height="120"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Patch Trends Chart -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h4><i class="fas fa-chart-line mr-2"></i>Trend Manajemen Patch</h4>
                        <div class="card-header-action">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-sm btn-outline-primary active"
                                    data-chart="monthly">Bulanan</button>
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                    data-chart="weekly">Mingguan</button>
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                    data-chart="daily">Harian</button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="patchTrendChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="col-lg-4">
                <div class="quick-action-card">
                    <h5 class="mb-3">Aksi Cepat</h5>
                    <div class="d-grid gap-2">
                        <a href="{{ route('patch-jobs.create') }}" class="btn mb-2">
                            <i class="fas fa-plus mr-2"></i>Buat Patch Job Baru
                        </a>
                        <a href="{{ route('patch-jobs.index') }}?filter=active" class="btn mb-2">
                            <i class="fas fa-list mr-2"></i>Lihat Patch Aktif
                        </a>
                        <a href="{{ route('patch-jobs.index') }}?filter=scheduled" class="btn mb-2">
                            <i class="fas fa-calendar mr-2"></i>Patch Terjadwal
                        </a>
                        <button class="btn mb-2" onclick="refreshDashboard()">
                            <i class="fas fa-sync mr-2"></i>Refresh Data
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Patch Status Distribution -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h4><i class="fas fa-chart-pie mr-2"></i>Distribusi Status</h4>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="statusDistributionChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Environment Distribution -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h4><i class="fas fa-chart-doughnut mr-2"></i>Per Environment</h4>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="environmentChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Category Distribution -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h4><i class="fas fa-chart-bar mr-2"></i>Per Kategori</h4>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="categoryChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Recent Activity -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h4><i class="fas fa-history mr-2"></i>Aktivitas Terbaru</h4>
                        <div class="card-header-action">
                            <a href="{{ route('patch-jobs.index') }}" class="btn btn-primary btn-sm">Lihat Semua</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="activity-feed">
                            @if ($recentActivities->count() > 0)
                                @foreach ($recentActivities as $activity)
                                    <div
                                        class="activity-item {{ $activity->overall_status === 'completed_success'
                                            ? 'success'
                                            : ($activity->overall_status === 'in_progress'
                                                ? 'warning'
                                                : ($activity->overall_status === 'completed_with_failures'
                                                    ? 'danger'
                                                    : 'info')) }}">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <strong>{{ $activity->patch_name }}</strong>
                                                <br>
                                                <small class="text-muted">
                                                    {{ $activity->environment }} |
                                                    {{ ucfirst($activity->patch_category) }}
                                                </small>
                                                <br>
                                                <span
                                                    class="badge badge-{{ $activity->overall_status === 'completed_success'
                                                        ? 'success'
                                                        : ($activity->overall_status === 'in_progress'
                                                            ? 'warning'
                                                            : ($activity->overall_status === 'completed_with_failures'
                                                                ? 'danger'
                                                                : 'secondary')) }}">
                                                    {{ $activity->overall_status === 'completed_success'
                                                        ? 'Completed'
                                                        : ($activity->overall_status === 'in_progress'
                                                            ? 'In Progress'
                                                            : ($activity->overall_status === 'completed_with_failures'
                                                                ? 'Failed'
                                                                : 'Pending')) }}
                                                </span>
                                            </div>
                                            <small class="text-muted">
                                                {{ $activity->start_time->diffForHumans() }}
                                            </small>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="text-center py-4">
                                    <i class="fas fa-clock fa-2x text-muted mb-2"></i>
                                    <p class="text-muted">Belum ada aktivitas terbaru</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Upcoming Patches -->
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header">
                        <h4><i class="fas fa-calendar-alt mr-2"></i>Patch Mendatang</h4>
                        <div class="card-header-action">
                            <a href="{{ route('patch-jobs.index') }}?filter=scheduled"
                                class="btn btn-primary btn-sm">Lihat Semua</a>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($upcomingPatches->count() > 0)
                            @foreach ($upcomingPatches as $patch)
                                <div class="upcoming-patch">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <strong>{{ $patch->patch_name }}</strong>
                                            <br>
                                            <small class="text-muted">
                                                <i
                                                    class="fas fa-calendar mr-1"></i>{{ $patch->start_time->format('d/m/Y H:i') }}
                                            </small>
                                            <br>
                                            <small class="text-muted">
                                                <i class="fas fa-server mr-1"></i>{{ $patch->targets_count }} targets
                                            </small>
                                        </div>
                                        <div class="text-right">
                                            <span
                                                class="badge badge-{{ $patch->patch_category === 'security'
                                                    ? 'danger'
                                                    : ($patch->patch_category === 'critical'
                                                        ? 'warning'
                                                        : 'primary') }}">
                                                {{ ucfirst($patch->patch_category) }}
                                            </span>
                                            <br>
                                            <small class="text-muted">{{ $patch->start_time->diffForHumans() }}</small>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="text-center py-4">
                                <i class="fas fa-calendar-check fa-2x text-muted mb-2"></i>
                                <p class="text-muted">Tidak ada patch yang dijadwalkan</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        $(document).ready(function() {
            // Initialize Charts
            initializeDashboardCharts();

            // Auto-refresh every 5 minutes
            setInterval(function() {
                refreshDashboard();
            }, 300000);

            // Filter functionality
            $('#apply_filter').click(function() {
                applyDashboardFilter();
            });

            // Chart period toggle
            $('[data-chart]').click(function() {
                $('[data-chart]').removeClass('active');
                $(this).addClass('active');
                updatePatchTrendChart($(this).data('chart'));
            });
        });

        function initializeDashboardCharts() {
            // Health Overview Chart
            const healthCtx = document.getElementById('healthChart').getContext('2d');
            new Chart(healthCtx, {
                type: 'doughnut',
                data: {
                    datasets: [{
                        data: [{{ $systemHealth['compliance_rate'] }},
                            {{ 100 - $systemHealth['compliance_rate'] }}
                        ],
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

            // Patch Trend Chart
            const trendCtx = document.getElementById('patchTrendChart').getContext('2d');
            window.patchTrendChart = new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: {!! json_encode($trendData['labels']) !!},
                    datasets: [{
                            label: 'Patches Deployed',
                            data: {!! json_encode($trendData['deployed']) !!},
                            borderColor: '#28a745',
                            backgroundColor: 'rgba(40, 167, 69, 0.1)',
                            tension: 0.4,
                            fill: true
                        },
                        {
                            label: 'Failed Patches',
                            data: {!! json_encode($trendData['failed']) !!},
                            borderColor: '#dc3545',
                            backgroundColor: 'rgba(220, 53, 69, 0.1)',
                            tension: 0.4,
                            fill: true
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top'
                        }
                    }
                }
            });

            // Status Distribution Chart
            const statusCtx = document.getElementById('statusDistributionChart').getContext('2d');
            new Chart(statusCtx, {
                type: 'pie',
                data: {
                    labels: ['Completed', 'In Progress', 'Failed', 'Pending'],
                    datasets: [{
                        data: [
                            {{ $statusDistribution['completed'] }},
                            {{ $statusDistribution['in_progress'] }},
                            {{ $statusDistribution['failed'] }},
                            {{ $statusDistribution['pending'] }}
                        ],
                        backgroundColor: ['#28a745', '#ffc107', '#dc3545', '#6c757d']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            // Environment Distribution Chart
            const envCtx = document.getElementById('environmentChart').getContext('2d');
            new Chart(envCtx, {
                type: 'doughnut',
                data: {
                    labels: {!! json_encode(array_keys($environmentDistribution)) !!},
                    datasets: [{
                        data: {!! json_encode(array_values($environmentDistribution)) !!},
                        backgroundColor: ['#007bff', '#28a745', '#ffc107', '#dc3545']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            // Category Distribution Chart
            const catCtx = document.getElementById('categoryChart').getContext('2d');
            new Chart(catCtx, {
                type: 'bar',
                data: {
                    labels: {!! json_encode(array_keys($categoryDistribution)) !!},
                    datasets: [{
                        data: {!! json_encode(array_values($categoryDistribution)) !!},
                        backgroundColor: ['#dc3545', '#ffc107', '#28a745']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });
        }

        function refreshDashboard() {
            // Show loading state
            $('body').append('<div class="overlay"><i class="fas fa-2x fa-sync-alt fa-spin"></i></div>');

            // Reload page to refresh data
            setTimeout(function() {
                window.location.reload();
            }, 1000);
        }

        function applyDashboardFilter() {
            const period = $('#filter_period').val();
            const environment = $('#filter_environment').val();
            const category = $('#filter_category').val();

            // Build query parameters
            const params = new URLSearchParams();
            if (period) params.append('period', period);
            if (environment) params.append('environment', environment);
            if (category) params.append('category', category);

            // Reload with filters
            window.location.href = '{{ route('patch-jobs.dashboard') }}?' + params.toString();
        }

        function updatePatchTrendChart(period) {
            // This would make an AJAX call to get data for different periods
            fetch(`{{ route('patch-jobs.dashboard') }}/trend-data?period=${period}`)
                .then(response => response.json())
                .then(data => {
                    window.patchTrendChart.data.labels = data.labels;
                    window.patchTrendChart.data.datasets[0].data = data.deployed;
                    window.patchTrendChart.data.datasets[1].data = data.failed;
                    window.patchTrendChart.update();
                })
                .catch(error => console.error('Error:', error));
        }

        // Real-time updates for active patches
        function updateActivePatches() {
            fetch('{{ route('patch-jobs.dashboard') }}/active-stats')
                .then(response => response.json())
                .then(data => {
                    $('#active_patches').text(data.active_patches);
                    $('#total_targets').text(data.total_targets);
                })
                .catch(error => console.error('Error:', error));
        }

        // Update active patches every 30 seconds
        setInterval(updateActivePatches, 30000);
    </script>
@endpush
