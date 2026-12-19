<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\VisualSearchRequest;
use App\Services\VisualSearchService;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class VisualSearchController extends Controller
{
    public function search(VisualSearchRequest $request, VisualSearchService $visualSearch): JsonResponse
    {
        try {
            $result = $visualSearch->searchByUploadedImage($request->file('image'), 8);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'status' => 'ok',
            'data' => $result,
        ], Response::HTTP_OK);
    }
}
