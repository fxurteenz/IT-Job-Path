<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

final class ApiResponse
{
    public static function success(
        mixed $data = null,
        ?string $message = null,
        int $status = 200,
    ): JsonResponse {
        $payload = [
            'data' => $data instanceof JsonResource ? $data->resolve() : $data,
        ];

        if ($message !== null) {
            $payload['message'] = $message;
        }

        return response()->json($payload, $status);
    }

    public static function created(
        mixed $data = null,
        ?string $message = null,
    ): JsonResponse {
        return self::success($data, $message, 201);
    }

    /**
     * @param  class-string<JsonResource>|null  $resourceClass
     * @param  array<string, mixed>  $extraMeta
     */
    public static function paginated(
        LengthAwarePaginator $paginator,
        ?string $resourceClass = null,
        array $extraMeta = [],
    ): JsonResponse {
        $items = $resourceClass !== null
            ? $resourceClass::collection($paginator->getCollection())->resolve()
            : $paginator->items();

        return response()->json([
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ] + $extraMeta,
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }

    public static function collection(AnonymousResourceCollection $collection): JsonResponse
    {
        return response()->json([
            'data' => $collection->resolve(),
        ]);
    }

    /**
     * @param  array<string, array<int, string>>|null  $errors
     */
    public static function error(
        string $message,
        string $code,
        int $status = 400,
        ?array $errors = null,
    ): JsonResponse {
        $payload = [
            'message' => $message,
            'code' => $code,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}
