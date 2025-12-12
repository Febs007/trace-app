@extends('layouts.app')

@section('title', 'Manajemen Patch')

@push('css')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap4.min.css">
    <style>
        .stats-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            color: white;
            transition: transform 0.3s ease;
        }

        .stats-card:hover {
            transform: translateY(-5px);
        }

        .patch-card {
            border-left: 4px solid;
            transition: all 0.3s ease;
            margin-bottom: 1rem;
        }

        .patch-card:hover {
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .patch-card.security {
            border-left-color: #dc3545;
        }

        .patch-card.critical {
            border-left-color: #fd7e14;
        }

        .patch-card.feature {
            border-left-color: #28a745;
        }

        .status-badge {
            font-size: 0.75rem;
            padding: 0.375rem 0.75rem;
            border-radius: 0.5rem;
        }

        .progress-ring {
            width: 60px;
            height: 60px;
        }

        .filter-section {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
    </style>
@endpush

@section('content')
    <section class="section">
        <div class="section-header">
            <h1><i class="fas fa-download mr-2"></i>Manajemen Patch</h1>
            <div class="section-header-breadcrumb">
                <div class="breadcrumb-item active"><a href="#">Dashboard</a></div>
                <div class="breadcrumb-item">Manajemen Patch</div>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="card stats-card">
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white-50 mb-1">Total Patch</h6>
                            <h3 class="mb-0">{{ $stats['total'] }}</h3>
                        </div>
                        <div class="ml-3">
                            <i class="fas fa-download fa-2x text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card stats-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white-50 mb-1">Aktif</h6>
                            <h3 class="mb-0">{{ $stats['active'] }}</h3>
                        </div>
                        <div class="ml-3">
                            <i class="fas fa-play-circle fa-2x text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card stats-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white-50 mb-1">Mendatang</h6>
                            <h3 class="mb-0">{{ $stats['upcoming'] }}</h3>
                        </div>
                        <div class="ml-3">
                            <i class="fas fa-clock fa-2x text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="card stats-card" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <div class="card-body d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h6 class="text-white-50 mb-1">Selesai</h6>
                            <h3 class="mb-0">{{ $stats['completed'] }}</h3>
                        </div>
                        <div class="ml-3">
                            <i class="fas fa-check-circle fa-2x text-white-50"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-section">
            <form method="GET" action="{{ route('patch-jobs.index') }}" id="filterForm">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group mb-3">
                            <label>Kategori</label>
                            <select name="category" class="form-control">
                                <option value="">Semua Kategori</option>
                                <option value="security" {{ request('category') === 'security' ? 'selected' : '' }}>Security
                                </option>
                                <option value="critical" {{ request('category') === 'critical' ? 'selected' : '' }}>Critical
                                </option>
                                <option value="feature" {{ request('category') === 'feature' ? 'selected' : '' }}>Feature
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-3">
                            <label>Environment</label>
                            <select name="environment" class="form-control">
                                <option value="">Semua Environment</option>
                                <option value="production" {{ request('environment') === 'production' ? 'selected' : '' }}>
                                    Production</option>
                                <option value="testing" {{ request('environment') === 'testing' ? 'selected' : '' }}>Testing
                                </option>
                                <option value="staging" {{ request('environment') === 'staging' ? 'selected' : '' }}>
                                    Staging</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-3">
                            <label>Status</label>
                            <select name="status" class="form-control">
                                <option value="">Semua Status</option>
                                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktif
                                </option>
                                <option value="upcoming" {{ request('status') === 'upcoming' ? 'selected' : '' }}>Mendatang
                                </option>
                                <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Selesai
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-3">
                            <label>Pencarian</label>
                            <div class="input-group">
                                <input type="text" name="search" class="form-control" placeholder="Nama patch..."
                                    value="{{ request('search') }}">
                                <div class="input-group-append">
                                    <button class="btn btn-primary" type="submit">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <button type="submit" class="btn btn-primary mr-2">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                        <a href="{{ route('patch-jobs.index') }}" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4>Daftar Patch Jobs</h4>
                        <div class="card-header-action">
                            <a href="{{ route('patch-jobs.create') }}" class="btn btn-success">
                                <i class="fas fa-plus"></i> Buat Patch Job
                            </a>
                            <a href="{{ route('patch-jobs.dashboard') }}" class="btn btn-info">
                                <i class="fas fa-chart-line"></i> Dashboard
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        @if ($patchJobs->count() > 0)
                            <div class="row">
                                @foreach ($patchJobs as $patchJob)
                                    <div class="col-md-6 col-lg-4 mb-4">
                                        <div class="patch-card card h-100 {{ $patchJob->patch_category }}">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-3">
                                                    <h5 class="card-title mb-0">{{ $patchJob->patch_name }}</h5>
                                                    <span
                                                        class="badge badge-{{ $patchJob->patch_category === 'security' ? 'danger' : ($patchJob->patch_category === 'critical' ? 'warning' : 'success') }}">
                                                        {{ ucfirst($patchJob->patch_category) }}
                                                    </span>
                                                </div>

                                                <div class="mb-3">
                                                    <small class="text-muted">
                                                        <i class="fas fa-server mr-1"></i>{{ ucfirst($patchJob->vendor) }}
                                                        <span class="mx-2">•</span>
                                                        <i
                                                            class="fas fa-globe mr-1"></i>{{ ucfirst($patchJob->environment) }}
                                                    </small>
                                                </div>

                                                <div class="mb-3">
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <span class="text-muted">Progress:</span>
                                                        <span
                                                            class="font-weight-bold">{{ $patchJob->progress_percentage }}%</span>
                                                    </div>
                                                    <div class="progress mt-1" style="height: 6px;">
                                                        <div class="progress-bar bg-primary"
                                                            style="width: {{ $patchJob->progress_percentage }}%"></div>
                                                    </div>
                                                </div>

                                                <div class="mb-3">
                                                    <span
                                                        class="status-badge badge badge-{{ $patchJob->overall_status === 'completed_success'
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
                                                                    : ($patchJob->overall_status === 'no_targets'
                                                                        ? 'Tidak Ada Target'
                                                                        : 'Menunggu'))) }}
                                                    </span>
                                                </div>

                                                <div class="text-muted small mb-3">
                                                    <i class="fas fa-clock mr-1"></i>
                                                    <strong>Start:</strong>
                                                    {{ $patchJob->start_time->format('d/m/Y H:i') }}<br>
                                                    <i class="fas fa-flag-checkered mr-1"></i>
                                                    <strong>End:</strong> {{ $patchJob->end_time->format('d/m/Y H:i') }}
                                                </div>

                                                <div class="d-flex justify-content-between align-items-center">
                                                    <small class="text-muted">
                                                        <i
                                                            class="fas fa-bullseye mr-1"></i>{{ $patchJob->targets->count() }}
                                                        Target(s)
                                                    </small>
                                                    <div class="btn-group" role="group">
                                                        <a href="{{ route('patch-jobs.show', $patchJob) }}"
                                                            class="btn btn-sm btn-primary">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        @if ($patchJob->start_time > now())
                                                            <a href="{{ route('patch-jobs.edit', $patchJob) }}"
                                                                class="btn btn-sm btn-warning">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Pagination -->
                            <div class="d-flex justify-content-center">
                                {{ $patchJobs->appends(request()->query())->links() }}
                            </div>
                        @else
                            <div class="text-center py-5">
                                <i class="fas fa-download fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Tidak ada patch job ditemukan</h5>
                                <p class="text-muted">Mulai dengan membuat patch job baru.</p>
                                <a href="{{ route('patch-jobs.create') }}" class="btn btn-success">
                                    <i class="fas fa-plus"></i> Buat Patch Job
                                </a>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        $(document).ready(function() {
            // Auto-submit form when filters change
            $('#filterForm select').on('change', function() {
                $('#filterForm').submit();
            });

            // Animate progress bars on load
            $('.progress-bar').each(function() {
                const width = $(this).css('width');
                $(this).css('width', '0').animate({
                    width: width
                }, 1000);
            });

            // Auto refresh every 30 seconds if there are active patches
            @if ($stats['active'] > 0)
                setInterval(function() {
                    window.location.reload();
                }, 30000);
            @endif
        });
    </script>
@endpush
