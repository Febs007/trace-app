<?php

namespace App\Http\Controllers\API\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;
use App\Models\User;
use Tymon\JWTAuth\Exceptions\JWTException;

class LoginController extends Controller
{
    /**
     * Handle API login request.
     *
     * Expected input: emailOrUsername, password
     * Returns JSON with user info and a JWT token.
     *
     * @OA\Post(
     *     path="/api/login",
     *     tags={"Auth"},
     *     summary="Authenticate user and return JWT token",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="emailOrUsername", type="string", example="diskominfo"),
     *             @OA\Property(property="password", type="string", example="password"),
     *             example={"emailOrUsername":"diskominfo","password":"password"}
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Successful authentication",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="access_token", type="string"),
     *             @OA\Property(property="token_type", type="string", example="bearer"),
     *             @OA\Property(property="expires_in", type="integer", example=3600),
     *             @OA\Property(property="user", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error or incorrect credentials",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="errors", type="object")
     *         )
     *     ),
     *     @OA\Response(response=403, description="Account inactive"),
     *     @OA\Response(response=500, description="Server error")
     * )
     */
    public function login(Request $request)
    {
        $data = $request->validate([
            'emailOrUsername' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $login = $data['emailOrUsername'];
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $user = User::where($field, $login)->first();

        if (! $user) {
            return response()->json([
                'errors' => [
                    'emailOrUsername' => ['Akun tidak ditemukan.']
                ]
            ], 422);
        }

        // Check password first
        if (! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'errors' => [
                    'password' => ['Password salah.']
                ]
            ], 422);
        }

        // Then check status
        if (isset($user->status) && $user->status !== 'Active') {
            return response()->json([
                'errors' => [
                    'emailOrUsername' => ['Akun tidak aktif. Silakan hubungi administrator.']
                ]
            ], 403);
        }

        // dd($user);
        // Create JWT token for the authenticated user
        try {
            $token = JWTAuth::fromUser($user);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Could not create token', 'error' => $e->getMessage()], 500);
        }

        $ttlMinutes = (int) config('jwt.ttl', 60); // default 60 minutes
        $expiresIn = $ttlMinutes * 60;

        // Return user as array (hidden attributes like password are excluded by the model)
        $userData = $user->toArray();

        return response()->json([
            'status' => 'success',
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $expiresIn,
            'user' => $userData,
        ], 200);
    }

    /**
     * Invalidate current JWT (logout).
     *
     * @OA\Post(
     *     path="/api/logout",
     *     tags={"Auth"},
     *     summary="Invalidate current JWT (logout)",
     *     @OA\Response(
     *         response=200,
     *         description="Successful logout",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="access_token", type="string", example=null),
     *             @OA\Property(property="token_type", type="string", example=null),
     *             @OA\Property(property="expires_in", type="integer", example=0),
     *             @OA\Property(property="user", type="object")
     *         )
     *     ),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function logout(Request $request)
    {
        try {
            $token = JWTAuth::getToken();
            // fallback: allow token provided in request body (useful for Swagger 'Try it out' when header isn't set)
            if (! $token) {
                $token = $request->input('token') ?: $request->input('access_token');
            }

            if (! $token) {
                return response()->json(['message' => 'Unauthorized', 'error' => 'Token not provided'], 401);
            }

            // attempt to get user (may fail if token expired) but logout should still invalidate
            try {
                $user = JWTAuth::setToken($token)->toUser();
            } catch (\Exception $e) {
                $user = null;
            }

            // invalidate token
            JWTAuth::invalidate($token);

            $userData = $user ? $user->toArray() : null;

            return response()->json([
                'status' => 'success',
                'access_token' => null,
                'token_type' => null,
                'expires_in' => 0,
                'user' => $userData,
            ], 200);
        } catch (JWTException $e) {
            return response()->json(['message' => 'Could not invalidate token', 'error' => $e->getMessage()], 500);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Unauthorized', 'error' => $e->getMessage()], 401);
        }
    }

    /**
     * Refresh JWT token.
     *
     * @OA\Post(
     *     path="/api/refresh",
     *     tags={"Auth"},
     *     summary="Refresh JWT token",
     *     @OA\Response(
     *         response=200,
     *         description="Token refreshed",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="access_token", type="string"),
     *             @OA\Property(property="token_type", type="string", example="bearer"),
     *             @OA\Property(property="expires_in", type="integer", example=3600),
     *             @OA\Property(property="user", type="object")
     *         )
     *     ),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=401, description="Unauthorized")
     * )
     */
    public function refresh(Request $request)
    {
        try {
            $token = JWTAuth::getToken();
            // fallback: allow token provided in request body (useful for Swagger 'Try it out' when header isn't set)
            if (! $token) {
                $token = $request->input('token') ?: $request->input('access_token');
            }

            if (! $token) {
                return response()->json(['message' => 'Could not refresh token', 'error' => 'Token not provided'], 401);
            }

            // refresh token using the current token (works even if original is expired)
            $newToken = JWTAuth::refresh($token);

            // obtain user from the new token
            $user = null;
            try {
                $user = JWTAuth::setToken($newToken)->toUser();
            } catch (\Exception $e) {
                // fallback: try to get user from old token if possible
                try {
                    $user = JWTAuth::setToken($token)->toUser();
                } catch (\Exception $_) {
                    $user = null;
                }
            }

            $ttlMinutes = (int) config('jwt.ttl', 60);
            $expiresIn = $ttlMinutes * 60;

            $userData = $user ? $user->toArray() : null;

            return response()->json([
                'status' => 'success',
                'access_token' => $newToken,
                'token_type' => 'bearer',
                'expires_in' => $expiresIn,
                'user' => $userData,
            ], 200);
        } catch (JWTException $e) {
            return response()->json(['message' => 'Could not refresh token', 'error' => $e->getMessage()], 500);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Unauthorized', 'error' => $e->getMessage()], 401);
        }
    }
}
