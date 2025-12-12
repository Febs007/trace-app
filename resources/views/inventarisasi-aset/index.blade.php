@extends('layouts.app')

@section('title', 'Inventarisasi Aset')

@section('content')
    <div class="section">
        <div class="section-header">
            <h1>Inventarisasi Aset</h1>
            {{-- <div class="section-header-breadcrumb ml-auto">
                <div class="btn-group">
                    <button type="button" class="btn btn-outline-primary dropdown-toggle" data-toggle="dropdown"
                        aria-haspopup="true" aria-expanded="false">
                        <i class="fas fa-download"></i> Export
                    </button>
                    <div class="dropdown-menu">
                        <a class="dropdown-item" href="#"><i class="fas fa-file-excel"></i> Excel</a>
                        <a class="dropdown-item" href="#"><i class="fas fa-file-pdf"></i> PDF</a>
                    </div>
                </div>
            </div> --}}
        </div>

        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> {{ session('success') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <div class="section-body">
            <!-- Statistik Cards -->
            <div class="row mb-4">
                <div class="col-lg-3 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-primary">
                            <i class="fas fa-boxes"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Total Aset</h4>
                            </div>
                            <div class="card-body">
                                {{ $assets->total() }}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-success">
                            <i class="fas fa-desktop"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Aset TI</h4>
                            </div>
                            <div class="card-body">
                                {{ $assets->where('kategori', 'ti')->count() }}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-warning">
                            <i class="fas fa-box"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Aset Non-TI</h4>
                            </div>
                            <div class="card-body">
                                {{ $assets->where('kategori', 'non-ti')->count() }}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-info">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Aset SDM</h4>
                            </div>
                            <div class="card-body">
                                {{ $assets->where('jenis', 'sdm')->count() }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter dan Search -->
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-filter"></i> Filter & Pencarian</h4>
                    <div class="card-header-action">
                        <a data-collapse="#filter-collapse" class="btn btn-icon"><i class="fas fa-minus"></i></a>
                    </div>
                </div>
                <div class="collapse show" id="filter-collapse">
                    <div class="card-body">
                        <form method="GET" action="{{ route('inventarisasi-aset.index') }}">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Pencarian</label>
                                        <input type="text" name="search" value="{{ request('search') }}"
                                            class="form-control" placeholder="Cari nama aset, kode BMD, nomor seri...">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>Kategori</label>
                                        <select name="kategori" class="form-control">
                                            <option value="">Semua</option>
                                            <option value="ti" {{ request('kategori') == 'ti' ? 'selected' : '' }}>TI
                                            </option>
                                            <option value="non-ti" {{ request('kategori') == 'non-ti' ? 'selected' : '' }}>
                                                Non-TI</option>
                                        </select>
                                    </div>
                                </div>
                                {{-- <div class="col-md-2">
                                    <div class="form-group">
                                        <label>Jenis</label>
                                        <select name="jenis" class="form-control">
                                            <option value="">Semua</option>
                                            <option value="barang" {{ request('jenis') == 'barang' ? 'selected' : '' }}>
                                                Barang</option>
                                            <option value="sdm" {{ request('jenis') == 'sdm' ? 'selected' : '' }}>SDM
                                            </option>
                                        </select>
                                    </div>
                                </div> --}}
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>Status</label>
                                        <select name="status" class="form-control">
                                            <option value="">Semua</option>
                                            <option value="aktif" {{ request('status') == 'aktif' ? 'selected' : '' }}>
                                                Aktif</option>
                                            <option value="pemeliharaan"
                                                {{ request('status') == 'pemeliharaan' ? 'selected' : '' }}>
                                                Pemeliharaan</option>
                                            <option value="non_aktif"
                                                {{ request('status') == 'non_aktif' ? 'selected' : '' }}>Non Aktif</option>
                                            <option value="dihapus" {{ request('status') == 'dihapus' ? 'selected' : '' }}>
                                                Dihapus</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <div>
                                            <button type="submit" class="btn btn-primary btn-block">
                                                <i class="fas fa-search"></i> Cari
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('inventarisasi-aset.index') }}"
                                            class="btn btn-outline-secondary">
                                            <i class="fas fa-times"></i> Reset Filter
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tabel Data -->
            <div class="card">
                <div class="card-header">
                    <h4><i class="fas fa-list"></i> Daftar Aset</h4>
                    <div class="card-header-action">
                        <div class="btn-group">
                            <button type="button" class="btn btn-outline-primary btn-sm dropdown-toggle"
                                data-toggle="dropdown">
                                <i class="fas fa-sort"></i> Urutkan
                            </button>
                            <div class="dropdown-menu">
                                <a class="dropdown-item"
                                    href="{{ request()->fullUrlWithQuery(['sort' => 'nama_asset', 'order' => 'asc']) }}">
                                    Nama A-Z
                                </a>
                                <a class="dropdown-item"
                                    href="{{ request()->fullUrlWithQuery(['sort' => 'nama_asset', 'order' => 'desc']) }}">
                                    Nama Z-A
                                </a>
                                <a class="dropdown-item"
                                    href="{{ request()->fullUrlWithQuery(['sort' => 'created_at', 'order' => 'desc']) }}">
                                    Terbaru
                                </a>
                                <a class="dropdown-item"
                                    href="{{ request()->fullUrlWithQuery(['sort' => 'created_at', 'order' => 'asc']) }}">
                                    Terlama
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead class="thead-light">
                                <tr>
                                    <th class="text-center">#</th>
                                    <th>Kode BMD</th>
                                    <th>Nama Aset</th>
                                    <th>Unit Kerja</th>
                                    <th>Kategori</th>
                                    <th>Jenis</th>
                                    <th>Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($assets as $asset)
                                    <tr>
                                        <td class="text-center text-muted">
                                            {{ $assets->firstItem() + $loop->index }}
                                        </td>
                                        <td>
                                            <code class="text-primary">{{ $asset->kode_bmd ?? '-' }}</code>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="mr-2">
                                                    @if ($asset->jenis == 'sdm')
                                                        <i class="fas fa-user-circle text-info fa-2x"></i>
                                                    @else
                                                        <i class="fas fa-box text-primary fa-2x"></i>
                                                    @endif
                                                </div>
                                                <div>
                                                    <div class="font-weight-bold">{{ $asset->nama_asset }}</div>
                                                    @if ($asset->nomor_seri)
                                                        <small class="text-muted">S/N: {{ $asset->nomor_seri }}</small>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div>{{ $asset->unitKerja->nama ?? '-' }}</div>
                                        </td>
                                        <td>
                                            @if ($asset->kategori == 'ti')
                                                <span class="badge badge-success">TI</span>
                                            @else
                                                <span class="badge badge-warning">Non-TI</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($asset->jenis == 'barang')
                                                <span class="badge badge-primary"><i class="fas fa-box"></i> Barang</span>
                                            @else
                                                <span class="badge badge-info"><i class="fas fa-user"></i> SDM</span>
                                            @endif
                                        </td>
                                        <td>
                                            @switch($asset->status)
                                                @case('aktif')
                                                    <span class="badge badge-success">
                                                        <i class="fas fa-check-circle"></i> Aktif
                                                    </span>
                                                @break

                                                @case('pending')
                                                    <span class="badge badge-warning">
                                                        <i class="fas fa-clock"></i> Pending
                                                    </span>
                                                @break

                                                @case('non_aktif')
                                                    <span class="badge badge-secondary">
                                                        <i class="fas fa-pause-circle"></i> Non Aktif
                                                    </span>
                                                @break

                                                @case('rusak')
                                                    <span class="badge badge-danger">
                                                        <i class="fas fa-times-circle"></i> Rusak
                                                    </span>
                                                @break

                                                @default
                                                    <span class="badge badge-light">{{ $asset->status }}</span>
                                            @endswitch
                                        </td>
                                        <td class="text-center">
                                            <div class="btn-group" role="group">
                                                <a href="{{ route('inventarisasi-aset.show', $asset) }}"
                                                    class="btn btn-sm btn-outline-info" title="Lihat Detail">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('inventarisasi-aset.edit', $asset) }}"
                                                    class="btn btn-sm btn-outline-warning" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                        <tr>
                                            <td colspan="8" class="text-center py-4">
                                                <div class="empty-state">
                                                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                                    <h4 class="text-muted">Tidak ada data aset</h4>
                                                    <p class="text-muted">Tidak ditemukan aset yang sesuai dengan kriteria
                                                        pencarian.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @if ($assets->hasPages())
                        <div class="card-footer">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="text-muted">
                                    Menampilkan {{ $assets->firstItem() }} - {{ $assets->lastItem() }}
                                    dari {{ $assets->total() }} data
                                </div>
                                {{ $assets->appends(request()->query())->links('pagination::bootstrap-4') }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <style>
            .card-statistic-1 {
                overflow: hidden;
                position: relative;
            }

            .card-statistic-1 .card-icon {
                text-align: center;
                line-height: 100px;
                margin-left: 15px;
                margin-right: 20px;
                text-align: center;
                color: #fff;
                position: absolute;
                right: 20px;
                top: 20px;
                opacity: 0.1;
            }

            .card-statistic-1 .card-wrap {
                padding: 20px;
            }

            .card-statistic-1 .card-header h4 {
                font-size: 16px;
                font-weight: 600;
                color: #34395e;
            }

            .card-statistic-1 .card-body {
                font-size: 32px;
                font-weight: 700;
                color: #191d21;
            }

            .empty-state {
                padding: 3rem 1rem;
            }
        </style>
    @endsection
