@extends('layouts.app')

@section('content')
    <section class="section">
        <div class="section-header">
            <h1>Dashboard</h1>
        </div>

        <!-- Section 1: Summary / Ringkasan Cepat - Mirip Dashboard Patch -->
        <div class="section">
            <div class="section-title-large mb-4">
                <i class="fas fa-chart-bar mr-3 text-primary fa-lg "></i>
                Summary / Ringkasan Cepat
            </div>

            <div class="row">
                <!-- Total RFC - Primary Card -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="dashboard-card primary shadow-lg">
                        <div class="d-flex justify-content-between align-items-center dashboard-card-body">
                            <div>
                                <div class="stat-number text-primary">{{ $totalRfc }}</div>
                                <div class="stat-label">Total RFC</div>
                                <div class="small text-muted mt-2">Permintaan Perubahan</div>
                            </div>
                            <div>
                                <i class="fas fa-exchange-alt fa-3x text-primary opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pending Approval - Warning Card -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="dashboard-card warning shadow-lg">
                        <div class="d-flex justify-content-between align-items-center dashboard-card-body">
                            <div>
                                <div class="stat-number text-warning">{{ $pendingApproval }}</div>
                                <div class="stat-label">Pending Approval</div>
                                <div class="small text-muted mt-2">Menunggu Verifikasi</div>
                            </div>
                            <div>
                                <i class="fas fa-hourglass-half fa-3x text-warning opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- In Progress - Info Card -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="dashboard-card info shadow-lg">
                        <div class="d-flex justify-content-between align-items-center dashboard-card-body">
                            <div>
                                <div class="stat-number text-info">{{ $inProgress }}</div>
                                <div class="stat-label">In Progress</div>
                                <div class="small text-muted mt-2">Sedang Dijalankan</div>
                            </div>
                            <div>
                                <i class="fas fa-cog fa-spin fa-3x text-info opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Completed - Success Card -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="dashboard-card success shadow-lg">
                        <div class="d-flex justify-content-between align-items-center dashboard-card-body">
                            <div>
                                <div class="stat-number text-success">{{ $completed }}</div>
                                <div class="stat-label">Completed</div>
                                <div class="small text-muted mt-2">Berhasil Diselesaikan</div>
                            </div>
                            <div>
                                <i class="fas fa-check-circle fa-3x text-success opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Failed - Danger Card -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="dashboard-card danger shadow-lg">
                        <div class="d-flex justify-content-between align-items-center dashboard-card-body">
                            <div>
                                <div class="stat-number text-danger">{{ $failed }}</div>
                                <div class="stat-label">Failed</div>
                                <div class="small text-muted mt-2">Gagal Dijalankan</div>
                            </div>
                            <div>
                                <i class="fas fa-times-circle fa-3x text-danger opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Patch Pending - Secondary Card -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="dashboard-card secondary shadow-lg">
                        <div class="d-flex justify-content-between align-items-center dashboard-card-body">
                            <div>
                                <div class="stat-number text-secondary">{{ $patchPending }}</div>
                                <div class="stat-label">Patch Pending</div>
                                <div class="small text-muted mt-2">Patch Bulan Ini</div>
                            </div>
                            <div>
                                <i class="fas fa-cube fa-3x text-secondary opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 2: Top In Review RFC -->
        <div class="section mt-4">
            <div class="section-title-large mb-4">
                <i class="fas fa-clipboard-list mr-3 text-info fa-lg"></i>
                RFC Menunggu Persetujuan
            </div>

            @include('components.top-in-review-rfc')
        </div>

        <!-- Section 3: Patch Compliance Monitoring -->
        <div class="section mt-4">
            <div class="section-title-large mb-4">
                <i class="fas fa-shield-alt mr-3 text-success fa-lg"></i>
                Monitoring Patch Management
            </div>

            <div class="row">
                <!-- Patch Compliance Rate -->
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card success shadow-lg">
                        <div
                            class="d-flex justify-content-between align-items-center dashboard-card-body dashboard-card-body">
                            <div>
                                <div class="stat-number text-success">{{ $patchStats['compliance_rate'] }}%</div>
                                <div class="stat-label">Patch Compliance Rate</div>
                                <div class="small text-muted mt-2">Tingkat Kepatuhan Patch</div>
                            </div>
                            <div>
                                <i class="fas fa-check-double fa-3x text-success opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Patch Active Jobs -->
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card info shadow-lg">
                        <div class="d-flex justify-content-between align-items-center dashboard-card-body">
                            <div>
                                <div class="stat-number text-info">{{ $patchStats['active_jobs'] }}</div>
                                <div class="stat-label">Patch Active Jobs</div>
                                <div class="small text-muted mt-2">Patch Sedang Berlangsung</div>
                            </div>
                            <div>
                                <i class="fas fa-cogs fa-spin fa-3x text-info opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Patch Failed -->
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card danger shadow-lg">
                        <div class="d-flex justify-content-between align-items-center dashboard-card-body ">
                            <div>
                                <div class="stat-number text-danger">{{ $patchStats['failed_patches'] }}</div>
                                <div class="stat-label">Patch Failed</div>
                                <div class="small text-muted mt-2">Patch Gagal Dijalankan</div>
                            </div>
                            <div>
                                <i class="fas fa-exclamation-triangle fa-3x text-danger opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Outdated Devices -->
                <div class="col-lg-3 col-md-6 mb-4">
                    <div class="dashboard-card warning shadow-lg">
                        <div class="d-flex justify-content-between align-items-center dashboard-card-body">
                            <div>
                                <div class="stat-number text-warning">{{ $patchStats['outdated_devices'] }}</div>
                                <div class="stat-label">Outdated Devices</div>
                                <div class="small text-muted mt-2">Perangkat Ketinggalan Zaman</div>
                            </div>
                            <div>
                                <i class="fas fa-laptop fa-3x text-warning opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 4: CMDB / Asset Management Monitoring -->
        <div class="section mt-4">
            <div class="section-title-large mb-4">
                <i class="fas fa-database mr-3 text-primary fa-lg"></i>
                Monitoring CMDB / Asset Management
            </div>

            <div class="row">
                <!-- Total Asset -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="dashboard-card primary shadow-lg">
                        <div class="d-flex justify-content-between align-items-center dashboard-card-body">
                            <div>
                                <div class="stat-number text-primary">{{ $assetStats['total_assets'] }}</div>
                                <div class="stat-label">Total Asset</div>
                                <div class="small text-muted mt-2">Jumlah Aset Terdaftar di CMDB</div>
                            </div>
                            <div>
                                <i class="fas fa-server fa-3x text-primary opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- High Risk Assets -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="dashboard-card danger shadow-lg">
                        <div class="d-flex justify-content-between align-items-center dashboard-card-body">
                            <div>
                                <div class="stat-number text-danger">{{ $assetStats['high_risk_assets'] }}</div>
                                <div class="stat-label">Risiko Tinggi</div>
                                <div class="small text-muted mt-2">Aset dengan Nilai Risiko Tinggi (ARISE)</div>
                            </div>
                            <div>
                                <i class="fas fa-radiation-alt fa-3x text-danger opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Assets Under Change -->
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="dashboard-card warning shadow-lg">
                        <div class="d-flex justify-content-between align-items-center dashboard-card-body">
                            <div>
                                <div class="stat-number text-warning">{{ $assetStats['assets_under_change'] }}</div>
                                <div class="stat-label">Asset dalam Perubahan</div>
                                <div class="small text-muted mt-2">Aset yang Sedang di-RFC kan</div>
                            </div>
                            <div>
                                <i class="fas fa-tools fa-3x text-warning opacity-50"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <style>
        .section-title-large {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .section-title-large i {
            font-size: 1.5rem !important;
        }

        .dashboard-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-left: 4px solid;
            transition: all 0.3s ease;
            /* display: flex;
                                                    align-items: center;
                                                    justify-content: space-between; */
        }

        .dashboard-card-body {
            min-height: 120px;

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
            font-size: 2.0rem;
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

        .opacity-50 {
            opacity: 0.5;
        }

        .section-lead {
            color: #999;
            font-size: 1.1rem;
            margin-top: 0.5rem;
        }

        .bg-gradient-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%) !important;
        }

        .fa-spin {
            animation: fa-spin 2s infinite linear;
        }

        @keyframes fa-spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }
    </style>
@endsection
