<?php

namespace App\Helpers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Format response.
 */
class ResponseHelper
{
    /**
     * Give success response.
     */
    public static function success(mixed $data = null, ?string $message = null, int $code = Response::HTTP_OK): JsonResponse
    {
        $meta = [
            'code' => $code,
            'status' => 'success',
            'message' => $message,
        ];

        if ($data instanceof ResourceCollection && $data->resource instanceof LengthAwarePaginator) {
            $meta['pagination'] = self::formatPagination($data->resource);
        } elseif ($data instanceof LengthAwarePaginator) {
            $meta['pagination'] = self::formatPagination($data);
            $data = $data->items();
        }

        return response()->json([
            'meta' => $meta,
            'data' => $data,
            'success' => true,
        ], $code);
    }

    /**
     * Build error JsonResponse without throwing.
     *
     * @param  array<string, mixed>|null  $errors
     */
    public static function errorResponse(
        mixed $data = null,
        mixed $message = null,
        int $code = Response::HTTP_BAD_REQUEST,
        ?array $errors = null,
    ): JsonResponse {
        $meta = [
            'code' => $code,
            'status' => 'error',
            'message' => $message,
        ];

        if ($code === Response::HTTP_UNPROCESSABLE_ENTITY && $errors !== null) {
            $meta['errors'] = $errors;
        }

        return response()->json([
            'meta' => $meta,
            'data' => $data,
            'success' => false,
        ], $code);
    }

    /**
     * Give error response by throwing an HttpResponseException.
     *
     * @param  array<string, mixed>|null  $errors
     */
    public static function error(
        mixed $data = null,
        mixed $message = null,
        int $code = Response::HTTP_BAD_REQUEST,
        ?array $errors = null,
    ): JsonResponse {
        throw new HttpResponseException(self::errorResponse($data, $message, $code, $errors));
    }

    /**
     * Format paginator metadata.
     *
     * @return array{current_page: int, per_page: int, total: int, last_page: int}
     */
    private static function formatPagination(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ];
    }
}
