<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    /**
     * Format respons JSON sukses terpadu standar SIKP.
     */
    protected function successResponse(mixed $data = null, string $message = 'Data berhasil dimuat', int $code = 200, ?array $meta = null): JsonResponse
    {
        $response = [
            'success' => true,
            'message' => $message,
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        if ($meta !== null) {
            $response['meta'] = $meta;
        }

        return response()->json($response, $code);
    }

    /**
     * Format respons JSON error terpadu standar SIKP.
     */
    protected function errorResponse(string $message, int $code = 400, string $errorCode = 'BAD_REQUEST', mixed $details = null): JsonResponse
    {
        $error = [
            'code' => $errorCode,
            'message' => $message,
        ];

        if ($details !== null) {
            $error['details'] = $details;
        }

        return response()->json([
            'success' => false,
            'error' => $error,
        ], $code);
    }
}
