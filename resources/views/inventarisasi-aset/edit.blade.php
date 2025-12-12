@extends('layouts.app')

@section('title', 'Edit Aset')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <form action="{{ route('inventarisasi-aset.update', $asset) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="card">


                        <div class="card-body">
                            @if ($errors->any())
                                <div class="alert alert-danger">
                                    <h6><i class="fas fa-exclamation-triangle"></i> Terdapat kesalahan dalam form:</h6>
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <!-- Informasi Dasar -->
                            <div class="card mb-4">
                                <div class="card-header bg-primary text-white">
                                    <h6 class="mb-0"><i class="fas fa-info-circle"></i> Informasi Dasar</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Nama Aset <span
                                                        class="text-danger">*</span></label>
                                                <input type="text" name="nama_asset"
                                                    class="form-control @error('nama_asset') is-invalid @enderror"
                                                    value="{{ old('nama_asset', $asset->nama_asset) }}" required>
                                                @error('nama_asset')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Kode BMD</label>
                                                <input type="text" name="kode_bmd"
                                                    class="form-control @error('kode_bmd') is-invalid @enderror"
                                                    value="{{ old('kode_bmd', $asset->kode_bmd) }}">
                                                @error('kode_bmd')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Nomor Seri</label>
                                                <input type="text" name="nomor_seri"
                                                    class="form-control @error('nomor_seri') is-invalid @enderror"
                                                    value="{{ old('nomor_seri', $asset->nomor_seri) }}">
                                                @error('nomor_seri')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        {{-- <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Unit Kerja <span
                                                        class="text-danger">*</span></label>
                                                <select name="unit_kerja_id"
                                                    class="form-control @error('unit_kerja_id') is-invalid @enderror"
                                                    required>
                                                    <option value="">Pilih Unit Kerja</option>
                                                    @foreach ($unitKerjas as $uk)
                                                        <option value="{{ $uk->id }}"
                                                            {{ old('unit_kerja_id', $asset->unit_kerja_id) == $uk->id ? 'selected' : '' }}>
                                                            {{ $uk->nama }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @error('unit_kerja_id')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div> --}}
                                    </div>



                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Kategori <span
                                                        class="text-danger">*</span></label>
                                                <select name="kategori"
                                                    class="form-control @error('kategori') is-invalid @enderror" required>
                                                    <option value="">Pilih Kategori</option>
                                                    <option value="ti"
                                                        {{ old('kategori', $asset->kategori) == 'ti' ? 'selected' : '' }}>
                                                        TI</option>
                                                    <option value="non-ti"
                                                        {{ old('kategori', $asset->kategori) == 'non-ti' ? 'selected' : '' }}>
                                                        Non-TI</option>
                                                </select>
                                                @error('kategori')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Sub Kategori</label>
                                                <select name="sub_kategori_id"
                                                    class="form-control @error('sub_kategori_id') is-invalid @enderror">
                                                    <option value="">Pilih Sub Kategori</option>
                                                    @foreach ($subKategoris as $subKat)
                                                        <option value="{{ $subKat->id }}"
                                                            {{ old('sub_kategori_id', $asset->assetBarang->sub_kategori_id ?? '') == $subKat->id ? 'selected' : '' }}>
                                                            {{ $subKat->nama }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @error('sub_kategori_id')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        {{-- <div class="col-md-4">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Jenis <span class="text-danger">*</span></label>
                                                <select name="jenis" id="jenisSelect"
                                                    class="form-control @error('jenis') is-invalid @enderror" required>
                                                    <option value="">Pilih Jenis</option>
                                                    <option value="barang"
                                                        {{ old('jenis', $asset->jenis) == 'barang' ? 'selected' : '' }}>
                                                        Barang</option>
                                                    <option value="sdm"
                                                        {{ old('jenis', $asset->jenis) == 'sdm' ? 'selected' : '' }}>SDM
                                                    </option>
                                                </select>
                                                @error('jenis')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div> --}}

                                    </div>

                                    {{-- <div class="row">
                                        <div class="col-12">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Penanggung Jawab</label>
                                                <input type="text" name="penanggung_jawab"
                                                    class="form-control @error('penanggung_jawab') is-invalid @enderror"
                                                    value="{{ old('penanggung_jawab', $asset->penanggung_jawab) }}">
                                                @error('penanggung_jawab')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div> --}}
                                </div>
                            </div>

                            <!-- Detail Barang -->
                            <div class="card mb-4" id="barangSection"
                                style="display: {{ old('jenis', $asset->jenis) == 'barang' ? 'block' : 'none' }};">
                                <div class="card-header bg-warning text-light">
                                    <h6 class="mb-0"><i class="fas fa-box"></i> Detail Barang</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row">

                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Vendor</label>
                                                <select name="vendor_id"
                                                    class="form-control @error('vendor_id') is-invalid @enderror">
                                                    <option value="">Pilih Vendor</option>
                                                    @foreach ($vendors as $vendor)
                                                        <option value="{{ $vendor->id }}"
                                                            {{ old('vendor_id', $asset->assetBarang->vendor_id ?? '') == $vendor->id ? 'selected' : '' }}>
                                                            {{ $vendor->nama }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @error('vendor_id')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Kondisi</label>
                                                <input type="text" name="kondisi"
                                                    class="form-control @error('kondisi') is-invalid @enderror"
                                                    value="{{ old('kondisi', $asset->assetBarang->kondisi ?? '') }}">
                                                @error('kondisi')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>


                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Nilai Perolehan</label>
                                                <div class="input-group">
                                                    <span class="input-group-text">Rp</span>
                                                    <input type="number" name="nilai_perolehan"
                                                        class="form-control @error('nilai_perolehan') is-invalid @enderror"
                                                        value="{{ old('nilai_perolehan', $asset->assetBarang->nilai_perolehan ?? '') }}"
                                                        min="0">
                                                </div>
                                                @error('nilai_perolehan')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Tanggal Perolehan</label>
                                                <input type="date" name="tanggal_perolehan"
                                                    class="form-control @error('tanggal_perolehan') is-invalid @enderror"
                                                    value="{{ old('tanggal_perolehan', $asset->assetBarang && $asset->assetBarang->tanggal_perolehan ? $asset->assetBarang->tanggal_perolehan->format('Y-m-d') : '') }}">
                                                @error('tanggal_perolehan')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Lampiran File</label>
                                                <input type="file" name="lampiran_file"
                                                    class="form-control @error('lampiran_file') is-invalid @enderror">
                                                @error('lampiran_file')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Lampiran Link</label>
                                                <input type="url" name="lampiran_link"
                                                    class="form-control @error('lampiran_link') is-invalid @enderror"
                                                    value="{{ old('lampiran_link', $asset->assetBarang->lampiran_link ?? '') }}">
                                                @error('lampiran_link')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-12">
                                            <div class="form-group mb-3">
                                                <label class="form-label">Keterangan</label>
                                                <textarea name="keterangan" class="form-control @error('keterangan') is-invalid @enderror" rows="3">{{ old('keterangan', $asset->assetBarang->keterangan ?? '') }}</textarea>
                                                @error('keterangan')
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Detail SDM -->


                            <!-- Action Buttons -->
                            <div class="d-flex justify-content-end">
                                <a href="{{ route('inventarisasi-aset.show', $asset) }}"
                                    class="btn btn-secondary mr-2 me-2">
                                    <i class="fas fa-times"></i> Batal
                                </a>
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-save"></i> Simpan Perubahan
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const jenisSelect = document.getElementById('jenisSelect');
            const barangSection = document.getElementById('barangSection');
            const sdmSection = document.getElementById('sdmSection');

            function toggleSections() {
                const selectedJenis = jenisSelect.value;

                if (selectedJenis === 'barang') {
                    barangSection.style.display = 'block';
                    sdmSection.style.display = 'none';
                } else if (selectedJenis === 'sdm') {
                    barangSection.style.display = 'none';
                    sdmSection.style.display = 'block';
                } else {
                    barangSection.style.display = 'none';
                    sdmSection.style.display = 'none';
                }
            }

            jenisSelect.addEventListener('change', toggleSections);

            // Initialize on page load
            toggleSections();
        });
    </script>

    <style>
        .form-label {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .card-header h6 {
            font-weight: 600;
        }

        .input-group-text {
            background-color: #f8f9fa;
            border-color: #ced4da;
        }

        .btn {
            font-weight: 500;
        }
    </style>
@endsection
