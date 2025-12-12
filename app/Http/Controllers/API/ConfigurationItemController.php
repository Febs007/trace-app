<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\AssetBarang;
use App\Models\ConfigurationItem;
use App\Models\ConfigurationItemMaintenance;
use App\Models\ChangeCalendarEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

/**
 * @OA\Tag(
 *     name="Configuration Items",
 *     description="API endpoints untuk mengelola Configuration Items (CI) berbasis data Asset"
 * )
 */
class ConfigurationItemController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:api']);
    }

    /**
     * @OA\Get(
     *     path="/api/configuration-items",
     *     operationId="getConfigurationItemsList",
     *     tags={"Configuration Items"},
     *     security={{"bearerAuth":{}}},
     *     summary="Mendapatkan daftar Configuration Items berdasarkan Asset Barangs",
     *     description="Mengambil daftar configuration items dengan pagination dan fitur pencarian berdasarkan nama asset dan kategori",
     *     @OA\Parameter(
     *         name="q",
     *         in="query",
     *         description="Query pencarian untuk nama asset atau kategori",
     *         required=false,
     *         @OA\Schema(type="string", example="laptop")
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Nomor halaman untuk pagination",
     *         required=false,
     *         @OA\Schema(type="integer", example=1, minimum=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Jumlah item per halaman",
     *         required=false,
     *         @OA\Schema(type="integer", example=20, minimum=1, maximum=100)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil mengambil daftar Configuration Items",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Daftar Configuration Items berhasil diambil"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="items",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="id", type="integer", example=1),
     *                         @OA\Property(property="asset_id", type="integer", example=101),
     *                         @OA\Property(property="nama_asset", type="string", example="Laptop Dell Inspiron"),
     *                         @OA\Property(property="kategori", type="string", example="Ti / Non Ti"),
     *                         @OA\Property(property="has_ci", type="boolean", example=true),
     *                         @OA\Property(property="ci_id", type="integer", nullable=true, example=1),
     *                         @OA\Property(property="ci_status", type="string", nullable=true, example="active"),
     *                         @OA\Property(property="ci_status_label", type="string", nullable=true, example="Aktif"),
     *                         @OA\Property(property="hostname", type="string", nullable=true, example="laptop-staff-01"),
     *                         @OA\Property(property="ip_address", type="string", nullable=true, example="192.168.1.101"),
     *                         @OA\Property(property="os_type", type="string", nullable=true, example="windows"),
     *                         @OA\Property(property="maintenance_date", type="string", nullable=true, example="15 Des 2025"),
     *                         @OA\Property(property="is_maintenance_due", type="boolean", example=false)
     *                     )
     *                 ),
     *                 @OA\Property(
     *                     property="pagination",
     *                     type="object",
     *                     @OA\Property(property="current_page", type="integer", example=1),
     *                     @OA\Property(property="last_page", type="integer", example=5),
     *                     @OA\Property(property="per_page", type="integer", example=20),
     *                     @OA\Property(property="total", type="integer", example=95),
     *                     @OA\Property(property="from", type="integer", example=1),
     *                     @OA\Property(property="to", type="integer", example=20)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=500, description="Kesalahan server internal")
     * )
     */
    public function index(Request $request)
    {
        try {
            $validated = $request->validate([
                'q' => 'nullable|string|max:255',
                'page' => 'nullable|integer|min:1',
                'per_page' => 'nullable|integer|min:1|max:100'
            ]);

            $q = $validated['q'] ?? null;
            $perPage = $validated['per_page'] ?? 20;

            // Get asset_barangs with asset relation from Arise database
            $query = AssetBarang::on('arise')
                ->select([
                    'asset_barang.*',
                    'a.nama_asset as linked_asset_nama',
                    'a.kategori as linked_asset_kategori',
                ])
                ->from('asset_barang')
                ->leftJoin('assets as a', 'asset_barang.asset_id', '=', 'a.id');

            if ($q) {
                $query->where(function ($qq) use ($q) {
                    $qq->where('a.nama_asset', 'like', "%{$q}%")
                        ->orWhere('a.kategori', 'like', "%{$q}%");
                });
            }

            $assetBarangs = $query->orderBy('asset_barang.id', 'desc')->paginate($perPage);

            // Get CI status for each asset
            $assetIds = $assetBarangs->pluck('asset_id')->filter()->toArray();
            $configurationItems = [];
            if (!empty($assetIds)) {
                $configurationItems = ConfigurationItem::whereIn('asset_id', $assetIds)
                    ->get()
                    ->keyBy('asset_id');
            }

            // Transform data for mobile app format
            $items = $assetBarangs->map(function ($assetBarang) use ($configurationItems) {
                $ci = $configurationItems->get($assetBarang->asset_id);

                return [
                    'id' => $assetBarang->id,
                    'asset_id' => $assetBarang->asset_id,
                    'nama_asset' => $assetBarang->linked_asset_nama ?? 'Asset Tidak Diketahui',
                    'kategori' => $assetBarang->linked_asset_kategori ?? 'Kategori Tidak Diketahui',
                    'has_ci' => $ci !== null,
                    'ci_id' => $ci ? $ci->id : null,
                    'ci_status' => $ci ? $ci->status : null,
                    'ci_status_label' => $ci ? $ci->status_label : null,
                    'hostname' => $ci ? $ci->hostname : null,
                    'ip_address' => $ci ? $ci->ip_address : null,
                    'os_type' => $ci ? $ci->os_type : null,
                    'maintenance_date' => $ci && $ci->maintenance_date ? $ci->maintenance_date->format('d M Y') : null,
                    'is_maintenance_due' => $ci ? $ci->isMaintenanceOverdue() : false,
                ];
            });

            // Prepare pagination info
            $paginationInfo = [
                'current_page' => $assetBarangs->currentPage(),
                'last_page' => $assetBarangs->lastPage(),
                'per_page' => $assetBarangs->perPage(),
                'total' => $assetBarangs->total(),
                'from' => $assetBarangs->firstItem(),
                'to' => $assetBarangs->lastItem(),
            ];

            return response()->json([
                'success' => true,
                'message' => 'Daftar Configuration Items berhasil diambil',
                'data' => [
                    'items' => $items,
                    'pagination' => $paginationInfo
                ]
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Parameter tidak valid',
                'errors' => $e->errors()
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Kesalahan server internal',
                'error' => config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan'
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/configuration-items/{assetId}",
     *     operationId="getConfigurationItemDetail",
     *     tags={"Configuration Items"},
     *     security={{"bearerAuth":{}}},
     *     summary="Mendapatkan detail Configuration Item berdasarkan Asset ID",
     *     description="Mengambil detail lengkap configuration item beserta informasi asset dan maintenance",
     *     @OA\Parameter(
     *         name="assetId",
     *         in="path",
     *         description="ID Asset",
     *         required=true,
     *         @OA\Schema(type="integer", example=101)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil mengambil detail Configuration Item",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Detail Configuration Item berhasil diambil"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="asset_id", type="integer", example=101),
     *                 @OA\Property(property="kode_bmd", type="string", nullable=true, example="BMD-12345"),
     *                 @OA\Property(property="nomor_seri", type="string", nullable=true, example="SN123456789"),
     *                 @OA\Property(property="nama_asset", type="string", example="Monitor Gaming Asus"),
     *                 @OA\Property(property="kategori", type="string", example="Ti"),
     *                 @OA\Property(property="jenis", type="string", nullable=true, example="Hardware"),
     *                 @OA\Property(property="status", type="string", example="Dipakai"),
     *                 @OA\Property(property="penanggung_jawab", type="string", example="Teknisi Diskominfo"),
     *                 @OA\Property(property="unit_kerja_id", type="integer", nullable=true, example=5),
     *                 @OA\Property(property="created_at", type="string", nullable=true, example="2025-11-30 16:00:00"),
     *                 @OA\Property(property="updated_at", type="string", nullable=true, example="2025-12-01 12:30:00"),
     *                 @OA\Property(property="dinas", type="string", nullable=true, example="Dinas Pendidikan"),
     *                 @OA\Property(property="unit_kerja", type="string", nullable=true, example="Bidang Pelindungan dan Jaminan Kesehatan"),
     *                 @OA\Property(property="asset_barang_id", type="integer", nullable=true, example=30),
     *                 @OA\Property(property="sub_kategori_id", type="integer", nullable=true, example=1),
     *                 @OA\Property(property="vendor_id", type="integer", nullable=true, example=2),
     *                 @OA\Property(property="lokasi_id", type="integer", nullable=true, example=3),
     *                 @OA\Property(property="nilai_perolehan", type="number", nullable=true, example=2000000.00),
     *                 @OA\Property(property="tanggal_perolehan", type="string", nullable=true, example="2025-08-25"),
     *                 @OA\Property(property="kondisi", type="string", nullable=true, example="Baik"),
     *                 @OA\Property(property="lampiran_file", type="string", nullable=true, example="File.pdf"),
     *                 @OA\Property(property="lampiran_link", type="string", nullable=true, example="-"),
     *                 @OA\Property(property="keterangan", type="string", nullable=true, example="Monitor gaming 24 inch 100% SRGB DPI p3"),
     *                 @OA\Property(property="asset_parent_id", type="integer", nullable=true, example=null),
     *                 @OA\Property(property="is_parent", type="boolean", nullable=true, example=false),
     *                 @OA\Property(property="is_child", type="boolean", nullable=true, example=false),
     *                 @OA\Property(property="asset_barang_created_at", type="string", nullable=true, example="2025-11-30 16:00:00"),
     *                 @OA\Property(property="asset_barang_updated_at", type="string", nullable=true, example="2025-12-01 12:30:00"),
     *                 @OA\Property(property="lokasi", type="string", nullable=true, example="-"),
     *                 @OA\Property(property="vendor", type="string", nullable=true, example="PT Oracle Ind"),
     *                 @OA\Property(property="sub_kategori", type="string", nullable=true, example="Mouse"),
     *                 @OA\Property(property="has_ci", type="boolean", example=true),
     *                 @OA\Property(
     *                     property="configuration_item",
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="status", type="string", example="active"),
     *                     @OA\Property(property="status_label", type="string", example="Aktif"),
     *                     @OA\Property(property="name", type="string", nullable=true, example="CI Laptop Staff 01"),
     *                     @OA\Property(property="hostname", type="string", nullable=true, example="laptop-staff-01"),
     *                     @OA\Property(property="ip_address", type="string", nullable=true, example="192.168.1.101"),
     *                     @OA\Property(property="mac_address", type="string", nullable=true, example="00:11:22:33:44:55"),
     *                     @OA\Property(property="os_type", type="string", nullable=true, example="windows"),
     *                     @OA\Property(property="os_version", type="string", nullable=true, example="Windows 11 Pro"),
     *                     @OA\Property(property="cpu", type="string", nullable=true, example="Intel Core i5"),
     *                     @OA\Property(property="ram_gb", type="integer", nullable=true, example=8),
     *                     @OA\Property(property="storage_gb", type="integer", nullable=true, example=512),
     *                     @OA\Property(property="maintenance_period", type="string", nullable=true, example="monthly"),
     *                     @OA\Property(property="maintenance_period_label", type="string", nullable=true, example="Bulanan"),
     *                     @OA\Property(property="maintenance_date", type="string", nullable=true, example="15 Des 2025"),
     *                     @OA\Property(property="is_maintenance_overdue", type="boolean", example=false),
     *                     @OA\Property(property="can_start_maintenance", type="boolean", example=true),
     *                     @OA\Property(property="should_show_maintenance_button", type="boolean", example=true),
     *                     @OA\Property(property="notes", type="string", nullable=true, example="Catatan CI"),
     *                     @OA\Property(property="created_at", type="string", nullable=true, example="5 Des 2025 10:00"),
     *                     @OA\Property(property="updated_at", type="string", nullable=true, example="5 Des 2025 10:00")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Asset tidak ditemukan")
     * )
     */
    public function show($assetId)
    {
        try {
            // Get asset with all relationships from Arise database
            $asset = Asset::on('arise')->with([
                'unitKerja.dinas'
            ])->findOrFail($assetId);

            $assetBarang = AssetBarang::on('arise')->with([
                'vendor',
                'subKategori',
                'lokasi'
            ])->where('asset_id', $assetId)->first();

            // Check if CI record exists in Trace database
            $configurationItem = ConfigurationItem::where('asset_id', $assetId)->first();

            $data = [
                // Asset fields
                'asset_id' => $asset->id,
                'kode_bmd' => $asset->kode_bmd,
                'nomor_seri' => $asset->nomor_seri,
                'nama_asset' => $asset->nama_asset,
                'kategori' => $asset->kategori,
                'jenis' => $asset->jenis,
                // 'tanggal_pemeliharaan' => $asset->tanggal_pemeliharaan ? $asset->tanggal_pemeliharaan->format('Y-m-d H:i:s') : null,
                // 'periode_pemeliharaan' => $asset->periode_pemeliharaan,
                'status' => $asset->status,
                'penanggung_jawab' => $asset->penanggung_jawab,
                'unit_kerja_id' => $asset->unit_kerja_id,
                'created_at' => $asset->created_at ? $asset->created_at->format('Y-m-d H:i:s') : null,
                'updated_at' => $asset->updated_at ? $asset->updated_at->format('Y-m-d H:i:s') : null,

                // Relations from Asset
                'dinas' => $asset->unitKerja && $asset->unitKerja->dinas ? $asset->unitKerja->dinas->nama : null,
                'unit_kerja' => $asset->unitKerja ? $asset->unitKerja->nama : null,

                // AssetBarang fields
                'asset_barang_id' => $assetBarang ? $assetBarang->id : null,
                'sub_kategori_id' => $assetBarang ? $assetBarang->sub_kategori_id : null,
                'vendor_id' => $assetBarang ? $assetBarang->vendor_id : null,
                'lokasi_id' => $assetBarang ? $assetBarang->lokasi_id : null,
                'nilai_perolehan' => $assetBarang ? $assetBarang->nilai_perolehan : null,
                'tanggal_perolehan' => $assetBarang && $assetBarang->tanggal_perolehan ? $assetBarang->tanggal_perolehan->format('Y-m-d') : null,
                'kondisi' => $assetBarang ? $assetBarang->kondisi : null,
                'lampiran_file' => $assetBarang ? $assetBarang->lampiran_file : null,
                'lampiran_link' => $assetBarang ? $assetBarang->lampiran_link : null,
                'keterangan' => $assetBarang ? $assetBarang->keterangan : null,
                'asset_parent_id' => $assetBarang ? $assetBarang->asset_parent_id : null,
                'is_parent' => $assetBarang ? $assetBarang->is_parent : null,
                'is_child' => $assetBarang ? $assetBarang->is_child : null,
                'asset_barang_created_at' => $assetBarang && $assetBarang->created_at ? $assetBarang->created_at->format('Y-m-d H:i:s') : null,
                'asset_barang_updated_at' => $assetBarang && $assetBarang->updated_at ? $assetBarang->updated_at->format('Y-m-d H:i:s') : null,

                // Relations from AssetBarang  
                'lokasi' => $assetBarang && $assetBarang->lokasi ? $assetBarang->lokasi->nama : null,
                'vendor' => $assetBarang && $assetBarang->vendor ? $assetBarang->vendor->nama : null,
                'sub_kategori' => $assetBarang && $assetBarang->subKategori ? $assetBarang->subKategori->nama : null,

                // CI status
                'has_ci' => $configurationItem !== null,
                'configuration_item' => null
            ];

            if ($configurationItem) {
                $data['configuration_item'] = [
                    'id' => $configurationItem->id,
                    'status' => $configurationItem->status,
                    'status_label' => $configurationItem->status_label,
                    'name' => $configurationItem->name,
                    'hostname' => $configurationItem->hostname,
                    'ip_address' => $configurationItem->ip_address,
                    'mac_address' => $configurationItem->mac_address,
                    'os_type' => $configurationItem->os_type,
                    'os_version' => $configurationItem->os_version,
                    'cpu' => $configurationItem->cpu,
                    'ram_gb' => $configurationItem->ram_gb,
                    'storage_gb' => $configurationItem->storage_gb,
                    'maintenance_period' => $configurationItem->maintenance_period,
                    'maintenance_period_label' => $configurationItem->maintenance_period_label,
                    'maintenance_date' => $configurationItem->maintenance_date ? $configurationItem->maintenance_date->format('d M Y') : null,
                    'is_maintenance_overdue' => $configurationItem->isMaintenanceOverdue(),
                    'can_start_maintenance' => $configurationItem->canStartMaintenance(),
                    'should_show_maintenance_button' => $configurationItem->shouldShowMaintenanceButton(),
                    'notes' => $configurationItem->notes,
                    'created_at' => $configurationItem->created_at ? $configurationItem->created_at->format('d M Y H:i') : null,
                    'updated_at' => $configurationItem->updated_at ? $configurationItem->updated_at->format('d M Y H:i') : null,
                ];
            }

            return response()->json([
                'success' => true,
                'message' => 'Detail Configuration Item berhasil diambil',
                'data' => $data
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Asset tidak ditemukan'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Kesalahan server internal',
                'error' => config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan'
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/configuration-items",
     *     operationId="createConfigurationItem",
     *     tags={"Configuration Items"},
     *     security={{"bearerAuth":{}}},
     *     summary="Membuat Configuration Item baru dari data Asset",
     *     description="Membuat configuration item baru berdasarkan data asset yang sudah ada. Maintenance period akan diatur saat update oleh user role admin dinas.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"asset_id", "status"},
     *             @OA\Property(property="name", type="string", example="CI Laptop Staff 01", description="Nama CI (opsional)"),
     *             @OA\Property(property="asset_id", type="integer", example=101, description="ID Asset (wajib)"),
     *             @OA\Property(property="status", type="string", enum={"active", "standby", "retired", "maintenance"}, example="active", description="Status CI"),
     *             @OA\Property(property="hostname", type="string", example="laptop-staff-01", description="Hostname"),
     *             @OA\Property(property="ip_address", type="string", example="192.168.1.101", description="Alamat IP"),
     *             @OA\Property(property="mac_address", type="string", example="00:11:22:33:44:55", description="MAC Address"),
     *             @OA\Property(property="os_type", type="string", enum={"windows", "linux", "other"}, example="windows", description="Tipe OS"),
     *             @OA\Property(property="os_version", type="string", example="Windows 11 Pro", description="Versi OS"),
     *             @OA\Property(property="cpu", type="string", example="Intel Core i5-11400", description="Spesifikasi CPU"),
     *             @OA\Property(property="ram_gb", type="integer", example=8, description="RAM dalam GB"),
     *             @OA\Property(property="storage_gb", type="integer", example=512, description="Storage dalam GB"),
     *             @OA\Property(property="notes", type="string", example="Catatan khusus untuk CI ini", description="Catatan")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Configuration Item berhasil dibuat",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Configuration Item berhasil dibuat"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validasi gagal"),
     *     @OA\Response(response=409, description="CI sudah ada untuk asset ini")
     * )
     */
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'nullable|string|max:255',
                'asset_id' => 'required|exists:arise.assets,id',
                'status' => 'required|in:active,standby,retired,maintenance',
                'hostname' => 'nullable|string|max:255',
                'ip_address' => 'nullable|ip',
                'mac_address' => 'nullable|string|max:17',
                'os_type' => 'nullable|in:windows,linux,other',
                'os_version' => 'nullable|string|max:255',
                'cpu' => 'nullable|string|max:255',
                'ram_gb' => 'nullable|integer|min:0',
                'storage_gb' => 'nullable|integer|min:0',
                'notes' => 'nullable|string',
            ]);

            DB::beginTransaction();

            // Check if CI record already exists
            $existingCI = ConfigurationItem::where('asset_id', $validated['asset_id'])->first();
            if ($existingCI) {
                return response()->json([
                    'success' => false,
                    'message' => 'Configuration Item sudah ada untuk asset ini'
                ], 409);
            }

            // Get asset data from Arise database to validate and get dinas_id
            $asset = Asset::on('arise')->with('unitKerja')->findOrFail($validated['asset_id']);
            $dinasId = $asset->unitKerja ? $asset->unitKerja->dinas_id : null;

            // Create Configuration Item (maintenance_period akan diset saat update)
            $configurationItem = ConfigurationItem::create([
                'name' => $validated['name'],
                'asset_id' => $validated['asset_id'],
                'dinas_id' => $dinasId,
                'status' => $validated['status'],
                'hostname' => $validated['hostname'],
                'ip_address' => $validated['ip_address'],
                'mac_address' => $validated['mac_address'],
                'os_type' => $validated['os_type'],
                'os_version' => $validated['os_version'],
                'cpu' => $validated['cpu'],
                'ram_gb' => $validated['ram_gb'],
                'storage_gb' => $validated['storage_gb'],
                'notes' => $validated['notes'],
                'created_by' => Auth::id(),
                'updated_by' => Auth::id(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Configuration Item berhasil dibuat',
                'data' => [
                    'id' => $configurationItem->id,
                    'asset_id' => $configurationItem->asset_id,
                    'status' => $configurationItem->status
                ]
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Kesalahan server internal',
                'error' => config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan'
            ], 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/configuration-items/{assetId}",
     *     operationId="updateConfigurationItem",
     *     tags={"Configuration Items"},
     *     security={{"bearerAuth":{}}},
     *     summary="Memperbarui Configuration Item",
     *     description="Memperbarui data configuration item berdasarkan asset ID. Field maintenance_period hanya dapat diubah oleh user dengan role admin dinas .",
     *     @OA\Parameter(
     *         name="assetId",
     *         in="path",
     *         description="ID Asset",
     *         required=true,
     *         @OA\Schema(type="integer", example=101)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"status"},
     *             @OA\Property(property="name", type="string", example="CI Laptop Staff 01 Updated"),
     *             @OA\Property(property="status", type="string", enum={"active", "standby", "retired", "maintenance"}, example="active"),
     *             @OA\Property(property="hostname", type="string", example="laptop-staff-01"),
     *             @OA\Property(property="ip_address", type="string", example="192.168.1.101"),
     *             @OA\Property(property="mac_address", type="string", example="00:11:22:33:44:55"),
     *             @OA\Property(property="os_type", type="string", enum={"windows", "linux", "other"}, example="windows"),
     *             @OA\Property(property="os_version", type="string", example="Windows 11 Pro"),
     *             @OA\Property(property="cpu", type="string", example="Intel Core i5-11400"),
     *             @OA\Property(property="ram_gb", type="integer", example=16),
     *             @OA\Property(property="storage_gb", type="integer", example=1024),
     *             @OA\Property(property="maintenance_period", type="string", enum={"weekly", "monthly"}, example="monthly", description="Hanya dapat diubah oleh user role Admin dinas. Akan otomatis dijadwalkan dengan menghindari conflict dengan RFC dan maintenance CI lain dari dinas yang sama."),
     *             @OA\Property(property="notes", type="string", example="Catatan yang diperbarui")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Configuration Item berhasil diperbarui",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Configuration Item berhasil diperbarui")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Configuration Item tidak ditemukan"),
     *     @OA\Response(response=422, description="Validasi gagal")
     * )
     */
    public function update(Request $request, $assetId)
    {
        try {
            // Validasi dasar
            $validationRules = [
                'name' => 'nullable|string|max:255',
                'status' => 'required|in:active,standby,retired,maintenance',
                'hostname' => 'nullable|string|max:255',
                'ip_address' => 'nullable|ip',
                'mac_address' => 'nullable|string|max:17',
                'os_type' => 'nullable|in:windows,linux,other',
                'os_version' => 'nullable|string|max:255',
                'cpu' => 'nullable|string|max:255',
                'ram_gb' => 'nullable|integer|min:0',
                'storage_gb' => 'nullable|integer|min:0',
                'notes' => 'nullable|string',
            ];

            // Cek jika user role OPD, baru boleh edit maintenance_period
            $user = Auth::user();
            if ($user && $user->hasRole('admin dinas')) {
                $validationRules['maintenance_period'] = 'nullable|in:weekly,monthly';
            }

            $validated = $request->validate($validationRules);

            DB::beginTransaction();

            $configurationItem = ConfigurationItem::where('asset_id', $assetId)->firstOrFail();

            // Get updated dinas_id from asset -> unit_kerja relationship
            $asset = Asset::on('arise')->with('unitKerja')->findOrFail($assetId);
            $dinasId = $asset->unitKerja ? $asset->unitKerja->dinas_id : null;

            $maintenanceDate = $configurationItem->maintenance_date;
            $newCalendarEvent = null;

            // Hanya proses maintenance_period jika user role admin dinas dan ada perubahan
            if (
                $user && $user->hasRole('admin dinas') && $request->has('maintenance_period') &&
                $request->maintenance_period !== $configurationItem->maintenance_period &&
                $request->maintenance_period
            ) {

                // Calculate initial maintenance_date
                $initialMaintenanceDate = match ($request->maintenance_period) {
                    'weekly' => now()->addWeeks(1),
                    'monthly' => now()->addMonths(1),
                    default => null,
                };

                if ($initialMaintenanceDate) {
                    // Cek conflict dengan schedule di change_calendar_events
                    $maintenanceDate = $this->findAvailableMaintenanceDate($initialMaintenanceDate, $dinasId, $configurationItem->id);

                    // Buat calendar event untuk maintenance ini
                    $newCalendarEvent = [
                        'ci_id' => $configurationItem->id,
                        'type' => 'maintenance',
                        'title' => 'Maintenance: ' . ($configurationItem->name ?: $configurationItem->hostname ?: 'CI #' . $configurationItem->id),
                        'description' => 'Scheduled maintenance for Configuration Item',
                        'jadwal_mulai' => $maintenanceDate->format('Y-m-d H:i:s'),
                        'jadwal_selesai' => $maintenanceDate->copy()->addHours(2)->format('Y-m-d H:i:s'), // Default 2 jam
                        'is_all_day' => false,
                        'dijadwalkan_oleh' => $user->name ?: $user->email,
                        'status' => 'scheduled',
                        'color' => '#ffc107', // Warning color untuk maintenance
                    ];
                }
            }

            // Update configuration item
            $updateData = [
                'name' => $validated['name'],
                'dinas_id' => $dinasId,
                'status' => $validated['status'],
                'hostname' => $validated['hostname'],
                'ip_address' => $validated['ip_address'],
                'mac_address' => $validated['mac_address'],
                'os_type' => $validated['os_type'],
                'os_version' => $validated['os_version'],
                'cpu' => $validated['cpu'],
                'ram_gb' => $validated['ram_gb'],
                'storage_gb' => $validated['storage_gb'],
                'notes' => $validated['notes'],
                'updated_by' => Auth::id(),
            ];

            // Hanya update maintenance jika user OPD
            if ($user && $user->hasRole('admin dinas') && $request->has('maintenance_period')) {
                $updateData['maintenance_period'] = $validated['maintenance_period'];
                if ($maintenanceDate) {
                    $updateData['maintenance_date'] = $maintenanceDate->format('Y-m-d');
                }
            }

            $configurationItem->update($updateData);

            // Insert ke change_calendar_events jika ada jadwal maintenance baru
            if ($newCalendarEvent) {
                ChangeCalendarEvent::create($newCalendarEvent);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Configuration Item berhasil diperbarui'
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Configuration Item tidak ditemukan'
            ], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Kesalahan server internal',
                'error' => config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan'
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/configuration-items/search",
     *     operationId="searchConfigurationItems",
     *     tags={"Configuration Items"},
     *     security={{"bearerAuth":{}}},
     *     summary="Mencari Configuration Items untuk patch management",
     *     description="Mencari configuration items dengan berbagai filter untuk keperluan patch management",
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Pencarian berdasarkan nama, hostname, atau IP address",
     *         required=false,
     *         @OA\Schema(type="string", example="laptop")
     *     ),
     *     @OA\Parameter(
     *         name="type",
     *         in="query",
     *         description="Filter berdasarkan tipe OS",
     *         required=false,
     *         @OA\Schema(type="string", enum={"windows", "linux", "other"}, example="windows")
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         description="Filter berdasarkan status",
     *         required=false,
     *         @OA\Schema(type="string", enum={"active", "standby", "retired", "maintenance"}, example="active")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Jumlah item per halaman",
     *         required=false,
     *         @OA\Schema(type="integer", example=50, minimum=1, maximum=100)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Hasil pencarian berhasil",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Hasil pencarian Configuration Items"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=1),
     *                     @OA\Property(property="name", type="string", nullable=true, example="CI Laptop Staff 01"),
     *                     @OA\Property(property="asset_id", type="integer", example=101),
     *                     @OA\Property(property="status", type="string", example="active"),
     *                     @OA\Property(property="hostname", type="string", nullable=true, example="laptop-staff-01"),
     *                     @OA\Property(property="ip_address", type="string", nullable=true, example="192.168.1.101"),
     *                     @OA\Property(property="mac_address", type="string", nullable=true, example="00:11:22:33:44:55"),
     *                     @OA\Property(property="os_type", type="string", nullable=true, example="windows"),
     *                     @OA\Property(property="os_version", type="string", nullable=true, example="Windows 11 Pro"),
     *                     @OA\Property(property="cpu", type="string", nullable=true, example="Intel Core i5"),
     *                     @OA\Property(property="ram_gb", type="integer", nullable=true, example=8),
     *                     @OA\Property(property="storage_gb", type="integer", nullable=true, example=512),
     *                     @OA\Property(property="maintenance_period", type="string", nullable=true, example="monthly"),
     *                     @OA\Property(property="maintenance_date", type="string", nullable=true, example="2025-12-15T00:00:00.000000Z"),
     *                     @OA\Property(property="notes", type="string", nullable=true, example="Catatan maintenance"),
     *                     @OA\Property(property="created_at", type="string", example="2025-12-05T10:00:00.000000Z"),
     *                     @OA\Property(property="updated_at", type="string", example="2025-12-05T10:00:00.000000Z"),
     *                     @OA\Property(property="created_by", type="integer", nullable=true, example=1),
     *                     @OA\Property(property="updated_by", type="integer", nullable=true, example=1),
     *                     @OA\Property(property="dinas_id", type="integer", nullable=true, example=1)
     *                 )
     *             ),
     *             @OA\Property(
     *                 property="pagination",
     *                 type="object",
     *                 @OA\Property(property="current_page", type="integer", example=1),
     *                 @OA\Property(property="total", type="integer", example=25),
     *                 @OA\Property(property="per_page", type="integer", example=50),
     *                 @OA\Property(property="last_page", type="integer", example=1)
     *             )
     *         )
     *     )
     * )
     */
    public function search(Request $request)
    {
        try {
            $validated = $request->validate([
                'search' => 'nullable|string|max:255',
                'type' => 'nullable|in:windows,linux,other',
                'status' => 'nullable|in:active,standby,retired,maintenance',
                'per_page' => 'nullable|integer|min:1|max:100'
            ]);

            $query = ConfigurationItem::query();

            // Search by name, hostname, or IP
            if ($request->filled('search')) {
                $search = $validated['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('hostname', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%");
                });
            }

            // Filter by type (OS type)
            if ($request->filled('type')) {
                $query->where('os_type', $validated['type']);
            }

            // Filter by status
            if ($request->filled('status')) {
                $query->where('status', $validated['status']);
            }

            $perPage = $validated['per_page'] ?? 50;
            $configurationItems = $query->active()->paginate($perPage);

            return response()->json([
                'success' => true,
                'message' => 'Hasil pencarian Configuration Items',
                'data' => $configurationItems->items(),
                'pagination' => [
                    'current_page' => $configurationItems->currentPage(),
                    'total' => $configurationItems->total(),
                    'per_page' => $configurationItems->perPage(),
                    'last_page' => $configurationItems->lastPage(),
                ]
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Kesalahan server internal',
                'error' => config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan'
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/configuration-items/{assetId}/maintenance",
     *     operationId="recordMaintenanceConfigurationItem",
     *     tags={"Configuration Items"},
     *     security={{"bearerAuth":{}}},
     *     summary="Mencatat maintenance Configuration Item",
     *     description="Mencatat pelaksanaan maintenance dan memperbarui jadwal maintenance berikutnya",
     *     @OA\Parameter(
     *         name="assetId",
     *         in="path",
     *         description="ID Asset",
     *         required=true,
     *         @OA\Schema(type="integer", example=101)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             required={"start_time"},
     *             @OA\Property(property="start_time", type="string", format="date-time", example="2025-12-04T09:00:00", description="Waktu mulai maintenance"),
     *             @OA\Property(property="end_time", type="string", format="date-time", example="2025-12-04T11:00:00", description="Waktu selesai maintenance (opsional)"),
     *             @OA\Property(property="notes", type="string", example="Maintenance rutin bulanan", description="Catatan maintenance")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Maintenance berhasil dicatat",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Maintenance berhasil dicatat")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Configuration Item tidak ditemukan"),
     *     @OA\Response(response=422, description="Validasi gagal")
     * )
     */
    public function recordMaintenance(Request $request, $assetId)
    {
        try {
            $validated = $request->validate([
                'start_time' => 'required|date',
                'end_time' => 'nullable|date|after:start_time',
                'notes' => 'nullable|string',
            ]);

            DB::beginTransaction();

            // Get Configuration Item
            $configurationItem = ConfigurationItem::where('asset_id', $assetId)->firstOrFail();

            // Auto-detect type_maintenance based on date comparison
            $startDate = \Carbon\Carbon::parse($validated['start_time'])->format('Y-m-d');
            $maintenanceDateStr = $configurationItem->maintenance_date ? $configurationItem->maintenance_date->format('Y-m-d') : null;
            $isPeriodicMaintenance = $maintenanceDateStr && $startDate === $maintenanceDateStr;
            $maintenanceType = $isPeriodicMaintenance ? 'periode' : 'insidental';

            // Create maintenance record with auto-filled type_maintenance
            $maintenance = $configurationItem->maintenances()->create([
                'start_time' => $validated['start_time'],
                'end_time' => $validated['end_time'],
                'notes' => $validated['notes'],
                'type_maintenance' => $maintenanceType,
            ]);

            // If periodic maintenance with maintenance_period, update next schedule and create calendar event
            if ($isPeriodicMaintenance && $configurationItem->maintenance_period) {
                $nextMaintenanceDate = match ($configurationItem->maintenance_period) {
                    'weekly' => now()->addWeeks(1),
                    'monthly' => now()->addMonths(1),
                    default => null,
                };

                if ($nextMaintenanceDate) {
                    // Check for conflict with existing schedule
                    $asset = Asset::on('arise')->with('unitKerja')->findOrFail($assetId);
                    $dinasId = $asset->unitKerja ? $asset->unitKerja->dinas_id : null;

                    $availableDate = $this->findAvailableMaintenanceDate($nextMaintenanceDate, $dinasId, $configurationItem->id);

                    // Create calendar event for next maintenance
                    $user = Auth::user();
                    ChangeCalendarEvent::create([
                        'ci_id' => $configurationItem->id,
                        'type' => 'maintenance',
                        'title' => 'Maintenance: ' . ($configurationItem->name ?: $configurationItem->hostname ?: 'CI #' . $configurationItem->id),
                        'description' => 'Scheduled maintenance for Configuration Item',
                        'jadwal_mulai' => $availableDate->format('Y-m-d H:i:s'),
                        'jadwal_selesai' => $availableDate->copy()->addHours(2)->format('Y-m-d H:i:s'),
                        'is_all_day' => false,
                        'dijadwalkan_oleh' => $user->name ?: $user->email,
                        'status' => 'scheduled',
                        'color' => '#ffc107',
                    ]);

                    // Update next maintenance date
                    $configurationItem->update([
                        'status' => 'active',
                        'maintenance_date' => $availableDate->format('Y-m-d'),
                        'updated_by' => Auth::id(),
                    ]);
                }
            } else {
                // For insidental maintenance, just update status to active
                $configurationItem->update([
                    'status' => 'active',
                    'updated_by' => Auth::id(),
                ]);
            }

            DB::commit();

            $message = $isPeriodicMaintenance
                ? 'Maintenance periode berhasil dicatat. Jadwal maintenance berikutnya telah diperbarui.'
                : 'Maintenance insidental berhasil dicatat.';

            return response()->json([
                'success' => true,
                'message' => $message
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Configuration Item tidak ditemukan'
            ], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Kesalahan server internal',
                'error' => config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan'
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/configuration-items/{assetId}/start-maintenance",
     *     operationId="startMaintenanceConfigurationItem",
     *     tags={"Configuration Items"},
     *     security={{"bearerAuth":{}}},
     *     summary="Memulai maintenance insidental",
     *     description="Mengubah status Configuration Item menjadi maintenance untuk maintenance insidental",
     *     @OA\Parameter(
     *         name="assetId",
     *         in="path",
     *         description="ID Asset",
     *         required=true,
     *         @OA\Schema(type="integer", example=101)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Maintenance berhasil dimulai",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Status CI berhasil diubah ke Maintenance")
     *         )
     *     ),
     *     @OA\Response(response=400, description="CI sudah dalam status maintenance"),
     *     @OA\Response(response=404, description="Configuration Item tidak ditemukan")
     * )
     */
    public function startMaintenance($assetId)
    {
        try {
            DB::beginTransaction();

            // Get Configuration Item
            $configurationItem = ConfigurationItem::where('asset_id', $assetId)->firstOrFail();

            // Check if already in maintenance
            if ($configurationItem->status === ConfigurationItem::STATUS_MAINTENANCE) {
                return response()->json([
                    'success' => false,
                    'message' => 'Configuration Item sudah dalam status maintenance'
                ], 400);
            }

            // Update status to maintenance
            $configurationItem->update([
                'status' => ConfigurationItem::STATUS_MAINTENANCE,
                'updated_by' => Auth::id(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Status CI berhasil diubah ke Maintenance. Silakan catat detail maintenance.'
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Configuration Item tidak ditemukan'
            ], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Kesalahan server internal',
                'error' => config('app.debug') ? $e->getMessage() : 'Terjadi kesalahan'
            ], 500);
        }
    }


    /**
     * Find available maintenance date to avoid conflicts
     */
    private function findAvailableMaintenanceDate($initialDate, $dinasId, $ciId)
    {
        $checkDate = $initialDate->copy();
        $maxAttempts = 30; // Max 30 hari ke depan
        $attempt = 0;

        while ($attempt < $maxAttempts) {
            // Cek conflict dengan RFC atau maintenance CI dari dinas yang sama
            $hasConflict = ChangeCalendarEvent::where(function ($query) use ($checkDate, $dinasId, $ciId) {
                $query->whereDate('jadwal_mulai', $checkDate->format('Y-m-d'))
                    ->orWhereDate('jadwal_selesai', $checkDate->format('Y-m-d'));
            })
                ->where(function ($query) use ($dinasId, $ciId) {
                    // Conflict dengan RFC (change_management_id tidak null)
                    $query->whereNotNull('change_management_id')
                        // Atau conflict dengan maintenance CI dari dinas yang sama (bukan CI yang sama)
                        ->orWhere(function ($subQuery) use ($dinasId, $ciId) {
                            $subQuery->whereNotNull('ci_id')
                                ->where('ci_id', '!=', $ciId)
                                ->where('type', 'maintenance')
                                ->whereHas('configurationItem', function ($ciQuery) use ($dinasId) {
                                    $ciQuery->where('dinas_id', $dinasId);
                                });
                        });
                })
                ->exists();

            if (!$hasConflict) {
                return $checkDate;
            }

            // Jika ada conflict, coba hari berikutnya
            $checkDate->addDay();
            $attempt++;
        }

        // Jika tidak ketemu dalam 30 hari, kembalikan tanggal asli
        return $initialDate;
    }
}
