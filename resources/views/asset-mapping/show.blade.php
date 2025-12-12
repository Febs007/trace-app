@extends('layouts.app')

@section('title', 'Detail Configuration Item')

@section('content')
    <div class="section">
        <div class="section-header">
            <h1>Detail Configuration Item</h1>
            <div class="section-header-breadcrumb ml-auto">
                <a href="{{ route('assets.index') }}" class="btn btn-secondary">Kembali</a>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="section-body">
            <div class="card">
                <div class="card-body">
                    <dl class="row">
                        <dt class="col-sm-3">ID</dt>
                        <dd class="col-sm-9">{{ $configurationItem->id }}</dd>

                        <dt class="col-sm-3">Hostname</dt>
                        <dd class="col-sm-9">{{ $configurationItem->hostname ?: 'Tidak Diset' }}</dd>

                        <dt class="col-sm-3">Alamat IP</dt>
                        <dd class="col-sm-9">{{ $configurationItem->ip_address ?: 'Tidak Diset' }}</dd>

                        <dt class="col-sm-3">Status</dt>
                        <dd class="col-sm-9">
                            <span
                                class="badge badge-{{ $configurationItem->status === 'active' ? 'success' : ($configurationItem->status === 'inactive' ? 'secondary' : 'warning') }}">
                                {{ ucfirst($configurationItem->status ?? 'unknown') }}
                            </span>
                        </dd>

                        <dt class="col-sm-3">Aset Terkait</dt>
                        <dd class="col-sm-9">
                            @if ($configurationItem->asset)
                                {{ $configurationItem->asset->nama_asset }}
                                @if ($configurationItem->asset->kode_bmd)
                                    ({{ $configurationItem->asset->kode_bmd }})
                                @endif
                            @else
                                <em class="text-muted">Tidak ada aset terkait</em>
                            @endif
                        </dd>

                        <dt class="col-sm-3">Relasi Parent</dt>
                        <dd class="col-sm-9">
                            @if ($configurationItem->parentRelations->count() > 0)
                                @foreach ($configurationItem->parentRelations as $relation)
                                    <div class="mb-1">
                                        <strong>
                                            @if ($relation->sourceCi->asset)
                                                {{ $relation->sourceCi->asset->nama_asset }}
                                            @else
                                                {{ $relation->sourceCi->hostname ?: 'CI #' . $relation->sourceCi->id }}
                                            @endif
                                        </strong>
                                        <small class="badge badge-secondary">{{ $relation->relation_type }}</small>
                                    </div>
                                @endforeach
                            @else
                                <em class="text-muted">Tidak ada relasi parent</em>
                            @endif
                        </dd>

                        <dt class="col-sm-3">Status Parent</dt>
                        <dd class="col-sm-9">
                            {{ $configurationItem->is_parent ? 'Ya' : 'Tidak' }}
                            @if ($configurationItem->is_parent && $configurationItem->childRelations->count() > 0)
                                <small class="text-muted">({{ $configurationItem->childRelations->count() }}
                                    anak)</small>
                            @endif
                        </dd>

                        <dt class="col-sm-3">Status Child</dt>
                        <dd class="col-sm-9">
                            {{ $configurationItem->is_child ? 'Ya' : 'Tidak' }}
                            @if ($configurationItem->is_child && $configurationItem->parentRelations->count() > 0)
                                <small class="text-muted">({{ $configurationItem->parentRelations->count() }}
                                    parent)</small>
                            @endif
                        </dd>
                    </dl>

                    <div class="text-right">
                        @if (!$configurationItem->is_parent)
                            <form method="post" action="{{ route('assets.promote', ['id' => $configurationItem->id]) }}"
                                style="display:inline">
                                @csrf
                                <button class="btn btn-success">Jadikan Parent</button>
                            </form>
                        @else
                            <form method="post" action="{{ route('assets.demote', ['id' => $configurationItem->id]) }}"
                                style="display:inline">
                                @csrf
                                <button class="btn btn-warning">Turunkan dari Parent</button>
                            </form>
                        @endif
                    </div>

                    <hr>

                    @if (!$configurationItem->is_parent)
                        <form method="post"
                            action="{{ route('assets.reparent.apply', ['id' => $configurationItem->id]) }}">
                            @csrf
                            <div class="form-group">
                                <label for="parent_id">Pilih Parent Baru</label>
                                <select name="parent_id" id="parent_id" class="form-control">
                                    <option value="">-- Pilih parent (kosong = lepaskan) --</option>
                                    @foreach ($candidateParents as $cp)
                                        <option value="{{ $cp->id }}">
                                            @if ($cp->asset)
                                                {{ $cp->asset->nama_asset }}
                                                @if ($cp->hostname)
                                                    ({{ $cp->hostname }})
                                                @endif
                                                - CI ID: {{ $cp->id }}
                                            @else
                                                CI-{{ $cp->id }}
                                                @if ($cp->hostname)
                                                    ({{ $cp->hostname }})
                                                @endif
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="relation_type">Tipe Relasi</label>
                                <select name="relation_type" id="relation_type" class="form-control">
                                    <option value="contains">Berisi (Contains)</option>
                                    <option value="depends_on">Bergantung Pada (Depends On)</option>
                                    <option value="connected_to">Terhubung Ke (Connected To)</option>
                                </select>
                            </div>
                            <div class="text-right">
                                <button type="submit" class="btn btn-primary">Terapkan Perubahan</button>
                            </div>
                        </form>
                    @else
                        <div class="alert alert-info">Configuration Item ini berstatus parent — pengubahan parent tidak
                            tersedia.
                        </div>
                    @endif
                </div>
            </div>

            <div class="card mt-3">
                <div class="card-header">Tampilan Grafik</div>
                <div class="card-body">
                    <div id="cy" style="width:100%;height:500px;border:1px solid #ddd"></div>
                    {{-- <pre id="cy-debug"
                        style="white-space:pre-wrap;margin-top:8px;background:#f8f9fb;padding:8px;border-radius:4px;display:none"></pre> --}}
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/cytoscape@3.24.0/dist/cytoscape.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Document loaded, initializing Cytoscape');
            const container = document.getElementById('cy');
            const cy = cytoscape({
                container: container,
                elements: [],
                style: [{
                        selector: 'node',
                        style: {
                            'label': 'data(label)',
                            'text-valign': 'center',
                            'text-halign': 'center',
                            'color': '#222',
                            'background-color': '#61bffc',
                            'width': 'label',
                            'height': 'label',
                            'padding': '8px',
                            'shape': 'roundrectangle'
                        }
                    },
                    {
                        selector: 'edge',
                        style: {
                            'width': 3,
                            'line-color': '#bfc9d9',
                            'target-arrow-shape': 'triangle',
                            'target-arrow-color': '#bfc9d9',
                            'curve-style': 'bezier',
                            'label': 'data(type)',
                            'font-size': 10,
                            'text-rotation': 'autorotate',
                            'text-margin-y': -6
                        }
                    }
                ],
                layout: {
                    name: 'breadthfirst',
                    padding: 10
                }
            });

            const url = '{{ route('assets.graph', ['id' => $configurationItem->id]) }}';
            const debugEl = document.getElementById('cy-debug');

            function showDebug(msg) {
                try {
                    debugEl.style.display = 'block';
                    debugEl.innerText = (new Date()).toISOString() + ' - ' + msg;
                    console.log(msg);
                } catch (e) {
                    console.log('debug write failed', e);
                }
            }
            console.log('Cytoscape initialized', cy);
            showDebug('Fetching graph JSON from ' + url);
            fetch(url)
                .then(r => {
                    if (!r.ok) throw new Error('Network response not ok: ' + r.status);
                    return r.json();
                })
                .then(data => {
                    showDebug('Graph JSON received. nodes=' + (data.nodes ? data.nodes.length : 0) + ' edges=' +
                        (data.edges ? data.edges.length : 0));

                    // clear any previous elements
                    try {
                        cy.elements().remove();
                    } catch (err) {
                        console.warn('cy.elements().remove() failed', err);
                    }

                    const elements = [];
                    if (Array.isArray(data.nodes)) {
                        data.nodes.forEach(n => {
                            const nd = n.data || n;
                            if (!nd.id) return;
                            elements.push({
                                data: {
                                    id: String(nd.id),
                                    label: nd.label || nd.id,
                                    type: nd.type || 'asset'
                                }
                            });
                        });
                    }
                    if (Array.isArray(data.edges)) {
                        data.edges.forEach(e => {
                            const ed = e.data || e;
                            if (!ed.source || !ed.target) return;
                            const id = String(ed.source) + '_' + String(ed.target);
                            elements.push({
                                data: {
                                    id: id,
                                    source: String(ed.source),
                                    target: String(ed.target),
                                    type: ed.type || ed.relation_type || ''
                                }
                            });
                        });
                    }

                    showDebug('Prepared elements count: ' + elements.length);
                    if (elements.length === 0) {
                        showDebug('No graph elements to render');
                        return;
                    }

                    cy.add(elements);
                    try {
                        cy.layout({
                            name: 'breadthfirst',
                            directed: true,
                            padding: 10
                        }).run();
                        cy.fit();
                        cy.center();
                        showDebug('Cytoscape elements count: ' + cy.elements().length);
                    } catch (err) {
                        console.warn('Layout failed', err);
                        showDebug('Layout failed: ' + err.message);
                    }
                })
                .catch(err => {
                    console.error('Failed to load graph JSON', err);
                    container.innerText = 'Gagal memuat graph: ' + err.message;
                    showDebug('Failed to load graph JSON: ' + err.message);
                });
        });
    </script>
@endpush
