@extends('layouts.app')

@section('title', 'Daftar RFC - Change Management')

@section('content')
    <div class="section">
        <div class="section-header">
            <h1>Daftar RFC - Change Management</h1>

            @php
                $currentStatus = request('status', '');
                $statuses = [
                    '' => 'Semua status',
                    'submitted' => 'Diajukan / Menunggu Verifikasi',
                    'in_review' => 'Dalam Proses Review',
                    'verified' => 'Terverifikasi',
                    'approved_internal' => 'Disetujui (Internal)',
                    'approved_final' => 'Disetujui (Final)',
                    'approved_emergency' => 'Disetujui (Emergency)',
                    'scheduled' => 'Terjadwal',
                    'implemented' => 'Telah Diimplementasikan',
                    'completed' => 'Selesai',
                    'rejected' => 'Ditolak',
                ];
            @endphp
        </div>
        <div class="section-body">

            <form id="filterForm" method="GET" action="{{ route('change_managements.index') }}" class="mb-3">
                <div class="input-group">
                    <input id="searchInput" type="text" name="search" value="{{ $search ?? '' }}" class="form-control"
                        placeholder="Cari nomor/judul/kategori...">
                    <select id="statusSelect" name="status" class="form-control ml-2" style="max-width:280px">
                        @foreach ($statuses as $k => $label)
                            <option value="{{ $k }}" {{ $k === $currentStatus ? 'selected' : '' }}>
                                {{ $label }}</option>
                        @endforeach
                    </select>
                    <div class="input-group-append">
                        <button id="searchButton" class="btn btn-primary ml-2" type="submit">Cari</button>
                    </div>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nomor RFC</th>
                            <th>Judul Perubahan</th>
                            <th>Kategori</th>
                            <th>Status</th>
                            <th>Tanggal Pengajuan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="rfc-table-body">
                        @forelse ($changeManagements as $rfc)
                            <tr>
                                <td>{{ $rfc->id }}</td>
                                <td><a href="{{ route('change_managements.show', $rfc) }}">{{ $rfc->nomor_rfc }}</a></td>
                                <td>{{ $rfc->judul_perubahan }}</td>
                                <td>{{ $rfc->kategori_aset }}</td>
                                <td>
                                    @if ($rfc->status === 'completed')
                                        <span class="badge badge-success">{{ $rfc->status_label }}</span>
                                    @elseif ($rfc->status === 'rejected')
                                        <span class="badge badge-danger">{{ $rfc->status_label }}</span>
                                    @else
                                        <span class="badge badge-info">{{ $rfc->status_label }}</span>
                                    @endif
                                </td>
                                <td>
                                    {{ optional($rfc->created_at)->format('d-m-Y H:i') ?? '-' }}

                                    {{-- @if ($rfc->jadwal_mulai || $rfc->jadwal_selesai)
                                        {{ optional($rfc->jadwal_mulai)->format('Y-m-d H:i') ?? '-' }}
                                        - {{ optional($rfc->jadwal_selesai)->format('Y-m-d H:i') ?? '-' }}
                                    @else
                                        -
                                    @endif --}}
                                </td>
                                <td>
                                    <a href="{{ route('change_managements.show', $rfc) }}" class="btn btn-sm btn-info"><i
                                            class="fas fa-eye"></i>
                                        Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center">Tidak ada data</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div id="rfc-pagination">
                {{ $changeManagements->links('pagination::bootstrap-4') }}
            </div>

            {{-- Live filter/search script: debounce input and fetch updated table HTML --}}
            @push('scripts')
                <script>
                    (function() {
                        const form = document.getElementById('filterForm');
                        const input = document.getElementById('searchInput');
                        const select = document.getElementById('statusSelect');
                        const tableBody = document.getElementById('rfc-table-body');
                        const pagination = document.getElementById('rfc-pagination');

                        let timer = null;

                        function fetchAndReplace() {
                            const params = new URLSearchParams(new FormData(form));
                            const url = form.action + '?' + params.toString();
                            // show loading state
                            const originalOpacity = tableBody.style.opacity;
                            tableBody.style.opacity = '0.6';

                            fetch(url, {
                                    headers: {
                                        'X-Requested-With': 'XMLHttpRequest'
                                    }
                                })
                                .then(r => r.text())
                                .then(html => {
                                    // parse the returned HTML and extract tbody & pagination
                                    const parser = new DOMParser();
                                    const doc = parser.parseFromString(html, 'text/html');
                                    const newTbody = doc.getElementById('rfc-table-body');
                                    const newPagination = doc.getElementById('rfc-pagination');
                                    if (newTbody) tableBody.innerHTML = newTbody.innerHTML;
                                    if (newPagination) pagination.innerHTML = newPagination.innerHTML;
                                    tableBody.style.opacity = originalOpacity || '';
                                    // update URL without reloading
                                    window.history.replaceState({}, '', url);
                                }).catch(err => {
                                    console.error('Fetch error', err);
                                    tableBody.style.opacity = originalOpacity || '';
                                });
                        }

                        function debounceFetch() {
                            if (timer) clearTimeout(timer);
                            timer = setTimeout(fetchAndReplace, 500);
                        }

                        // Live search on input
                        input.addEventListener('input', debounceFetch);
                        // Trigger immediate fetch on status change
                        select.addEventListener('change', fetchAndReplace);

                        // Make pagination links work with AJAX
                        document.addEventListener('click', function(e) {
                            const target = e.target.closest('#rfc-pagination a');
                            if (target) {
                                e.preventDefault();
                                const href = target.getAttribute('href');
                                if (href) {
                                    // load the page via fetch
                                    fetch(href, {
                                            headers: {
                                                'X-Requested-With': 'XMLHttpRequest'
                                            }
                                        })
                                        .then(r => r.text())
                                        .then(html => {
                                            const parser = new DOMParser();
                                            const doc = parser.parseFromString(html, 'text/html');
                                            const newTbody = doc.getElementById('rfc-table-body');
                                            const newPagination = doc.getElementById('rfc-pagination');
                                            if (newTbody) tableBody.innerHTML = newTbody.innerHTML;
                                            if (newPagination) pagination.innerHTML = newPagination.innerHTML;
                                            window.history.replaceState({}, '', href);
                                        }).catch(err => console.error(err));
                                }
                            }
                        });
                    })();
                </script>
            @endpush
        </div>
    </div>
@endsection
