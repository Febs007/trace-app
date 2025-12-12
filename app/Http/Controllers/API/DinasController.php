<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Dinas;

/**
 * @OA\Tag(name="Dinas", description="Operations about dinas")
 */
class DinasController extends Controller
{
    public function __construct()
    {
        // Require authentication for all API dinas routes
        $this->middleware(['auth:api']);

        // Allow both diskominfo and auditor to access index and show
        $this->middleware(['roles:diskominfo,auditor'])->only(['index', 'show']);
    }

    /**
     * List dinas
     *
     * @OA\Get(
     *     path="/api/dinas",
     *     tags={"Dinas"},
     *     summary="Get list of dinas",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="per_page", in="query",
     *         @OA\Schema(type="integer", minimum=1, maximum=100, default=10),
     *         description="Number of items per page (default 10, max 100)"
     *     ),
     *     @OA\Response(response=200, description="Berhasil mengambil daftar dinas",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     )
     * )
     */
    public function index(Request $request)
    {
        // per_page handling: default to 10 when not provided, sanitize bounds (1..100)
        $perPage = (int) $request->query('per_page', 10);
        if ($perPage <= 0) {
            $perPage = 10;
        } elseif ($perPage > 100) {
            $perPage = 100;
        }

        $data = Dinas::orderBy('id', 'asc')->paginate($perPage)->withQueryString();

        return response()->json([
            'message' => 'Berhasil mengambil daftar dinas.',
            'data' => $data,
        ], 200);
    }

    /**
     * Get dinas by id
     *
     * @OA\Get(
     *     path="/api/dinas/{id}",
     *     tags={"Dinas"},
     *     summary="Get dinas by id",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Berhasil mengambil data dinas",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     ),
     *     @OA\Response(response=404, description="Tidak ditemukan",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show($id)
    {
        $dinas = Dinas::find($id);

        if (! $dinas) {
            return response()->json(['message' => 'Dinas tidak ditemukan.'], 404);
        }

        return response()->json([
            'message' => 'Berhasil mengambil data dinas.',
            'data' => $dinas,
        ], 200);
    }
}
