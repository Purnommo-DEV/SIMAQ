<?php

namespace App\Helpers;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\JsonResponse;

class AjaxResponse
{
    public static function success(string $message = 'Berhasil.', array|Arrayable|null $data = null, int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => self::normalizeData($data),
        ], $status);
    }

    public static function error(string $message = 'Terjadi kesalahan.', array|Arrayable|null $errors = null, int $status = 500): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => self::normalizeData($errors),
        ], $status);
    }

    private static function normalizeData(array|Arrayable|null $data): array|object
    {
        if ($data instanceof Arrayable) {
            return $data->toArray();
        }

        return $data ?? (object) [];
    }
}
