@extends('layouts.app')

@section('title', 'Laporan Kepatuhan Patch')

@section('content')
    <div class="section">
        <div class="section-header">
            <h1>📊 Laporan Kepatuhan Patch</h1>
            <div class="section-header-breadcrumb">
                <div class="breadcrumb-item active"><a href="{{ route('patch-jobs.dashboard') }}">Patch Management</a></div>
                <div class="breadcrumb-item">Compliance Report</div>
            </div>
        </div>

        <div class="section-body">
            <!-- Period Filter Card -->
            <div class="card compliance-card">
                <div class="card-header">
                    <h4><span class="section-icon"><i class="fas fa-filter"></i></span>Filter Periode Laporan</h4>
                </div>
                <div class="card-body">
                    <form method="GET" action="{{ route('patch-jobs.compliance-report') }}" class="row align-items-end">
                        <div class="col-md-3">
                            <label class="form-label">Tanggal Mulai</label>
                            <input type="date" name="start_date" class="form-control"
                                value="{{ request('start_date', $startDate->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tanggal Akhir</label>
                            <input type="date" name="end_date" class="form-control"
                                value="{{ request('end_date', $endDate->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filter Data
                            </button>
                        </div>
                        <div class="col-md-3 text-right">
                            <div class="export-buttons">
                                <a href="{{ route('patch-jobs.compliance-report.export-pdf', request()->query()) }}"
                                    class="btn btn-danger mr-2" target="_blank" data-toggle="tooltip"
                                    title="Download laporan dalam format PDF">
                                    <i class="fas fa-file-pdf"></i> Export PDF
                                </a>
                                <a href="{{ route('patch-jobs.compliance-report.export-csv', request()->query()) }}"
                                    class="btn btn-success" data-toggle="tooltip" title="Download data dalam format CSV">
                                    <i class="fas fa-file-csv"></i> Export CSV
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Overall Summary -->
            <div class="card compliance-card">
                <div class="card-header">
                    <h4><span class="section-icon"><i class="fas fa-chart-pie"></i></span>I. Ringkasan Umum</h4>
                    <div class="card-header-action">
                        <span class="badge badge-info">Periode: {{ $startDate->format('d M Y') }} -
                            {{ $endDate->format('d M Y') }}</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
                            <div class="stat-card compliance-primary">
                                <div class="icon">
                                    <i class="fas fa-percentage"></i>
                                </div>
                                <div class="value">{{ $overallSummary['compliance_rate'] }}%</div>
                                <div class="label">Patch Compliance</div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
                            <div class="stat-card compliance-info">
                                <div class="icon">
                                    <i class="fas fa-server"></i>
                                </div>
                                <div class="value">{{ number_format($overallSummary['total_devices']) }}</div>
                                <div class="label">Total Perangkat</div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
                            <div class="stat-card compliance-success">
                                <div class="icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div class="value">{{ number_format($overallSummary['succeeded_devices']) }}</div>
                                <div class="label">Berhasil Dipatch</div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6 col-sm-6 col-12">
                            <div class="stat-card compliance-danger">
                                <div class="icon">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                                <div class="value">{{ number_format($overallSummary['failed_devices']) }}</div>
                                <div class="label">Gagal Patch</div>
                            </div>
                        </div>
                    </div>

                    <!-- MTTP Section -->
                    @if (count($mttpBySeverity) > 0)
                        <div class="row mt-4">
                            <div class="col-12">
                                <h6><span class="section-icon"><i class="fas fa-clock"></i></span>Mean Time to Patch (MTTP)
                                </h6>
                                <div class="row">
                                    @foreach ($mttpBySeverity as $severity => $mttp)
                                        <div class="col-md-4">
                                            <div class="alert mttp-alert">
                                                <div class="d-flex align-items-center">
                                                    <div class="mr-3">
                                                        <i class="fas fa-stopwatch fa-2x text-primary"></i>
                                                    </div>
                                                    <div>
                                                        <strong>{{ ucfirst($severity) }} Patch:</strong>
                                                        <span class="badge badge-primary ml-2">{{ $mttp['days'] }}
                                                            hari</span><br>
                                                        <small class="text-muted">{{ $mttp['description'] }}</small>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Compliance Per OPD -->
            <div class="card compliance-card">
                <div class="card-header">
                    <h4><span class="section-icon"><i class="fas fa-building"></i></span>II. Ringkasan Per OPD</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>OPD</th>
                                    <th>Total Perangkat</th>
                                    <th>Compliance Rate</th>
                                    <th>Device Bermasalah</th>
                                    <th>Patch Severity Belum Terpasang</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($compliancePerDinas as $dinas)
                                    <tr>
                                        <td>
                                            <strong>{{ $dinas['dinas_name'] }}</strong>
                                        </td>
                                        <td>
                                            <span class="badge badge-info">{{ $dinas['total_devices'] }}</span>
                                        </td>
                                        <td>
                                            @if ($dinas['compliance_rate'] >= 80)
                                                <span class="badge badge-success">{{ $dinas['compliance_rate'] }}%</span>
                                            @elseif($dinas['compliance_rate'] >= 60)
                                                <span class="badge badge-warning">{{ $dinas['compliance_rate'] }}%</span>
                                            @else
                                                <span class="badge badge-danger">{{ $dinas['compliance_rate'] }}%</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($dinas['problem_devices'] > 0)
                                                <span class="badge badge-danger">{{ $dinas['problem_devices'] }}
                                                    perangkat</span>
                                            @else
                                                <span class="badge badge-success">0 perangkat</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div>
                                                @if ($dinas['failed_devices'] > 0)
                                                    <span
                                                        class="badge badge-danger badge-sm">{{ $dinas['failed_devices'] }}
                                                        Critical</span>
                                                @endif
                                                @if ($dinas['partial_devices'] > 0)
                                                    <span
                                                        class="badge badge-warning badge-sm">{{ $dinas['partial_devices'] }}
                                                        Security</span>
                                                @endif
                                                @if ($dinas['failed_devices'] == 0 && $dinas['partial_devices'] == 0)
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">Tidak ada data untuk periode ini
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Out-of-date Devices -->
            @if (count($outOfDateDevices) > 0)
                <div class="card compliance-card">
                    <div class="card-header">
                        <h4><span class="section-icon"><i class="fas fa-exclamation-triangle"></i></span>III. Daftar
                            Perangkat Out-of-date</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Hostname</th>
                                        <th>OPD</th>
                                        <th>Patch Required</th>
                                        <th>Last Update</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($outOfDateDevices as $device)
                                        <tr>
                                            <td><strong>{{ $device['hostname'] }}</strong></td>
                                            <td>{{ $device['dinas_name'] }}</td>
                                            <td><code>{{ $device['patch_required'] }}</code></td>
                                            <td>{{ $device['last_update'] }}</td>
                                            <td><span class="badge badge-warning">{{ $device['status'] }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Failed Devices -->
            @if (count($failedDevices) > 0)
                <div class="card compliance-card">
                    <div class="card-header">
                        <h4><span class="section-icon"><i class="fas fa-times-circle"></i></span>IV. Daftar Perangkat
                            Gagal Patch</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Hostname</th>
                                        <th>OPD</th>
                                        <th>Patch Severity</th>
                                        <th>Status</th>
                                        <th>Error Details</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($failedDevices as $device)
                                        <tr>
                                            <td><strong>{{ $device['hostname'] }}</strong></td>
                                            <td>{{ $device['dinas_name'] }}</td>
                                            <td>
                                                @if ($device['patch_severity'] == 'Critical')
                                                    <span
                                                        class="badge badge-danger">{{ $device['patch_severity'] }}</span>
                                                @elseif($device['patch_severity'] == 'Security')
                                                    <span
                                                        class="badge badge-warning">{{ $device['patch_severity'] }}</span>
                                                @else
                                                    <span class="badge badge-info">{{ $device['patch_severity'] }}</span>
                                                @endif
                                            </td>
                                            <td><span class="badge badge-danger">{{ $device['status'] }}</span></td>
                                            <td>
                                                @if ($device['error_code'])
                                                    <small><code>{{ $device['error_code'] }}</code><br>{{ $device['error_message'] }}</small>
                                                @else
                                                    <small class="text-muted">No details</small>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Error Logs -->
            @if (count($errorLogs) > 0)
                <div class="card compliance-card">
                    <div class="card-header">
                        <h4><span class="section-icon"><i class="fas fa-bug"></i></span>V. Error Log (Per Patch Job)</h4>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach ($errorLogs as $errorCode => $description)
                                <div class="col-md-6 mb-3">
                                    <div class="alert alert-danger">
                                        <strong>Code {{ $errorCode }}:</strong> {{ $description }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif

            <!-- Device Details -->
            <div class="card compliance-card">
                <div class="card-header">
                    <h4><span class="section-icon"><i class="fas fa-laptop"></i></span>VI. Detail Per Perangkat</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" id="deviceDetailsTable">
                            <thead>
                                <tr>
                                    <th>Hostname</th>
                                    <th>OPD</th>
                                    <th>Patch Terpasang</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($deviceDetails as $device)
                                    <tr>
                                        <td><strong>{{ $device['hostname'] }}</strong></td>
                                        <td>{{ $device['dinas_name'] }}</td>
                                        <td><code>{{ $device['patch_installed'] }}</code></td>
                                        <td>
                                            @if ($device['status'] == 'Up-to-date')
                                                <span class="badge badge-success">{{ $device['status'] }}</span>
                                            @elseif($device['status'] == 'Failed')
                                                <span class="badge badge-danger">{{ $device['status'] }}</span>
                                            @elseif($device['status'] == 'Partially Failed')
                                                <span class="badge badge-warning">{{ $device['status'] }}</span>
                                            @else
                                                <span class="badge badge-secondary">{{ $device['status'] }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Status Definitions -->
                    <div class="mt-4">
                        <h6>Status Definitions:</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <ul class="list-unstyled">
                                    <li><span class="badge badge-success">Up-to-date:</span> semua patch terbaru terpasang
                                    </li>
                                    <li><span class="badge badge-secondary">Outdated:</span> tertinggal 1 atau lebih siklus
                                        patch</li>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <ul class="list-unstyled">
                                    <li><span class="badge badge-danger">Failed:</span> patch gagal ter-install</li>
                                    <li><span class="badge badge-warning">Partially Failed:</span> beberapa komponen gagal
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Audit Trail -->
            @if (count($auditTrail) > 0)
                <div class="card compliance-card">
                    <div class="card-header">
                        <h4><span class="section-icon"><i class="fas fa-history"></i></span>VII. Audit Trail Patch (5
                            Terbaru)</h4>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Patch Job</th>
                                        <th>Tanggal Dibuat</th>
                                        <th>Maintenance Window</th>
                                        <th>Rollout Method</th>
                                        <th>Target Devices</th>
                                        <th>Status Summary</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($auditTrail as $audit)
                                        <tr>
                                            <td><strong>{{ $audit['patch_name'] }}</strong></td>
                                            <td>{{ $audit['created_at'] }}</td>
                                            <td>{{ $audit['start_time'] }}</td>
                                            <td><span class="badge badge-info">{{ $audit['rollout_method'] }}</span></td>
                                            <td>{{ $audit['target_count'] }} devices</td>
                                            <td>
                                                <span class="badge badge-success">{{ $audit['succeeded_count'] }}
                                                    OK</span>
                                                @if ($audit['failed_count'] > 0)
                                                    <span class="badge badge-danger">{{ $audit['failed_count'] }}
                                                        Failed</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Kesimpulan & Rekomendasi -->
            <div class="card compliance-card">
                <div class="card-header">
                    <h4><span class="section-icon"><i class="fas fa-lightbulb"></i></span>VIII. Kesimpulan & Rekomendasi
                    </h4>
                </div>
                <div class="card-body">
                    <div class="conclusions-card p-4">
                        <div class="row">
                            <div class="col-md-6">
                                <h6 class="text-primary"><i class="fas fa-chart-line mr-2"></i>Kesimpulan</h6>
                                <div class="mt-3">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-percentage text-primary mr-2"></i>
                                        <span>Compliance rate <strong>{{ $overallSummary['compliance_rate'] }}%</strong>,
                                            @if ($overallSummary['compliance_rate'] >= 85)
                                                <span class="badge badge-success">✓ Mencapai target 85%</span>
                                            @else
                                                <span class="badge badge-warning">⚠ Di bawah target 85%</span>
                                            @endif
                                        </span>
                                    </div>
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-times-circle text-danger mr-2"></i>
                                        <span>{{ number_format($overallSummary['failed_devices']) }} perangkat gagal
                                            patch</span>
                                    </div>
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-clock text-warning mr-2"></i>
                                        <span>{{ number_format($overallSummary['out_of_date_devices']) }} perangkat
                                            out-of-date</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <h6 class="text-primary"><i class="fas fa-tasks mr-2"></i>Rencana Tindak Lanjut</h6>
                                <div class="mt-3">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-wrench text-info mr-2"></i>
                                        <span>Remediasi perangkat failed</span>
                                    </div>
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-bell text-info mr-2"></i>
                                        <span>Notifikasi otomatis ke OPD</span>
                                    </div>
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-redo text-info mr-2"></i>
                                        <span>Repatch perangkat gagal</span>
                                    </div>
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-calendar-alt text-info mr-2"></i>
                                        <span>Jadwalkan Feature Update mayor</span>
                                    </div>
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="fas fa-cogs text-info mr-2"></i>
                                        <span>Evaluasi kebijakan patch</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap4.min.css">
    <style>
        .compliance-section {
            margin-bottom: 2rem;
        }

        .compliance-card {
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .compliance-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.15);
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            margin-bottom: 1rem;
        }

        .stat-card .icon {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            opacity: 0.8;
        }

        .stat-card .value {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.25rem;
        }

        .stat-card .label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .compliance-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .compliance-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .compliance-success {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .compliance-danger {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .section-icon {
            display: inline-block;
            width: 40px;
            height: 40px;
            line-height: 40px;
            text-align: center;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            margin-right: 10px;
            font-size: 1.2rem;
        }

        .table-hover tbody tr:hover {
            background-color: rgba(102, 126, 234, 0.1);
        }

        .mttp-alert {
            border-left: 4px solid #667eea;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
        }

        .export-buttons .btn {
            border-radius: 25px;
            padding: 8px 20px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.3s;
        }

        .export-buttons .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .badge {
            font-size: 0.75rem;
            padding: 0.375rem 0.75rem;
            border-radius: 0.5rem;
        }

        .conclusions-card {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
            border: 1px solid rgba(102, 126, 234, 0.2);
            border-radius: 12px;
        }

        @media (max-width: 768px) {
            .stat-card {
                margin-bottom: 1rem;
            }

            .export-buttons {
                text-align: center;
                margin-top: 1rem;
            }

            .export-buttons .btn {
                width: 100%;
                margin-bottom: 0.5rem;
            }
        }
    </style>
@endpush

@push('scripts')
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap4.min.js"></script>
    <script>
        $(document).ready(function() {
            // Initialize DataTable for device details
            $('#deviceDetailsTable').DataTable({
                responsive: true,
                pageLength: 25,
                order: [
                    [3, 'desc']
                ], // Sort by status
                columnDefs: [{
                        orderable: false,
                        targets: [2]
                    } // Disable sorting for patch column
                ],
                language: {
                    search: "🔍 Cari:",
                    lengthMenu: "Tampilkan _MENU_ data per halaman",
                    info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                    paginate: {
                        first: "Pertama",
                        last: "Terakhir",
                        next: "Selanjutnya",
                        previous: "Sebelumnya"
                    }
                }
            });

            // Animate number counters
            $('.stat-card .value').each(function() {
                var $this = $(this);
                var countTo = $this.text();

                $({
                    countNum: 0
                }).animate({
                    countNum: countTo
                }, {
                    duration: 2000,
                    easing: 'linear',
                    step: function() {
                        $this.text(Math.floor(this.countNum));
                    },
                    complete: function() {
                        $this.text(this.countNum);
                    }
                });
            });

            // Add smooth scrolling to section links
            $('a[href^="#"]').on('click', function(event) {
                var target = $(this.getAttribute('href'));
                if (target.length) {
                    event.preventDefault();
                    $('html, body').stop().animate({
                        scrollTop: target.offset().top - 100
                    }, 1000);
                }
            });

            // Tooltip initialization
            $('[data-toggle="tooltip"]').tooltip();
        });
    </script>
@endpush
