@extends('layouts.app')

@section('title', 'Configuration Items Management')

@section('content')
    <div class="section">
        <div class="section-header">
            <h1>Configuration Items Management</h1>
            <div class="section-header-breadcrumb ml-auto">
                {{-- no create button for now --}}
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="section-body">
            <form method="GET" action="{{ route('configuration-items.index') }}" class="mb-3">
                <div class="input-group">
                    <input type="text" name="q" value="{{ $q ?? '' }}" class="form-control"
                        placeholder="Cari nama aset atau kategori...">
                    <div class="input-group-append">
                        <button class="btn btn-primary ml-2" type="submit">Search</button>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>ID Asset</th>
                            <th>Nama Asset</th>
                            <th>Kategori</th>
                            <th>Status CI</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($assetBarangs as $assetBarang)
                            <tr>
                                <td>{{ $assetBarangs->firstItem() !== null ? $assetBarangs->firstItem() + $loop->index : $loop->iteration }}
                                </td>
                                <td>{{ $assetBarang->asset_id }}</td>
                                <td>{{ $assetBarang->linked_asset_nama ?? 'N/A' }}</td>
                                <td>{{ $assetBarang->linked_asset_kategori ?? 'N/A' }}</td>
                                <td>
                                    @php
                                        $existsInCI = \App\Models\ConfigurationItem::where(
                                            'asset_id',
                                            $assetBarang->asset_id,
                                        )->exists();
                                    @endphp
                                    @if ($existsInCI)
                                        <span class="badge badge-success">Terdaftar</span>
                                    @else
                                        <span class="badge badge-warning">Belum Terdaftar</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center" role="group" aria-label="Aksi asset">
                                        <a href="{{ route('configuration-items.show', $assetBarang->asset_id) }}"
                                            class="btn btn-info btn-sm mx-1" title="Detail Asset"
                                            aria-label="Detail asset {{ $assetBarang->asset_id }}">
                                            <i class="fas fa-eye"></i> Detail Ci
                                        </a>

                                        @if ($existsInCI)
                                            <a href="{{ route('configuration-items.edit', $assetBarang->asset_id) }}"
                                                class="btn btn-warning btn-sm mx-1" title="Edit CI"
                                                aria-label="Edit CI asset {{ $assetBarang->asset_id }}">
                                                <i class="fas fa-edit"></i> Edit CI
                                            </a>
                                        @else
                                            <a href="{{ route('configuration-items.create', $assetBarang->asset_id) }}"
                                                class="btn btn-success btn-sm mx-1" title="Buat CI"
                                                aria-label="Buat CI asset {{ $assetBarang->asset_id }}">
                                                <i class="fas fa-plus"></i> Buat CI
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center">Tidak ada data</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $assetBarangs->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
@endsection
