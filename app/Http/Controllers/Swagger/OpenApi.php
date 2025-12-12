<?php

namespace App\Http\Controllers\Swagger;

/**
 * Minimal OpenAPI annotations to satisfy l5-swagger generator.
 * This file provides a top-level Info, component schemas and one PathItem so generation succeeds.
 *
 * @OA\Info(
 *     title="Laravel Trace App API",
 *     version="1.0.0",
 *     description="Minimal API description for l5-swagger generation"
 * )
 *
 * @OA\Tag(
 *     name="Auth",
 *     description="Authentication operations (login, logout, refresh)"
 * )
 *
 * @OA\Tag(
 *     name="Users",
 *     description="Operations about users"
 * )
 *
 * @OA\Tag(
 *     name="Health",
 *     description="Health check endpoints"
 * )
 *
 * @OA\Server(
 *      url=L5_SWAGGER_CONST_HOST,
 *      description="API Server"
 * )
 *
 * @OA\SecurityScheme(
 *      securityScheme="bearerAuth",
 *      type="http",
 *      scheme="bearer",
 *      bearerFormat="JWT",
 *      description="JWT Authorization header using the Bearer scheme. Example: 'Authorization: Bearer {token}'"
 * )
 *
 * @OA\Schema(
 *     schema="LoginRequest",
 *     type="object",
 *     @OA\Property(property="emailOrUsername", type="string"),
 *     @OA\Property(property="password", type="string")
 * )
 *
 * @OA\Schema(
 *     schema="AuthUser",
 *     type="object",
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="username", type="string"),
 *     @OA\Property(property="name", type="string"),
 *     @OA\Property(property="email", type="string"),
 *     @OA\Property(property="role", type="string")
 * )
 *
 * @OA\Schema(
 *     schema="SuccessResponse",
 *     type="object",
 *     @OA\Property(property="message", type="string", description="Deskripsi hasil operasi (Bahasa Indonesia)", example="Berhasil"),
 *     @OA\Property(property="data", type="object")
 * )
 *
 * @OA\Schema(
 *     schema="ErrorResponse",
 *     type="object",
 *     @OA\Property(property="message", type="string", description="Deskripsi error (Bahasa Indonesia)", example="Terjadi kesalahan"),
 *     @OA\Property(property="errors", type="object")
 * )
 *
 * @OA\Schema(
 *     schema="PaginatedUsers",
 *     type="object",
 *     @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/AuthUser")),
 *     @OA\Property(property="current_page", type="integer"),
 *     @OA\Property(property="last_page", type="integer"),
 *     @OA\Property(property="per_page", type="integer"),
 *     @OA\Property(property="total", type="integer")
 * )
 *
 * @OA\Schema(
 *     schema="AuthResponse",
 *     type="object",
 *     @OA\Property(property="data", type="object",
 *         @OA\Property(property="user", ref="#/components/schemas/AuthUser"),
 *         @OA\Property(property="access_token", type="string"),
 *         @OA\Property(property="token_type", type="string"),
 *         @OA\Property(property="expires_in", type="integer")
 *     )
 * )
 */
class OpenApi
{

    // public function health()
    // {
    //     // annotations only
    // }
}
