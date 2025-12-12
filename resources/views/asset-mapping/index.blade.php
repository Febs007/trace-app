@extends('layouts.app')

@section('title', 'Pemetaan Aset')

@section('content')
    <div class="section">
        <div class="section-header">
            <h1>Pemetaan Aset</h1>
            <div class="section-header-breadcrumb ml-auto">
                {{-- no create button for assets for now; keep header consistent with users layout --}}
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="section-body">
            <form method="GET" action="{{ route('assets.index') }}" class="mb-3">
                <div class="input-group">
                    <input type="text" name="q" value="{{ $q ?? '' }}" class="form-control"
                        placeholder="Cari nama Configuration Item...">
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
                            <th>Configuration Item</th>
                            <th>Status</th>
                            <th>Parent/Child Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($configurationItems as $ci)
                            <tr>
                                {{-- show plain incremental numbering (respecting pagination) instead of DB id --}}
                                <td>{{ $configurationItems->firstItem() !== null ? $configurationItems->firstItem() + $loop->index : $loop->iteration }}
                                </td>
                                <td>
                                    <a href="{{ route('assets.show', ['id' => $ci->id]) }}">
                                        @if ($ci->asset)
                                            {{ $ci->asset->nama_asset }}
                                            <br><small class="text-muted">Hostname: {{ $ci->hostname ?: 'Not Set' }}</small>
                                        @else
                                            CI-{{ $ci->id }}
                                            <br><small class="text-muted">No Asset Linked</small>
                                        @endif
                                    </a>
                                </td>

                                <td>
                                    <span
                                        class="badge badge-{{ $ci->status === 'active' ? 'success' : ($ci->status === 'inactive' ? 'secondary' : 'warning') }}">
                                        {{ ucfirst($ci->status ?? 'unknown') }}
                                    </span>
                                </td>
                                <td>
                                    @if ($ci->is_parent)
                                        <span class="text-primary font-weight-bold">Parent</span>
                                        @if ($ci->children_count > 0)
                                            <br><small class="text-muted">({{ $ci->children_count }} children)</small>
                                        @endif
                                    @elseif ($ci->is_child)
                                        <strong class="text-warning">Child</strong>
                                        @php
                                            // Get parent CI through relations
                                            $parentRelation = App\Models\CiRelation::where('target_ci_id', $ci->id)
                                                ->where('target_ci_type', 'configuration_item')
                                                ->with('sourceCi.asset')
                                                ->first();
                                        @endphp
                                        @if ($parentRelation && $parentRelation->sourceCi)
                                            <br><small class="text-muted">
                                                Parent:
                                                @if ($parentRelation->sourceCi->asset)
                                                    {{ $parentRelation->sourceCi->asset->nama_asset }}
                                                @else
                                                    {{ $parentRelation->sourceCi->hostname ?: 'CI #' . $parentRelation->sourceCi->id }}
                                                @endif
                                            </small>
                                        @elseif ($ci->parent_count > 0)
                                            <br><small class="text-muted">({{ $ci->parent_count }} parents)</small>
                                        @endif
                                    @else
                                        <span class="text-danger"><em>Belum di setting</em></span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex align-items-center" role="group" aria-label="Aksi CI">
                                        <a href="{{ route('assets.show', ['id' => $ci->id]) }}"
                                            class="btn btn-info btn-sm mx-1" title="Detail"
                                            aria-label="Detail CI {{ $ci->id }}">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center">Tidak ada data</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $configurationItems->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
@endsection
