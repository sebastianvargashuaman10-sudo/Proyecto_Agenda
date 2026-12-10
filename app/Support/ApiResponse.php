<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\JsonResponse;

final class ApiResponse
{
    /**
     * Devuelve el contrato estándar y conserva claves heredadas mientras
     * el frontend migra al contenedor data.
     */
    public static function success(
        string $title,
        string $message,
        array $data = [],
        int $status = 200,
        array $legacy = [],
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'title' => $title,
            'message' => $message,
            'data' => $data,
            ...$legacy,
        ], $status);
    }
}
