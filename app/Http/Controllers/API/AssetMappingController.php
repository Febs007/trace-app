<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Asset;
use App\Models\ConfigurationItem;
use App\Models\CiRelation;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(
 *     name="Asset Mapping",
 *     description="Endpoint API untuk mengelola pemetaan asset dan configuration items"
 * )
 */
class AssetMappingController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:api']);
        // restrict write actions to diskominfo where appropriate via middleware on routes if needed
    }


    /**
     * @OA\Get(
     *     path="/api/asset-mapping",
     *     operationId="getAssetMappingList",
     *     tags={"Asset Mapping"},
     *     security={{"bearerAuth":{}}},
     *     summary="Mendapatkan daftar Configuration Items dengan informasi asset dan status relasi",
     *     description="Mengambil daftar Configuration Items dengan paginasi, fitur pencarian, informasi asset terkait, dan status relasi (Parent/Child/Belum direlasikan). Status relasi ditentukan berdasarkan nilai is_parent dan is_child: jika keduanya 0 maka 'Belum direlasikan', jika is_parent=1 maka 'Parent', jika is_child=1 maka 'Child', jika keduanya=1 maka 'Parent & Child'",
     *     @OA\Parameter(
     *         name="q",
     *         in="query",
     *         description="Kata kunci pencarian untuk nama asset, hostname, atau alamat IP",
     *         required=false,
     *         @OA\Schema(type="string", example="laptop")
     *     ),
     *     @OA\Parameter(
     *         name="page",
     *         in="query",
     *         description="Nomor halaman untuk paginasi (mulai dari 1)",
     *         required=false,
     *         @OA\Schema(type="integer", example=1, minimum=1)
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Jumlah item per halaman (maksimal 100)",
     *         required=false,
     *         @OA\Schema(type="integer", example=20, minimum=1, maximum=100)
     *     ),
     *     @OA\Parameter(
     *         name="category",
     *         in="query",
     *         description="Filter berdasarkan kategori asset: Configuration Item (CI yang sudah dikonfigurasi), Inventaris Asset (asset inventaris), atau All (semua)",
     *         required=false,
     *         @OA\Schema(type="string", enum={"Configuration Item", "Inventaris Asset", "All"})
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful response",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(
     *                 property="success",
     *                 type="boolean",
     *                 example=true
     *             ),
     *             @OA\Property(
     *                 property="message",
     *                 type="string",
     *                 example="Data pemetaan asset berhasil diambil"
     *             ),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="items",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="id", type="integer", example=1, description="ID unik Configuration Item"),
     *                         @OA\Property(property="type", type="string", example="Configuration Item", description="Tipe asset (Configuration Item atau Inventaris Asset)"),
     *                         @OA\Property(property="name", type="string", example="Monitor Gaming Asus", description="Nama asset atau hostname CI"),
     *                         @OA\Property(property="dinas", type="string", example="Dinas Pendidikan", description="Nama dinas pemilik asset"),
     *                         @OA\Property(property="lokasi", type="string", example="Ruang Server 1-2", description="Lokasi atau ruangan tempat asset berada"),
     *                         @OA\Property(property="date", type="string", example="5 Des 2025", description="Tanggal pembuatan Configuration Item"),
     *                         @OA\Property(property="hostname", type="string", nullable=true, example="laptop-staff-01", description="Hostname atau nama host CI"),
     *                         @OA\Property(property="ip_address", type="string", nullable=true, example="192.168.1.101", description="Alamat IP Configuration Item"),
     *                         @OA\Property(property="status", type="string", example="active", description="Status operasional CI (active, standby, retired, maintenance)"),
     *                         @OA\Property(property="tipe_hierarki", type="string", example="Parent", description="Status relasi CI: 'Belum direlasikan' jika is_parent=0 dan is_child=0, 'Parent' jika is_parent=1, 'Child' jika is_child=1, 'Parent & Child' jika keduanya=1"),
     *                         @OA\Property(property="children_count", type="integer", example=2, description="Jumlah CI child yang berelasi dengan CI ini sebagai parent"),
     *                         @OA\Property(property="parent_count", type="integer", example=1, description="Jumlah CI parent yang berelasi dengan CI ini sebagai child"),
     *                         @OA\Property(property="is_parent", type="boolean", example=false, description="Flag apakah CI ini berfungsi sebagai parent (memiliki child)"),
     *                         @OA\Property(property="is_child", type="boolean", example=true, description="Flag apakah CI ini berfungsi sebagai child (memiliki parent)"),
     *                         @OA\Property(property="asset_id", type="integer", nullable=true, example=101, description="ID asset terkait dari database Arise"),
     *                         @OA\Property(property="kategori", type="string", nullable=true, example="Ti", description="Kategori asset (Ti/Non-Ti)"),
     *                         @OA\Property(property="updated_at", type="string", nullable=true, example="05 Dec 2025 14:30", description="Tanggal dan waktu pembaruan terakhir CI")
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
     *     @OA\Response(
     *         response=400,
     *         description="Permintaan tidak valid",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Parameter yang diberikan tidak valid"),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Kesalahan server",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Kesalahan server internal")
     *         )
     *     )
     * )
     */
    public function index(Request $request)
    {
        try {
            // Validate request parameters
            $validated = $request->validate([
                'q' => 'nullable|string|max:255',
                'page' => 'nullable|integer|min:1',
                'per_page' => 'nullable|integer|min:1|max:100',
                'category' => 'nullable|string|in:Configuration Item,Inventaris Asset,All'
            ]);

            $q = $validated['q'] ?? null;
            $perPage = $validated['per_page'] ?? 20;
            $category = $validated['category'] ?? 'All';

            // Query configuration items with their asset information
            $query = ConfigurationItem::with(['asset'])
                ->select([
                    'configuration_items.*',
                    DB::raw('(SELECT COUNT(*) FROM ci_relation WHERE source_ci_id = configuration_items.id AND source_ci_type = "configuration_item") as children_count'),
                    DB::raw('(SELECT COUNT(*) FROM ci_relation WHERE target_ci_id = configuration_items.id AND target_ci_type = "configuration_item") as parent_count')
                ]);

            // Apply search filter
            if ($q) {
                $query->where(function ($subQuery) use ($q) {
                    $subQuery->where('hostname', 'like', "%{$q}%")
                        ->orWhere('ip_address', 'like', "%{$q}%")
                        ->orWhere('name', 'like', "%{$q}%"); // Search by CI name instead of asset name
                });
            }

            // Apply category filter if not "All"
            if ($category !== 'All') {
                // For now, we'll treat all ConfigurationItems as "Configuration Item"
                // You can extend this logic based on your specific categorization needs
                if ($category === 'Inventaris Asset') {
                    // Filter for items that are not configuration items (if you have such distinction)
                    // This is a placeholder - adjust based on your actual data model
                    $query->where('type', '!=', 'configuration_item');
                }
            }

            $configurationItems = $query->orderBy('configuration_items.id', 'desc')->paginate($perPage);

            // Transform data for mobile app format
            $items = $configurationItems->map(function ($item) {
                $asset = $item->asset;

                // Tentukan status relasi berdasarkan is_parent dan is_child
                $statusRelasi = 'Belum direlasikan';
                if ($item->is_parent == 1) {
                    $statusRelasi = 'Parent';
                } elseif ($item->is_child == 1) {
                    $statusRelasi = 'Child';
                }

                return [
                    'id' => $item->id,
                    'type' => 'Configuration Item', // Based on your UI, this seems to be the category
                    'name' => $asset ? $asset->nama_asset : ($item->hostname ?? "CI-{$item->id}"),
                    'dinas' => 'Dinas Pendidikan', // Placeholder - since dinas data is in arise db
                    'lokasi' => $item->location ?? 'Ruang Server 1-2', // Default or from your location field
                    'date' => $item->created_at ? $item->created_at->format('d M Y') : null,
                    'hostname' => $item->hostname,
                    'ip_address' => $item->ip_address,
                    'status' => $item->status ?? 'active',
                    'tipe_hierarki' => $statusRelasi,
                    'children_count' => (int) $item->children_count,
                    'parent_count' => (int) $item->parent_count,
                    'is_parent' => (bool) $item->is_parent,
                    'is_child' => (bool) $item->is_child,
                    // Additional fields that might be useful for mobile app
                    'asset_id' => $asset ? $asset->id : null,
                    'kategori' => $asset ? $asset->kategori : null,
                    'updated_at' => $item->updated_at ? $item->updated_at->format('d M Y H:i') : null,
                ];
            });            // Prepare pagination info
            $paginationInfo = [
                'current_page' => $configurationItems->currentPage(),
                'last_page' => $configurationItems->lastPage(),
                'per_page' => $configurationItems->perPage(),
                'total' => $configurationItems->total(),
                'from' => $configurationItems->firstItem(),
                'to' => $configurationItems->lastItem(),
                'has_more_pages' => $configurationItems->hasMorePages(),
                'next_page_url' => $configurationItems->nextPageUrl(),
                'prev_page_url' => $configurationItems->previousPageUrl(),
            ];

            return response()->json([
                'success' => true,
                'message' => 'Data pemetaan asset berhasil diambil',
                'data' => [
                    'items' => $items,
                    'pagination' => $paginationInfo,
                    'filters' => [
                        'search' => $q,
                        'category' => $category,
                        'available_categories' => ['All', 'Configuration Item', 'Inventaris Asset']
                    ]
                ]
            ], 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid parameters provided',
                'errors' => $e->errors()
            ], 400);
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
     *     path="/api/asset-mapping/{id}",
     *     operationId="getAssetMappingDetail",
     *     tags={"Asset Mapping"},
     *     security={{"bearerAuth":{}}},
     *     summary="Mendapatkan detail Configuration Item dengan relasi",
     *     description="Mengambil informasi detail tentang Configuration Item termasuk parent, children, dan candidate parents",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID Configuration Item",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Response berhasil",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Detail asset berhasil diambil"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="hostname", type="string", example="laptop-staff-01"),
     *                 @OA\Property(property="ip_address", type="string", example="192.168.1.101"),
     *                 @OA\Property(property="status", type="string", example="active"),
     *                 @OA\Property(property="is_parent", type="boolean", example=false),
     *                 @OA\Property(property="is_child", type="boolean", example=true),
     *                 @OA\Property(property="children_count", type="integer", example=0),
     *                 @OA\Property(property="status_relasi", type="string", example="Parent"),
     *                 @OA\Property(property="asset", type="object"),
     *                 @OA\Property(property="parents", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="children", type="array", @OA\Items(type="object")),
     *                 @OA\Property(property="candidate_parents", type="array", @OA\Items(type="object"))
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Configuration Item tidak ditemukan"
     *     )
     * )
     */
    public function show($id)
    {
        try {
            // Load the configuration item with asset and relation information
            $configurationItem = ConfigurationItem::with([
                'asset',
                'parentRelations.sourceCi.asset',
                'childRelations.targetCi.asset'
            ])->findOrFail($id);

            // Prepare candidate parents: configuration items with is_parent = 1, excluding this node and its descendants
            $candidateParents = ConfigurationItem::where('is_parent', true)
                ->where('id', '!=', $id)
                ->with('asset')
                ->get();

            // Get existing parent and children for display
            $parents = $configurationItem->parents()->with('asset')->get();
            $children = $configurationItem->children()->with('asset')->get();

            // Status Relasi 
            $statusRelasi = 'Belum direlasikan';
            if ($configurationItem->is_parent == 1) {
                $statusRelasi = 'Parent';
            } elseif ($configurationItem->is_child == 1) {
                $statusRelasi = 'Child';
            }


            // Transform data for API response
            $data = [
                'id' => $configurationItem->id,
                'nama' => $configurationItem->name,
                'ip_address' => $configurationItem->ip_address,
                'status' => $configurationItem->status,
                'location' => $configurationItem->location,
                'is_parent' => (bool) $configurationItem->is_parent,
                'is_child' => (bool) $configurationItem->is_child,
                'child_count' => $configurationItem->children()->count(),
                'tipe_hierarki' => $statusRelasi,
                'created_at' => $configurationItem->created_at ? $configurationItem->created_at->format('d M Y H:i') : null,
                'updated_at' => $configurationItem->updated_at ? $configurationItem->updated_at->format('d M Y H:i') : null,
                'asset' => $configurationItem->asset ? [
                    'id' => $configurationItem->asset->id,
                    'nama_asset' => $configurationItem->asset->nama_asset,
                    'kategori' => $configurationItem->asset->kategori,
                    'dinas' => $configurationItem->asset->Unitkerja->dinas->nama ?? null,
                ] : null,
                // Each child has at most one parent — return a single parent object or null
                'parent' => ($parents->isNotEmpty() ? (function ($p) {
                    $par = $p->first();
                    $relationTypeLabel = '';
                    if ($par->pivot->relation_type == 'contains') {
                        $relationTypeLabel = 'Berisi (Contains)';
                    } elseif ($par->pivot->relation_type == 'depends_on') {
                        $relationTypeLabel = 'Bergantung pada (Depends On)';
                    } elseif ($par->pivot->relation_type == 'connected_to') {
                        $relationTypeLabel = 'Terhubung dengan (Connected To)';
                    }
                    return [
                        'id' => $par->id,
                        'hostname' => $par->hostname,
                        'ip_address' => $par->ip_address,
                        'asset_name' => $par->asset ? $par->asset->nama_asset : null,
                        'relation_type' => $par->pivot ? $relationTypeLabel : null
                    ];
                })($parents) : null),
                'children' => $children->map(function ($child) {
                    $relationTypeLabel = '';
                    if ($child->pivot->relation_type == 'contains') {
                        $relationTypeLabel = 'Berisi (Contains)';
                    } elseif ($child->pivot->relation_type == 'depends_on') {
                        $relationTypeLabel = 'Bergantung pada (Depends On)';
                    } elseif ($child->pivot->relation_type == 'connected_to') {
                        $relationTypeLabel = 'Terhubung dengan (Connected To)';
                    }
                    return [
                        'id' => $child->id,
                        'hostname' => $child->hostname,
                        'ip_address' => $child->ip_address,
                        'asset_name' => $child->asset ? $child->asset->nama_asset : null,
                        'relation_type' => $child->pivot ? $relationTypeLabel : null
                    ];
                }),
                'candidate_parents' => $candidateParents->map(function ($candidate) {
                    return [
                        'id' => $candidate->id,
                        'hostname' => $candidate->hostname,
                        'ip_address' => $candidate->ip_address,
                        'asset_name' => $candidate->asset ? $candidate->asset->nama_asset : null,
                    ];
                })
            ];

            return response()->json([
                'success' => true,
                'message' => 'Asset detail retrieved successfully',
                'data' => $data
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Configuration Item not found'
            ], 404);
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
     *     path="/api/asset-mapping/stats",
     *     operationId="getAssetMappingStats",
     *     tags={"Asset Mapping"},
     *     security={{"bearerAuth":{}}},
     *     summary="Mendapatkan statistik pemetaan asset",
     *     description="Mengambil ringkasan statistik untuk dashboard pemetaan asset",
     *     @OA\Response(
     *         response=200,
     *         description="Successful response",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Statistik berhasil diambil"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="total_items", type="integer", example=95),
     *                 @OA\Property(property="configuration_items", type="integer", example=75),
     *                 @OA\Property(property="inventaris_assets", type="integer", example=20),
     *                 @OA\Property(property="parent_items", type="integer", example=25),
     *                 @OA\Property(property="child_items", type="integer", example=50),
     *                 @OA\Property(property="orphan_items", type="integer", example=20)
     *             )
     *         )
     *     )
     * )
     */
    public function stats()
    {
        try {
            $stats = [
                'total_items' => ConfigurationItem::count(),
                'configuration_items' => ConfigurationItem::count(), // All are CI for now
                'inventaris_assets' => 0, // Placeholder
                'parent_items' => ConfigurationItem::where('is_parent', true)->count(),
                'child_items' => ConfigurationItem::where('is_child', true)->count(),
                'orphan_items' => ConfigurationItem::where('is_child', false)->where('is_parent', false)->count(),
            ];

            return response()->json([
                'success' => true,
                'message' => 'Statistics retrieved successfully',
                'data' => $stats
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
     * @OA\Post(
     *     path="/api/asset-mapping/{id}/promote",
     *     operationId="promoteAssetMapping",
     *     tags={"Asset Mapping"},
     *     security={{"bearerAuth":{}}},
     *     summary="Mengangkat Configuration Item menjadi parent",
     *     description="Mengatur flag is_parent menjadi true untuk configuration item",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID Configuration Item",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil diangkat menjadi parent",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Aset Berhasil Diubah Menjadi Parent"),
     *             @OA\Property(property="description", type="string", example="Aset ini sekarang berstatus sebagai parent dan bisa memiliki child."),
     * 
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Configuration Item tidak ditemukan"
     *     )
     * )
     */
    public function promote(Request $request, $id)
    {
        try {
            $configurationItem = ConfigurationItem::findOrFail($id);

            DB::transaction(function () use ($configurationItem) {
                $configurationItem->is_parent = true;
                $configurationItem->updated_by = auth()->id();
                $configurationItem->save();
            });

            return response()->json([
                'success' => true,
                'message' => 'Aset Berhasil Diubah Menjadi Parent',
                'description' => 'Aset ini sekarang berstatus sebagai parent dan bisa memiliki child.'
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Configuration Item not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/asset-mapping/{id}/demote",
     *     operationId="demoteAssetMapping",
     *     tags={"Asset Mapping"},
     *     security={{"bearerAuth":{}}},
     *     summary="Menurunkan Configuration Item dari status parent",
     *     description="Mengatur flag is_parent menjadi false untuk configuration item (hanya jika tidak memiliki children)",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID Configuration Item",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Berhasil diturunkan dari status parent",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Aset berhasil diturunkan dari status Parent"),
     *             @OA\Property(property="description", type="string", example="Aset ini sudah dihubungkan sebagai child dari parent yang dipilih.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Tidak dapat diturunkan - masih memiliki children",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=false),
     *             @OA\Property(property="message", type="string", example="Tidak dapat menurunkan status parent: masih memiliki turunan ke aset lain")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Configuration Item tidak ditemukan"
     *     )
     * )
     */
    public function demote(Request $request, $id)
    {
        try {
            $configurationItem = ConfigurationItem::lockForUpdate()->findOrFail($id);

            // Check if it has children
            $childrenCount = CiRelation::where('source_ci_id', $id)
                ->where('source_ci_type', 'configuration_item')
                ->count();

            if ($childrenCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak dapat menurunkan status parent: masih memiliki turunan ke aset lain'
                ], 400);
            }

            DB::transaction(function () use ($configurationItem) {
                $configurationItem->is_parent = false;
                $configurationItem->updated_by = auth()->id();
                $configurationItem->save();
            });

            return response()->json([
                'success' => true,
                'message' => 'Aset berhasil diturunkan dari status Parent',
                'description' => 'Aset ini sudah dihubungkan sebagai child dari parent yang dipilih.'
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Configuration Item not found'
            ], 404);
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
     *     path="/api/asset-mapping/{id}/graph",
     *     operationId="getAssetMappingGraph",
     *     tags={"Asset Mapping"},
     *     security={{"bearerAuth":{}}},
     *     summary="Mendapatkan data visualisasi grafik untuk configuration item",
     *     description="Mengambil data nodes dan edges untuk visualisasi relasi configuration item",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID Configuration Item",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Response berhasil",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Data grafik berhasil diambil"),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(
     *                     property="nodes",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(
     *                             property="data",
     *                             type="object",
     *                             @OA\Property(property="id", type="string", example="ci1"),
     *                             @OA\Property(property="label", type="string", example="Laptop-Staff-01"),
     *                             @OA\Property(property="type", type="string", example="configuration_item"),
     *                             @OA\Property(property="status", type="string", example="active")
     *                         )
     *                     )
     *                 ),
     *                 @OA\Property(
     *                     property="edges",
     *                     type="array",
     *                     @OA\Items(
     *                         type="object",
     *                         @OA\Property(
     *                             property="data",
     *                             type="object",
     *                             @OA\Property(property="source", type="string", example="ci1"),
     *                             @OA\Property(property="target", type="string", example="ci2"),
     *                             @OA\Property(property="type", type="string", example="contains")
     *                         )
     *                     )
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Configuration Item tidak ditemukan"
     *     )
     * )
     */
    public function graph($id)
    {
        try {
            $configurationItem = ConfigurationItem::with(['asset'])->findOrFail($id);

            $nodes = [];
            $edges = [];

            // helper to produce label from Configuration Item
            $labelFor = function ($ci) {
                if (!$ci) return null;
                return $ci->asset ? $ci->asset->nama_asset : ($ci->hostname ?? "CI-{$ci->id}");
            };

            // include self id in list
            $nodeIds = [$configurationItem->id];

            // collect parent-child relationships through CiRelation
            $relations = CiRelation::where(function ($q) use ($configurationItem) {
                $q->where('source_ci_id', $configurationItem->id)
                    ->where('source_ci_type', 'configuration_item');
            })
                ->orWhere(function ($q) use ($configurationItem) {
                    $q->where('target_ci_id', $configurationItem->id)
                        ->where('target_ci_type', 'configuration_item');
                })
                ->get();

            foreach ($relations as $relation) {
                // Add connected CI IDs to nodeIds
                if ($relation->source_ci_type === 'configuration_item') {
                    $nodeIds[] = $relation->source_ci_id;
                }
                if ($relation->target_ci_type === 'configuration_item') {
                    $nodeIds[] = $relation->target_ci_id;
                }

                // Add edge
                $edges[] = [
                    'data' => [
                        'source' => 'ci' . $relation->source_ci_id,
                        'target' => 'ci' . $relation->target_ci_id,
                        'type' => $relation->relation_type
                    ]
                ];
            }

            // load Configuration Item rows for all referenced ids (unique)
            $nodeIds = array_values(array_unique(array_filter($nodeIds)));
            if (!empty($nodeIds)) {
                $configurationItems = ConfigurationItem::whereIn('id', $nodeIds)->with('asset')->get()->keyBy('id');
                foreach ($nodeIds as $nid) {
                    $ci = $configurationItems->get($nid);
                    if ($ci) {
                        $nodes[] = [
                            'data' => [
                                'id' => 'ci' . $ci->id,
                                'label' => $labelFor($ci),
                                'type' => 'configuration_item',
                                'status' => $ci->status
                            ]
                        ];
                    } else {
                        // fallback lightweight node
                        $nodes[] = [
                            'data' => [
                                'id' => 'ci' . $nid,
                                'label' => 'CI #' . $nid,
                                'type' => 'configuration_item'
                            ]
                        ];
                    }
                }
            }

            // dedupe nodes by id
            $unique = [];
            $nodesDedup = [];
            foreach ($nodes as $n) {
                $idn = $n['data']['id'];
                if (!isset($unique[$idn])) {
                    $unique[$idn] = true;
                    $nodesDedup[] = $n;
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Graph data retrieved successfully',
                'data' => [
                    'nodes' => $nodesDedup,
                    'edges' => $edges
                ]
            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Configuration Item not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Internal server error',
                'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong'
            ], 500);
        }
    }



    /**
     * @OA\Post(
     *     path="/api/asset-mapping/{id}/reparent",
     *     operationId="reparentAssetMapping",
     *     tags={"Asset Mapping"},
     *     security={{"bearerAuth":{}}},
     *     summary="Menerapkan operasi reparent",
     *     description="Menerapkan perubahan reparenting pada configuration item",
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         description="ID Configuration Item",
     *         required=true,
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             type="object",
             @OA\Property(property="parent_id", type="integer", example=2, description="ID parent baru (null untuk orphan)"),
             @OA\Property(property="relation_type", type="string", example="contains", description="Tipe relasi")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Operasi reparent berhasil",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Aset Direlasikan ke Parent"),
     *             @OA\Property(property="description", type="string", example="Aset ini sudah dihubungkan sebagai child dari parent yang dipilih.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Configuration Item tidak ditemukan"
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Kesalahan validasi"
     *     )
     * )
     */
    public function reparent(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'parent_id' => 'nullable|integer',
                'relation_type' => 'nullable|string|required_with:parent_id',
            ]);

            $configurationItem = ConfigurationItem::findOrFail($id);
            $parentId = $validated['parent_id'] ?? null;
            $relationType = $validated['relation_type'] ?? null;
            $userId = auth()->id();

            DB::transaction(function () use ($id, $parentId, $relationType, $userId) {
                // Remove existing parent relations if setting new parent
                if ($parentId) {
                    // Remove old parent relations
                    CiRelation::where('target_ci_id', $id)
                        ->where('target_ci_type', 'configuration_item')
                        ->delete();

                    // Create new parent relation
                    CiRelation::create([
                        'source_ci_id' => $parentId,
                        'source_ci_type' => 'configuration_item',
                        'target_ci_id' => $id,
                        'target_ci_type' => 'configuration_item',
                        'relation_type' => $relationType,
                        'created_by' => $userId,
                    ]);

                    // Update is_child flag
                    ConfigurationItem::where('id', $id)->update([
                        'is_child' => true,
                        'updated_by' => $userId
                    ]);

                    // Update parent's is_parent flag
                    ConfigurationItem::where('id', $parentId)->update([
                        'is_parent' => true,
                        'updated_by' => $userId
                    ]);
                } else {
                    // Remove all parent relations (orphan the CI)
                    CiRelation::where('target_ci_id', $id)
                        ->where('target_ci_type', 'configuration_item')
                        ->delete();

                    // Update is_child flag
                    ConfigurationItem::where('id', $id)->update([
                        'is_child' => false,
                        'updated_by' => $userId
                    ]);
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Aset Direlasikan ke Parent',
                'description' => 'Aset ini sudah dihubungkan sebagai child dari parent yang dipilih.'

            ], 200);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Configuration Item not found'
            ], 404);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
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
     *     path="/api/asset-mapping/parents",
     *     operationId="getAssetMappingParents",
     *     tags={"Asset Mapping"},
     *     security={{"bearerAuth":{}}},
     *     summary="Mendapatkan daftar Configuration Items yang berstatus parent",
     *     description="Mengambil daftar semua Configuration Items yang memiliki flag is_parent = true. Berguna untuk memilih calon parent saat melakukan reparent.",
     *     @OA\Parameter(
     *         name="q",
     *         in="query",
     *         description="Opsional: kata kunci pencarian pada hostname atau nama asset",
     *         required=false,
     *         @OA\Schema(type="string", example="server")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Daftar parent berhasil diambil",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="success", type="boolean", example=true),
     *             @OA\Property(property="message", type="string", example="Candidate parents retrieved"),
     *             @OA\Property(
     *                 property="data",
     *                 type="array",
     *                 @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id", type="integer", example=2),
     *                     @OA\Property(property="hostname", type="string", example="ci-parent-01"),
     *                     @OA\Property(property="ip_address", type="string", example="192.168.1.10"),
     *                     @OA\Property(property="asset_name", type="string", example="Server DB")
     *                 )
     *             )
     *         )
     *     )
     * )
     */
    public function parents(Request $request)
    {
        try {
            $q = $request->query('q');

            $query = ConfigurationItem::where('is_parent', true)->with('asset');

            if ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('hostname', 'like', "%{$q}%")
                        ->orWhere('ip_address', 'like', "%{$q}%");
                });
            }

            $candidateParents = $query->get();

            $data = $candidateParents->map(function ($ci) {
                return [
                    'id' => $ci->id,
                    'hostname' => $ci->hostname,
                    'ip_address' => $ci->ip_address,
                    'asset_name' => $ci->asset ? $ci->asset->nama_asset : null,
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Candidate parents retrieved',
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
}
