<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;

class ApiResponse
{
    public static function ok(mixed $data = null, array $meta = [], int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => $data,
            'meta' => array_merge(['request_id' => request()->attributes->get('request_id')], $meta),
            'errors' => [],
        ], $status);
    }

    public static function created(mixed $data = null, array $meta = []): JsonResponse
    {
        return self::ok($data, $meta, 201);
    }

    public static function error(string $message, string $code = 'error', int $status = 400, ?string $field = null, array $meta = []): JsonResponse
    {
        return response()->json([
            'data' => null,
            'meta' => array_merge(['request_id' => request()->attributes->get('request_id')], $meta),
            'errors' => [[
                'field' => $field,
                'code' => $code,
                'message' => $message,
            ]],
        ], $status);
    }

    public static function paginated($paginator, ?callable $transform = null): JsonResponse
    {
        $items = collect($paginator->items());
        if ($transform) {
            $items = $items->map($transform);
        }

        return self::ok($items->values(), [
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }
}
