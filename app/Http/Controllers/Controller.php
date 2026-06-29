<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    public function success(string $message = 'Success', mixed $data = null, array $meta = null): JsonResponse
    {
        $response = [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ];

        if ($meta) {
            $response['meta'] = $meta;
        }

        return response()->json($response);
    }

    public function error(string $message = 'Error', int $code = 400, mixed $errors = null): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }

    public function validationError(mixed $errors): JsonResponse
    {
        return self::error('Validation failed', 422, $errors);
    }

    public function unauthorized(): JsonResponse
    {
        return self::error('Unauthenticated', 401);
    }

    public function forbidden(): JsonResponse
    {
        return self::error('Forbidden', 403);
    }

    public function notFound(): JsonResponse
    {
        return self::error('Resource not found', 404);
    }

    public function created(string $message = 'Created successfully', mixed $data = null): JsonResponse
    {
        return $this->success($message, $data);
    }

    public function deleted(string $message = 'Deleted successfully'): JsonResponse
    {
        return $this->success($message);
    }
}
