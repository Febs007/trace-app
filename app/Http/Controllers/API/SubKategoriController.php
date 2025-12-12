<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\SubKategori;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SubKategoriController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:api']);
    }

    /**
     * @OA\Get(
     *      path="/api/sub-kategori",
     *      operationId="getSubKategoriList",
     *      tags={"Sub Kategori"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get list of all sub categories",
     *      description="Returns list of all available sub categories for assets",
     *      @OA\Response(
     *          response=200,
     *          description="Sub categories retrieved successfully",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(
     *                  property="data",
     *                  type="array",
     *                  @OA\Items(
     *                      @OA\Property(property="id", type="integer", example=1),
     *                      @OA\Property(property="nama", type="string", example="Laptop"),
     *                      @OA\Property(property="kategori", type="string", example="ti"),
     *                      @OA\Property(property="deskripsi", type="string", example="Komputer portabel untuk penggunaan kantor", nullable=true),
     *                      @OA\Property(property="created_at", type="string", format="date-time"),
     *                      @OA\Property(property="updated_at", type="string", format="date-time")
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
     * Display a listing of sub categories.
     */
    public function index(): JsonResponse
    {
        try {
            $subKategori = SubKategori::all();

            return response()->json([
                'status' => 'success',
                'message' => 'Sub Kategori retrieved successfully',
                'data' => $subKategori
            ], 200);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve sub kategori: ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to retrieve sub kategori',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *      path="/api/sub-kategori/{id}",
     *      operationId="getSubKategoriDetail",
     *      tags={"Sub Kategori"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get specific sub category details",
     *      description="Returns detailed information for a specific sub category",
     *      @OA\Parameter(
     *          name="id",
     *          description="Sub Category ID",
     *          required=true,
     *          in="path",
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Sub category retrieved successfully",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(
     *                  property="data",
     *                  type="object",
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="nama", type="string", example="Laptop"),
     *                  @OA\Property(property="kategori", type="string", example="ti"),
     *                  @OA\Property(property="deskripsi", type="string", example="Komputer portabel untuk penggunaan kantor", nullable=true),
     *                  @OA\Property(property="created_at", type="string", format="date-time"),
     *                  @OA\Property(property="updated_at", type="string", format="date-time")
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=404,
     *          description="Sub category not found"
     *      )
     * )
     *
     * Display the specified sub category.
     */
    public function show($id): JsonResponse
    {
        try {
            $subKategori = SubKategori::findOrFail($id);

            return response()->json([
                'status' => 'success',
                'message' => 'Sub Kategori retrieved successfully',
                'data' => $subKategori
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sub Kategori not found',
                'error' => $e->getMessage()
            ], 404);
        }
    }
}
