<?php

namespace App\Services;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ApiResponse
{
    public static function success($data = null, string $message = 'Success', int $status = 200): JsonResponse
    {
        $meta = null;

        if ($data instanceof ResourceCollection) {
            $resolved = $data->response()->getData(true);

            if (isset($resolved['meta'])) {
                $meta = [
                    'pagination' => $resolved['meta'],
                    'links'      => $resolved['links'] ?? null,
                ];
            }

            $data = $resolved['data'] ?? null;
        } elseif ($data instanceof JsonResource) {
            $data = $data->resolve();
        }

        $body = [
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ];

        if ($meta !== null) {
            $body['meta'] = $meta;
        }

        return response()->json($body, $status);
    }

    public static function error(string $message, int $status = 400, $errors = null): JsonResponse
    {
        $body = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $body['errors'] = $errors;
        }

        return response()->json($body, $status);
    }
}