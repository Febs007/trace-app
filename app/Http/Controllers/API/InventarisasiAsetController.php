<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Resources\InventarisasiAsetResource;
use Illuminate\Http\Request;
use App\Models\Asset;
use App\Models\AssetSdm;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Controller API untuk Inventarisasi Aset (mobile-focused)
 */
class InventarisasiAsetController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:api']);
    }

    /**
     * @OA\Get(
     *     path="/api/inventarisasi-aset/stats",
     *     operationId="getInventarisasiAsetStats",
     *     tags={"Inventarisasi Aset"},
     *     security={{"bearerAuth":{}}},
     *     summary="Statistik ringkas inventarisasi aset",
     *     description="Mengembalikan jumlah total aset dan ringkasan kategori yang ditampilkan di UI mobile.",
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil mengambil statistik",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Stats retrieved"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="total_assets", type="integer", example=150),
     *                 @OA\Property(property="aset_ti", type="integer", example=75),
     *                 @OA\Property(property="aset_non_ti", type="integer", example=75),
     *                 @OA\Property(property="aset_sdm", type="integer", example=5)
     *             )
     *         )
     *     )
     * )
     */
    public function stats()
    {
        try {
            $total = Asset::count();
            $ti = Asset::where('kategori', 'ti')->count();
            $nonTi = Asset::where('kategori', 'non-ti')->count();
            $sdm = 0;
            if (class_exists(AssetSdm::class)) {
                $sdm = AssetSdm::count();
            }

            return response()->json([
                'success' => true,
                'message' => 'Stats retrieved',
                'data' => [
                    'total_assets' => $total,
                    'aset_ti' => $ti,
                    'aset_non_ti' => $nonTi,
                    'aset_sdm' => $sdm,
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/inventarisasi-aset",
     *     operationId="getInventarisasiAsetList",
     *     tags={"Inventarisasi Aset"},
     *     security={{"bearerAuth":{}}},
     *     summary="Daftar inventarisasi aset (paginated)",
     *     description="Mengambil daftar aset dengan field yang diperlukan oleh UI mobile.",
     *     @OA\Parameter(name="search", in="query", @OA\Schema(type="string")),
     *     @OA\Parameter(name="kategori", in="query", @OA\Schema(type="string", enum={"ti","non-ti"})),
     *     @OA\Parameter(name="status", in="query", @OA\Schema(type="string")),
     *     @OA\Parameter(name="page", in="query", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *      @OA\Response(response=200, description="Berhasil mengambil daftar Asset",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     )
     * )
     */
    public function index(Request $request)
    {

        try {


            $query = Asset::with(['unitKerja', 'assetBarang.vendor', 'assetBarang.subKategori', 'assetBarang.lokasi']);

            // exclude statuses that shouldn't be listed (pending / pending_disposal)
            $query->whereNotIn('status', ['pending', 'pending_disposal', 'ditolak']);

            // Only include assets of jenis 'barang' for API list
            $query->where('jenis', 'barang');

            // search
            if ($request->filled('search')) {
                $q = $request->get('search');
                $query->where(function ($qq) use ($q) {
                    $qq->where('nama_asset', 'like', "%{$q}%")
                        ->orWhere('kode_bmd', 'like', "%{$q}%")
                        ->orWhere('nomor_seri', 'like', "%{$q}%");
                });
            }

            if ($request->filled('kategori')) {
                $query->where('kategori', $request->get('kategori'));
            }
            // if ($request->filled('jenis')) {
            //     $query->where('jenis', $request->get('jenis'));
            // }
            if ($request->filled('status')) {
                $query->where('status', $request->get('status'));
            }

            $perPage = (int) $request->get('per_page', 10);
            $assets = $query->orderBy('id', 'desc')->paginate($perPage)->appends($request->except('page'));

            // Transform items directly without Resource class
            $statusLabelMap = [
                'aktif' => 'Aktif',
                'pemeliharaan' => 'Pemeliharaan',
                'non_aktif' => 'Non Aktif',
                'dihapus' => 'Dihapus'
            ];
            $colorMap = [
                'aktif' => 'green',
                'pemeliharaan' => 'orange',
                'non_aktif' => 'gray',
                'dihapus' => 'red'
            ];

            $items = $assets->getCollection()->map(function ($asset) use ($statusLabelMap, $colorMap) {
                $unit = $asset->unitKerja ?? null;
                $dinasName = $unit && isset($unit->dinas) ? ($unit->dinas->nama ?? null) : ($unit->nama ?? null);
                $assetBarang = $asset->assetBarang ?? null;
                $status = $asset->status ?? 'aktif';

                // derive periode pemeliharaan from assetBarang or asset
                $periodePemeliharaan = null;
                if ($assetBarang && isset($assetBarang->waktu_pemeliharaan)) {
                    $periodePemeliharaan = $assetBarang->waktu_pemeliharaan;
                } elseif (isset($asset->waktu_pemeliharaan)) {
                    $periodePemeliharaan = $asset->waktu_pemeliharaan;
                }

                $informasiDasar = [
                    'id' => $asset->id,
                    'kode_bmd' => $asset->kode_bmd,
                    'name' => $asset->nama_asset ?? $asset->name ?? null,
                    'nomor_seri' => $asset->nomor_seri,
                    'kategori' => $asset->kategori,
                    'kategori_label' => $asset->kategori ? strtoupper($asset->kategori) : null,
                    'jenis' => $asset->jenis,
                    'status' => $status,
                    'status_label' => $statusLabelMap[$status] ?? ucfirst($status),
                    'status_badge_color' => $colorMap[$status] ?? 'gray',
                    'sub_kategori' => $assetBarang && $assetBarang->subKategori ? $assetBarang->subKategori->nama : null,
                ];

                $informasiOrganisasi = [
                    'unit_kerja_id' => $asset->unit_kerja_id ?? null,
                    'unit_kerja' => $dinasName,
                    'penanggung_jawab' => $asset->penanggung_jawab ?? null,
                    'created_at' => $asset->created_at ? $asset->created_at->toIso8601String() : null,
                    'updated_at' => $asset->updated_at ? $asset->updated_at->format('d M Y H:i') : null,
                    'periode_pemeliharaan' => $periodePemeliharaan,
                ];

                $spesifikasiBarang = [
                    'vendor' => $assetBarang && $assetBarang->vendor ? $assetBarang->vendor->nama : null,
                    'lokasi' => $assetBarang && $assetBarang->lokasi ? $assetBarang->lokasi->nama : null,
                    'kondisi' => $assetBarang->kondisi ?? null,
                    'nomor_seri' => $asset->nomor_seri,
                    'parent' => $assetBarang && $assetBarang->parent ? ['id' => $assetBarang->parent->id, 'name' => $assetBarang->parent->nama_asset ?? $assetBarang->parent->nama ?? null] : null,
                    'children' => $assetBarang && $assetBarang->children ? $assetBarang->children->map(function ($c) {
                        return ['id' => $c->id, 'name' => $c->nama_asset ?? $c->nama ?? null];
                    })->all() : [],
                ];

                $informasiFinansial = [
                    'nilai_perolehan' => $assetBarang->nilai_perolehan ?? null,
                    'tanggal_perolehan' => $assetBarang->tanggal_perolehan ? $assetBarang->tanggal_perolehan : null,
                    'keterangan' => $assetBarang->keterangan ?? null,
                ];

                return [
                    'id' => $asset->id,
                    'informasi_dasar' => $informasiDasar,
                    'informasi_organisasi' => $informasiOrganisasi,
                    'spesifikasi_barang' => $spesifikasiBarang,
                    'informasi_finansial' => $informasiFinansial,
                ];
            })->all();

            $pagination = [
                'current_page' => $assets->currentPage(),
                'last_page' => $assets->lastPage(),
                'per_page' => $assets->perPage(),
                'total' => $assets->total(),
                'from' => $assets->firstItem(),
                'to' => $assets->lastItem(),
                'next_page_url' => $assets->nextPageUrl(),
                'prev_page_url' => $assets->previousPageUrl(),
            ];

            return response()->json([
                'success' => true,
                'message' => 'Assets retrieved',
                'data' => [
                    'items' => $items,
                    'pagination' => $pagination,
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/inventarisasi-aset/{asset}",
     *     operationId="getInventarisasiAsetDetail",
     *     tags={"Inventarisasi Aset"},
     *     security={{"bearerAuth":{}}},
     *     summary="Detail aset",
     *     description="Mengambil detail aset lengkap untuk tampilan mobile.",
     *     @OA\Parameter(
     *         name="asset",
     *         in="path",
     *         description="ID asset",
     *         required=true,
     *         @OA\Schema(type="integer", example=123)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil mengambil detail asset",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Asset retrieved"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Asset not found")
     * )
     */
    public function show(Request $request, $id)
    {
        try {
            // Find asset by id and return 404 JSON when not found
            $asset = Asset::find($id);
            if (! $asset) {
                return response()->json([
                    'success' => false,
                    'message' => 'Asset tidak ditemukan',
                ], 400);
            }

            $asset->load([
                'unitKerja',
                'assetBarang.vendor',
                'assetBarang.subKategori',
                'assetBarang.lokasi',
                'assetBarang.parent',
                'assetBarang.children',
                'assetSdm',
                'assetBarang'
            ]);

            $data = (new InventarisasiAsetResource($asset))->toArray($request);

            return response()->json([
                'success' => true,
                'message' => 'Asset retrieved',
                'data' => $data
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ], 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/inventarisasi-aset/{asset}",
     *     operationId="updateInventarisasiAset",
     *     tags={"Inventarisasi Aset"},
     *     security={{"bearerAuth":{}}},
     *     summary="Update aset (jenis=barang)",
     *     description="Memperbarui data aset jenis 'barang'. Request body multipart/form-data.",
     *     @OA\Parameter(
     *         name="asset",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="integer", example=123)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="nama_asset", type="string"),
     *                 @OA\Property(property="kode_bmd", type="string"),
     *                 @OA\Property(property="nomor_seri", type="string"),
     *                 @OA\Property(property="kategori", type="string", enum={"ti","non-ti"}),
     *                 @OA\Property(property="sub_kategori_id", type="integer"),
     *                 @OA\Property(property="vendor_id", type="integer"),
     *                 @OA\Property(property="lokasi_id", type="integer"),
     *                 @OA\Property(property="nilai_perolehan", type="number"),
     *                 @OA\Property(property="tanggal_perolehan", type="string", format="date"),
     *                 @OA\Property(property="keterangan", type="string"),
     *                 @OA\Property(property="lampiran_link", type="string"),
     *                 @OA\Property(property="lampiran_file", type="file")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Berhasil memperbarui asset"),
     *     @OA\Response(response=404, description="Asset not found"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function update(Request $request, $id)
    {
        try {
            $asset = Asset::find($id);
            if (! $asset) {
                return response()->json([
                    'success' => false,
                    'message' => 'Asset tidak ditemukan'
                ], 404);
            }

            if (($asset->jenis ?? null) !== 'barang') {
                return response()->json([
                    'success' => false,
                    'message' => 'Asset bukan jenis barang'
                ], 404);
            }

            $rules = [
                'nama_asset' => 'required|string|max:255',
                'kode_bmd' => 'nullable|string|max:255|unique:arise.assets,kode_bmd,' . $id,
                'nomor_seri' => 'nullable|string|max:255',
                'kategori' => 'required|in:ti,non-ti',
                'sub_kategori_id' => 'nullable|exists:arise.sub_kategori,id',
                'vendor_id' => 'nullable|exists:arise.vendor,id',
                'lokasi_id' => 'nullable|exists:arise.lokasi,id',
                'nilai_perolehan' => 'nullable|numeric|min:0',
                'tanggal_perolehan' => 'nullable|date',
                'keterangan' => 'nullable|string',
                'lampiran_link' => 'nullable|string',
                'lampiran_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,xlsx,xls,doc,docx|max:5120'
            ];

            $validated = $request->validate($rules);

            $oldFile = null;
            $newPath = null;

            DB::beginTransaction();
            try {
                // Update Asset
                $asset->update([
                    'nama_asset' => $request->nama_asset,
                    'kode_bmd' => $request->kode_bmd,
                    'nomor_seri' => $request->nomor_seri,
                    'kategori' => $request->kategori,
                ]);

                // Update AssetBarang if exists
                if ($asset->assetBarang) {
                    $assetBarang = $asset->assetBarang;
                    $oldFile = $assetBarang->lampiran_file ?? null;

                    $data = [
                        'sub_kategori_id' => $request->sub_kategori_id,
                        'vendor_id' => $request->vendor_id,
                        'lokasi_id' => $request->lokasi_id,
                        'nilai_perolehan' => $request->has('nilai_perolehan') ? (int) $request->nilai_perolehan : null,
                        'tanggal_perolehan' => $request->tanggal_perolehan,
                        'keterangan' => $request->keterangan,
                        'lampiran_link' => $request->lampiran_link
                    ];

                    if ($request->hasFile('lampiran_file')) {
                        $file = $request->file('lampiran_file');
                        $newPath = $file->store('asset_barang', 'public');
                        $data['lampiran_file'] = $newPath;
                    }

                    $assetBarang->update($data);
                }

                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                // delete newly uploaded file if any
                if (! empty($newPath)) {
                    Storage::disk('public')->delete($newPath);
                }
                throw $e;
            }

            // delete old file after successful commit
            if (! empty($oldFile) && ! empty($newPath) && $oldFile !== $newPath) {
                Storage::disk('public')->delete($oldFile);
            }

            $asset->load([
                'unitKerja',
                'assetBarang.vendor',
                'assetBarang.subKategori',
                'assetBarang.lokasi',
                'assetBarang.parent',
                'assetBarang.children',
                'assetSdm',
                'assetBarang'
            ]);

            $data = (new InventarisasiAsetResource($asset))->toArray($request);

            return response()->json([
                'success' => true,
                'message' => 'Asset updated',
                'data' => $data
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $ve) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $ve->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ], 500);
        }
    }
}
