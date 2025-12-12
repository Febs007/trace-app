<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Role;

/**
 * @OA\Tag(name="Roles", description="Operations about roles")
 */
class RoleController extends Controller
{
    public function __construct()
    {
        // Require authentication for all API role routes
        $this->middleware(['auth:api']);

        // Allow both diskominfo and auditor to access index and show
        $this->middleware(['roles:diskominfo,auditor'])->only(['index', 'show']);
    }

    /**
     * List roles
     *
     * @OA\Get(
     *     path="/api/roles",
     *     tags={"Roles"},
     *     summary="Get list of roles",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="per_page", in="query",
     *         @OA\Schema(type="integer", minimum=1, maximum=100, default=10),
     *         description="Number of items per page (default 10, max 100)"
     *     ),
     *     @OA\Response(response=200, description="Berhasil mengambil daftar roles",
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

        $data = Role::orderBy('id', 'asc')->paginate($perPage)->withQueryString();

        return response()->json([
            'message' => 'Berhasil mengambil daftar roles.',
            'data' => $data,
        ], 200);
    }

    /**
     * Get role by id
     *
     * @OA\Get(
     *     path="/api/roles/{id}",
     *     tags={"Roles"},
     *     summary="Get role by id",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Berhasil mengambil data role",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     ),
     *     @OA\Response(response=404, description="Tidak ditemukan",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show($id)
    {
        $role = Role::find($id);

        if (! $role) {
            return response()->json(['message' => 'Role tidak ditemukan.'], 404);
        }

        return response()->json([
            'message' => 'Berhasil mengambil data role.',
            'data' => $role,
        ], 200);
    }
}
