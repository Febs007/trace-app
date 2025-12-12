<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class VendorController extends Controller
{

    public function __construct()
    {
        $this->middleware(['auth:api']);
    }
    /**
     * @OA\Get(
     *      path="/api/vendors",
     *      operationId="getVendors",
     *      tags={"Vendors"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get all vendors",
     *      description="Get paginated list of all vendors with search functionality",
     *      @OA\Parameter(
     *          name="per_page",
     *          description="Number of vendors per page",
     *          required=false,
     *          in="query",
     *          @OA\Schema(type="integer", example=10)
     *      ),
     *      @OA\Parameter(
     *          name="search",
     *          description="Search by vendor name",
     *          required=false,
     *          in="query",
     *          @OA\Schema(type="string", example="PT Dell")
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Vendors retrieved successfully",
     *          @OA\JsonContent(
     *              @OA\Property(property="status", type="string", example="success"),
     *              @OA\Property(property="message", type="string", example="Vendors retrieved successfully"),
     *              @OA\Property(
     *                  property="data",
     *                  type="object",
     *                  @OA\Property(property="current_page", type="integer", example=1),
     *                  @OA\Property(property="per_page", type="integer", example=10),
     *                  @OA\Property(property="total", type="integer", example=20),
     *                  @OA\Property(
     *                      property="data",
     *                      type="array",
     *                      @OA\Items(
     *                          @OA\Property(property="id", type="integer", example=1),
     *                          @OA\Property(property="nama", type="string", example="PT Dell Indonesia"),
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
     * Display a listing of vendors with search
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->get('per_page', 10);
            $query = Vendor::query();

            // Search functionality
            if ($request->filled('search')) {
                $search = $request->get('search');
                $query->where('nama', 'like', "%{$search}%");
            }

            $vendors = $query->orderByDesc('created_at')->paginate($perPage);

            return response()->json([
                'status' => 'success',
                'message' => 'Vendors retrieved successfully',
                'data' => $vendors
            ], 200);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve vendors: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve vendors',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *      path="/api/vendors/{id}",
     *      operationId="getVendorById",
     *      tags={"Vendors"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get vendor by ID",
     *      description="Get a specific vendor by ID",
     *      @OA\Parameter(
     *          name="id",
     *          description="Vendor ID",
     *          required=true,
     *          in="path",
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Vendor retrieved successfully",
     *          @OA\JsonContent(
     *              @OA\Property(property="status", type="string", example="success"),
     *              @OA\Property(property="message", type="string", example="Vendor retrieved successfully"),
     *              @OA\Property(
     *                  property="data",
     *                  type="object",
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="nama", type="string", example="PT Dell Indonesia"),
     *                  @OA\Property(property="created_at", type="string", format="date-time"),
     *                  @OA\Property(property="updated_at", type="string", format="date-time")
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=404,
     *          description="Vendor not found"
     *      )
     * )
     *
     * Display the specified vendor
     */
    public function show(string $id): JsonResponse
    {
        try {
            $vendor = Vendor::findOrFail($id);

            return response()->json([
                'status' => 'success',
                'message' => 'Vendor retrieved successfully',
                'data' => $vendor
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Vendor not found',
                'error' => $e->getMessage()
            ], 404);
        }
    }
}
