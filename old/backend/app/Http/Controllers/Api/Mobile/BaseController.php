<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

class BaseController extends Controller
{
    /**
     * Success response method.
     *
     * @param  mixed  $data
     * @param  string  $message
     * @param  int  $code
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendResponse($data, string $message = '', int $code = 200): JsonResponse
    {
        $response = [
            'success' => true,
            'data'    => $data,
            'message' => $message,
        ];

        return response()->json($response, $code);
    }

    /**
     * Error response method.
     *
     * @param  string  $error
     * @param  array  $errorMessages
     * @param  int  $code
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendError(string $error, array $errorMessages = [], int $code = 400): JsonResponse
    {
        $response = [
            'success' => false,
            'message' => $error,
        ];

        if (!empty($errorMessages)) {
            $response['errors'] = $errorMessages;
        }

        return response()->json($response, $code);
    }

    /**
     * Validation error response method.
     *
     * @param  array  $errors
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendValidationError(array $errors): JsonResponse
    {
        return $this->sendError('Validation Error', $errors, 422);
    }

    /**
     * Unauthorized error response method.
     *
     * @param  string  $message
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendUnauthorizedError(string $message = 'Unauthorized'): JsonResponse
    {
        return $this->sendError($message, [], 401);
    }

    /**
     * Forbidden error response method.
     *
     * @param  string  $message
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendForbiddenError(string $message = 'Forbidden'): JsonResponse
    {
        return $this->sendError($message, [], 403);
    }

    /**
     * Not found error response method.
     *
     * @param  string  $message
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendNotFoundError(string $message = 'Not Found'): JsonResponse
    {
        return $this->sendError($message, [], 404);
    }

    /**
     * Server error response method.
     *
     * @param  string  $message
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendServerError(string $message = 'Server Error'): JsonResponse
    {
        return $this->sendError($message, [], 500);
    }

    /**
     * Paginated response method.
     *
     * @param  mixed  $data
     * @param  string  $message
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendPaginatedResponse($data, string $message = ''): JsonResponse
    {
        $response = [
            'success' => true,
            'data'    => $data->items(),
            'message' => $message,
            'meta'    => [
                'current_page' => $data->currentPage(),
                'last_page'    => $data->lastPage(),
                'per_page'     => $data->perPage(),
                'total'        => $data->total(),
            ],
        ];

        return response()->json($response);
    }

    /**
     * Resource response
     */
    protected function resourceResponse(JsonResource $resource, string $message = null): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $resource
        ]);
    }

    /**
     * Collection response
     */
    protected function collectionResponse(ResourceCollection $collection, string $message = null): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $collection
        ]);
    }
} 