<?php
namespace App\Services;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Lang;

//standardize all API responses
//consistent API response envelope.
class ApiResponseService
{
    public function successResponse(string $message = '', mixed $data= null, int $code = 200): JsonResponse
    {
        $message = $message ?: "Ok";

        return response()->json([
            'success' => true,
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    public function errorResponse(string $message = '', mixed $data = null, int $code = 500): JsonResponse
    {
        $message = $message ?: "Error";

        return response()->json([
            'success' => false,
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    public function notFoundResponse(string $message = '', int $code = 404): JsonResponse
    {
        $message = $message ?: "Not Found!";

        return response()->json([
            'success' => false,
            'code' => $code,
            'message' => $message,
        ], $code);
    }

}

