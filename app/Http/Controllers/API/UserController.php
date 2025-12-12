<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use App\Models\User;
use App\Models\Role;
use App\Models\Dinas;

/**
 * @OA\Tag(name="Users", description="Operations about users")
 */
class UserController extends Controller
{
    public function __construct()
    {
        // Require authentication for all API user routes
        $this->middleware(['auth:api']);

        // Allow both diskominfo and auditor to access index and show
        // $this->middleware(['roles:diskominfo,auditor'])->only(['index', 'show']);

        // Restrict create, edit, update, delete and status-change methods to diskominfo only
        $this->middleware(['roles:diskominfo'])->only(['store', 'update', 'destroy', 'updateStatus']);
    }

    /**
     * Set user's status (diskominfo only)
     *
     * @OA\Patch(
     *     path="/api/users/{user}/status",
     *     tags={"Users"},
     *     summary="Set user's status (Active/Inactive)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="user", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"status"},
     *             @OA\Property(
     *                 property="status",
     *                 type="string",
     *                 description="Status pengguna (hanya 'Active' atau 'Inactive', case-insensitive). Contoh: 'Active' atau 'active'.",
     *                 example="Active"
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="Status updated", @OA\JsonContent(ref="#/components/schemas/SuccessResponse")),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=422, description="Validation failed")
     * )
     */
    public function updateStatus(Request $request, User $user)
    {
        // Enforce diskominfo role at runtime (constructor middleware already restricts this endpoint,
        // but keep a defensive check here as well)
        $actor = Auth::user();
        // Note: User model defines an appended `role` attribute which returns the
        // role name string (not a relation object). Check role as a string safely.
        $actorRole = $actor?->role ?? null;
        if (! $actor || $actorRole === null || strtolower((string) $actorRole) !== 'diskominfo') {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $validated = $request->validate([
            'status' => ['required', 'string'],
        ]);

        // Normalize status input (accept only 'active' or 'inactive', case-insensitive)
        $s = strtolower(trim($validated['status']));
        if ($s === 'active') {
            $user->status = 'Active';
        } elseif ($s === 'inactive') {
            $user->status = 'Inactive';
        } else {
            return response()->json(['message' => 'Nilai status tidak dikenali. Gunakan "Active" atau "Inactive" (case-insensitive).'], 422);
        }
        $user->save();

        return response()->json(['message' => 'Status pengguna berhasil diperbarui.', 'data' => $user->fresh()], 200);
    }

    /**
     * List users
     *
     * @OA\Get(
     *     path="/api/users",
     *     tags={"Users"},
     *     summary="Get list of users",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="search", in="query", @OA\Schema(type="string"), description="Search by name, email, username or role name"),
     *     @OA\Parameter(
     *         name="per_page", in="query",
     *         @OA\Schema(type="integer", minimum=1, maximum=100, default=10),
     *         description="Number of items per page (default 10, max 100)"
     *     ),
     *     @OA\Parameter(
     *         name="role_id", in="query",
     *         @OA\Schema(type="integer", example=1),
     *         description="Filter users by role id (use numeric role id). Example mapping: 1=diskominfo, 2=opd, 3=verifikator, 4=auditor, 5=admin dinas, 6=teknisi, 7=bidang, 8=seksi. If omitted returns users of all roles."
     *     ),
     *     @OA\Response(response=200, description="Berhasil mengambil daftar pengguna",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     )
     * )
     */
    public function index(Request $request)
    {
        $search = $request->get('search');
        $roleId = $request->get('role_id');

        // per_page handling: default to 10 when not provided, sanitize bounds (1..100)
        $perPage = (int) $request->query('per_page', 10);
        if ($perPage <= 0) {
            $perPage = 10;
        } elseif ($perPage > 100) {
            $perPage = 100; // cap to prevent abuse
        }

        $query = User::with('role');
        if (!empty($roleId)) {
            $query->where('role_id', $roleId);
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhereHas('role', function ($qr) use ($search) {
                        $qr->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // paginate with sanitized perPage and preserve query string so pagination links keep params
        $users = $query->orderBy('id', 'asc')->paginate($perPage)->withQueryString();

        return response()->json([
            'message' => 'Berhasil mengambil daftar pengguna.',
            'data' => $users,
        ], 200);
    }

    /**
     * Store a newly created user (diskominfo only)
     *
     * @OA\Post(
     *     path="/api/users",
     *     tags={"Users"},
     *     summary="Create user",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"username","name","email","password","role_id"},
     *             @OA\Property(property="username", type="string", example="testing3"),
     *             @OA\Property(property="name", type="string", example="Testing User"),
     *             @OA\Property(property="email", type="string", format="email", example="user3@example.com"),
     *             @OA\Property(property="password", type="string", example="password"),
     *             @OA\Property(property="password_confirmation", type="string", example="password"),
     *             @OA\Property(property="role_id", type="integer", example=1, description="Use role id (e.g. 1=diskominfo, 2=auditor)"),
     *             @OA\Property(property="dinas_id", type="integer", example=null, description="Required if role is not diskominfo/auditor")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Pengguna berhasil dibuat",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     ),
     *     @OA\Response(response=422, description="Validasi gagal",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function store(Request $request)
    {
        $messages = [
            'required' => 'Kolom :attribute harus diisi.',
            'email' => 'Kolom :attribute harus berupa alamat email yang valid.',
            'unique' => ':attribute sudah terdaftar.',
            'min' => 'Kolom :attribute minimal :min karakter.',
            'confirmed' => 'Konfirmasi :attribute tidak cocok.',
            'exists' => ':attribute tidak ditemukan.'
        ];

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'username' => ['required', 'string', 'max:255', Rule::unique(User::class, 'username')],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'role_id' => ['required', 'integer'],
            'dinas_id' => ['nullable', 'integer'],
        ], $messages);

        $validator->after(function ($v) use ($request) {
            // If selected role is not diskominfo or auditor, require dinas_id
            $roleId = $request->input('role_id');
            if ($roleId) {
                $role = Role::find($roleId);
                if (! $role) {
                    $v->errors()->add('role_id', 'Role yang dipilih tidak ditemukan.');
                } else {
                    if (!in_array(strtolower($role->name), ['diskominfo', 'auditor'])) {
                        if (! $request->filled('dinas_id')) {
                            $v->errors()->add('dinas_id', 'Kolom dinas_id harus diisi untuk role yang dipilih.');
                        } else {
                            // verify dinas exists using Dinas model (arise connection)
                            $dinasId = $request->input('dinas_id');
                            if (! Dinas::find($dinasId)) {
                                $v->errors()->add('dinas_id', 'dinas_id tidak ditemukan di database Arise.');
                            }
                        }
                    }
                }
            }
        });

        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();

        $user = new User();
        $user->username = $validated['username'];
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->password = Hash::make($validated['password']);
        $user->role_id = $validated['role_id'];
        if (isset($validated['dinas_id'])) {
            $user->dinas_id = $validated['dinas_id'];
        }
        $user->save();

        return response()->json(['message' => 'Pengguna berhasil dibuat.', 'data' => $user], 201);
    }

    /**
     * Display the specified user
     *
     * @OA\Get(
     *     path="/api/users/{id}",
     *     tags={"Users"},
     *     summary="Get user by id",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Berhasil mengambil data pengguna",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     ),
     *     @OA\Response(response=404, description="Tidak ditemukan",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function show(User $user)
    {
        $user->load('role');
        return response()->json([
            'message' => 'Berhasil mengambil data pengguna.',
            'data' => $user,
        ], 200);
    }

    /**
     * Update the specified user (diskominfo only) — partial update supported via PATCH
     *
     * Untuk pembaruan sebagian (mis. hanya mengubah `name`) gunakan PATCH dan kirim hanya atribut yang ingin diubah.
     * Contoh: hanya ganti name
     * curl -X PATCH "https://your-domain.test/api/users/1" -H "Authorization: Bearer <token>" -H "Content-Type: application/json" -d '{"name":"Nama Baru"}'
     * Jika ingin mengubah atribut lain, sertakan atribut tersebut di body (username, email, password, role_id, dinas_id).
     *
     * @OA\Patch(
     *     path="/api/users/{id}",
     *     tags={"Users"},
     *     summary="Partially update user (PATCH)",
     *     description="Partial update: kirim hanya atribut yang ingin diubah. Contoh command ada di deskripsi.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=false,
     *         @OA\JsonContent(
     *             @OA\Property(property="username", type="string", example="testing3"),
     *             @OA\Property(property="name", type="string", example="Testing User"),
     *             @OA\Property(property="email", type="string", format="email", example="user3@example.com"),
     *             @OA\Property(property="password", type="string", example="password"),
     *             @OA\Property(property="password_confirmation", type="string", example="password"),
     *             @OA\Property(property="role_id", type="integer", example=3),
     *             @OA\Property(property="dinas_id", type="integer", example=5)
     *         )
     *     ),
     *     @OA\Response(response=200, description="Pengguna berhasil diperbarui",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     ),
     *     @OA\Response(response=422, description="Validasi gagal",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function update(Request $request, User $user)
    {
        $messages = [
            'required' => 'Kolom :attribute harus diisi.',
            'email' => 'Kolom :attribute harus berupa alamat email yang valid.',
            'unique' => ':attribute sudah terdaftar.',
            'min' => 'Kolom :attribute minimal :min karakter.',
            'confirmed' => 'Konfirmasi :attribute tidak cocok.',
            'exists' => ':attribute tidak ditemukan.'
        ];

        // Use "sometimes" so PATCH can provide only the fields to update
        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'username' => ['sometimes', 'required', 'string', 'max:255', Rule::unique(User::class, 'username')->ignore($user->id)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', Rule::unique(User::class, 'email')->ignore($user->id)],
            'password' => ['sometimes', 'nullable', 'string', 'min:6', 'confirmed'],
            'role_id' => ['sometimes', 'required', 'integer'],
            'dinas_id' => ['sometimes', 'nullable', 'integer'],
        ], $messages);

        $validator->after(function ($v) use ($request, $user) {
            // Determine the effective role: prefer incoming role_id, otherwise use current user's role
            $roleId = $request->has('role_id') ? $request->input('role_id') : $user->role_id;
            if ($roleId) {
                $role = Role::find($roleId);
                if (! $role) {
                    $v->errors()->add('role_id', 'Role yang dipilih tidak ditemukan.');
                } else {
                    if (!in_array(strtolower($role->name), ['diskominfo', 'auditor'])) {
                        // For roles that require a dinas, accept dinas_id from request or fall back to existing user
                        if ($request->filled('dinas_id')) {
                            $dinasId = $request->input('dinas_id');
                            if (! Dinas::find($dinasId)) {
                                $v->errors()->add('dinas_id', 'dinas_id tidak ditemukan di database Arise.');
                            }
                        } else {
                            if (empty($user->dinas_id)) {
                                $v->errors()->add('dinas_id', 'Kolom dinas_id harus diisi untuk role yang dipilih.');
                            }
                        }
                    }
                }
            }
            // If dinas_id is present, always validate that it exists
            if ($request->filled('dinas_id') && ! Dinas::find($request->input('dinas_id'))) {
                $v->errors()->add('dinas_id', 'dinas_id tidak ditemukan di database Arise.');
            }
        });

        if ($validator->fails()) {
            return response()->json(['message' => 'Validasi gagal', 'errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();

        // Apply only the provided attributes (partial update / PATCH)
        if (array_key_exists('username', $validated)) {
            $user->username = $validated['username'];
        }
        if (array_key_exists('name', $validated)) {
            $user->name = $validated['name'];
        }
        if (array_key_exists('email', $validated)) {
            $user->email = $validated['email'];
        }
        if (array_key_exists('role_id', $validated)) {
            $user->role_id = $validated['role_id'];
        }

        if (array_key_exists('password', $validated) && ! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        if (array_key_exists('dinas_id', $validated)) {
            // allow setting dinas_id to null explicitly
            $user->dinas_id = $validated['dinas_id'];
        }

        // Attempt to save and then reload from DB to ensure persistence
        $saveResult = $user->save();
        $fresh = $user->fresh();


        $response = ['message' => 'Pengguna berhasil diperbarui.', 'data' => $fresh];

        // // Include debug details when app debug is enabled
        // if (config('app.debug')) {
        //     $response['debug'] = [
        //         'save_result' => $saveResult,
        //         'changes' => $user->getChanges(),
        //         'fresh' => $fresh,
        //     ];
        // }

        return response()->json($response, 200);
    }

    /**
     * Remove the specified user (diskominfo only)
     *
     * @OA\Delete(
     *     path="/api/users/{id}",
     *     tags={"Users"},
     *     summary="Delete user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Pengguna berhasil dihapus",
     *         @OA\JsonContent(ref="#/components/schemas/SuccessResponse")
     *     ),
     *     @OA\Response(response=403, description="Forbidden",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorResponse")
     *     )
     * )
     */
    public function destroy(User $user)
    {
        if (Auth::id() === $user->id) {
            return response()->json(['message' => 'Tidak dapat menghapus akun sendiri.'], 403);
        }

        $user->delete();
        return response()->json(['message' => 'Pengguna berhasil dihapus.'], 200);
    }
}
