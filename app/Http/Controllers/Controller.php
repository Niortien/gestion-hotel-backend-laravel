<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Wrap a single resource in a data envelope.
     */
    protected function dataResponse(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status);
    }

    /**
     * Build a paginated response envelope.
     *
     * @param  array|\Illuminate\Support\Collection  $data
     */
    protected function paginatedResponse(mixed $data, int $total, int $page, int $limit): JsonResponse
    {
        $totalPages = $limit > 0 ? (int) ceil($total / $limit) : 1;

        return response()->json([
            'data' => $data,
            'meta' => [
                'total'           => $total,
                'page'            => $page,
                'limit'           => $limit,
                'totalPages'      => $totalPages,
                'hasNextPage'     => $page < $totalPages,
                'hasPreviousPage' => $page > 1,
            ],
        ]);
    }

    /**
     * Build a structured error response.
     */
    protected function errorResponse(string $message, int $status, Request $request, string $error = ''): JsonResponse
    {
        $error = $error ?: \Symfony\Component\HttpFoundation\Response::$statusTexts[$status] ?? 'Error';

        return response()->json([
            'statusCode' => $status,
            'message'    => $message,
            'error'      => $error,
            'path'       => '/' . $request->path(),
            'timestamp'  => now()->toIso8601String(),
        ], $status);
    }
}
