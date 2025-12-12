<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Lokasi;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class LokasiController extends Controller
{

    public function __construct()
    {
        $this->middleware(['auth:api']);
    }
    /**
     * @OA\Get(
     *      path="/api/lokasi",
     *      operationId="getLokasi",
     *      tags={"Lokasi"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get all lokasi",
     *      description="Get paginated list of all lokasi with search functionality",
     *      @OA\Parameter(
     *          name="per_page",
     *          description="Number of lokasi per page",
     *          required=false,
     *          in="query",
     *          @OA\Schema(type="integer", example=10)
     *      ),
     *      @OA\Parameter(
     *          name="search",
     *          description="Search by nama or alamat",
     *          required=false,
     *          in="query",
     *          @OA\Schema(type="string", example="Lantai 1")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Lokasi retrieved successfully",
     *          @OA\JsonContent(
     *              @OA\Property(property="status", type="string", example="success"),
     *              @OA\Property(property="message", type="string", example="Lokasi retrieved successfully"),
     *              @OA\Property(
     *                  property="data",
     *                  type="object",
     *                  @OA\Property(property="current_page", type="integer", example=1),
     *                  @OA\Property(property="per_page", type="integer", example=10),
     *                  @OA\Property(property="total", type="integer", example=18),
     *                  @OA\Property(
     *                      property="data",
     *                      type="array",
     *                      @OA\Items(
     *                          @OA\Property(property="id", type="integer", example=1),
     *                          @OA\Property(property="nama", type="string", example="Lantai 1 - Ruang Utama"),
     *                          @OA\Property(property="alamat", type="string", example="Gedung A, Lantai 1, Jl. Sudirman No. 123, Jakarta Pusat"),
     *                          @OA\Property(property="latitude", type="number", format="float", example=-6.200000),
     *                          @OA\Property(property="longitude", type="number", format="float", example=106.816666),
     *                          @OA\Property(property="created_at", type="string", format="date-time"),
     *                          @OA\Property(property="updated_at", type="string", format="date-time")
     *                      )
     *                  )
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized"
     *      )
     * )
     *
     * Display a listing of lokasi with search
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 10);
            $query = Lokasi::query();

            // Search functionality
            if ($request->filled('search')) {
                $search = $request->get('search');
                $query->where(function ($q) use ($search) {
                    $q->where('nama', 'like', "%{$search}%")
                        ->orWhere('alamat', 'like', "%{$search}%");
                });
            }

            $lokasi = $query->orderByDesc('created_at')->paginate($perPage);

            return response()->json([
                'status' => 'success',
                'message' => 'Lokasi retrieved successfully',
                'data' => $lokasi
            ], 200);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve lokasi: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve lokasi',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *      path="/api/lokasi/{id}",
     *      operationId="getLokasiById",
     *      tags={"Lokasi"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get lokasi by ID",
     *      description="Get a specific lokasi by ID",
     *      @OA\Parameter(
     *          name="id",
     *          description="Lokasi ID",
     *          required=true,
     *          in="path",
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Lokasi retrieved successfully",
     *          @OA\JsonContent(
     *              @OA\Property(property="status", type="string", example="success"),
     *              @OA\Property(property="message", type="string", example="Lokasi retrieved successfully"),
     *              @OA\Property(
     *                  property="data",
     *                  type="object",
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="nama", type="string", example="Lantai 1 - Ruang Utama"),
     *                  @OA\Property(property="alamat", type="string", example="Gedung A, Lantai 1, Jl. Sudirman No. 123, Jakarta Pusat"),
     *                  @OA\Property(property="latitude", type="number", format="float", example=-6.200000),
     *                  @OA\Property(property="longitude", type="number", format="float", example=106.816666),
     *                  @OA\Property(property="created_at", type="string", format="date-time"),
     *                  @OA\Property(property="updated_at", type="string", format="date-time")
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=404,
     *          description="Lokasi not found"
     *      )
     * )
     *
     * Display the specified lokasi
     */
    public function show(string $id): JsonResponse
    {
        try {
            $lokasi = Lokasi::findOrFail($id);

            return response()->json([
                'status' => 'success',
                'message' => 'Lokasi retrieved successfully',
                'data' => $lokasi
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Lokasi not found',
                'error' => $e->getMessage()
            ], 404);
        }
    }
}
