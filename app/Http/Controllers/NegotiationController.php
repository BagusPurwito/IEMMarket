<?php

namespace App\Http\Controllers;

use App\Http\Requests\Shop\CounterNegotiationRequest;
use App\Http\Requests\Shop\OfferNegotiationRequest;
use App\Models\Negotiation;
use App\Models\Product;
use App\Services\NegotiationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NegotiationController extends Controller
{
    public function offer(OfferNegotiationRequest $request, Product $product, NegotiationService $service): JsonResponse
    {
        $negotiation = $service->submitOffer(
            $request->user(),
            $product,
            (int) $request->input('offer_price'),
            (int) $request->input('quantity', 1),
            $request->filled('note') ? trim((string) $request->input('note')) : null,
            $request
        );

        return response()->json([
            'status' => 'ok',
            'data' => [
                'negotiation' => $negotiation,
                'chat_url' => route('chat.show', $negotiation->conversation_id),
            ],
        ], Response::HTTP_CREATED);
    }

    public function counter(CounterNegotiationRequest $request, Negotiation $negotiation, NegotiationService $service): JsonResponse
    {
        $this->authorize('actAsSeller', $negotiation);

        $updated = $service->counterOffer(
            $request->user(),
            $negotiation,
            (int) $request->input('counter_price'),
            $request->filled('note') ? trim((string) $request->input('note')) : null,
            $request
        );

        if ($updated->status === Negotiation::STATUS_EXPIRED) {
            return response()->json([
                'status' => 'error',
                'message' => __('shop.nego.status_expired'),
                'data' => ['negotiation' => $updated],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'status' => 'ok',
            'data' => ['negotiation' => $updated],
        ], Response::HTTP_OK);
    }

    public function accept(Request $request, Negotiation $negotiation, NegotiationService $service): JsonResponse
    {
        $this->authorize('view', $negotiation);

        $updated = $service->accept($request->user(), $negotiation, $request);

        if ($updated->status === Negotiation::STATUS_EXPIRED) {
            return response()->json([
                'status' => 'error',
                'message' => __('shop.nego.status_expired'),
                'data' => ['negotiation' => $updated],
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'status' => 'ok',
            'data' => ['negotiation' => $updated],
        ], Response::HTTP_OK);
    }

    public function reject(Request $request, Negotiation $negotiation, NegotiationService $service): JsonResponse
    {
        $this->authorize('view', $negotiation);

        $request->validate(['note' => ['nullable', 'string', 'max:255']]);

        $updated = $service->reject(
            $request->user(),
            $negotiation,
            $request->filled('note') ? trim((string) $request->input('note')) : null,
            $request
        );

        return response()->json([
            'status' => 'ok',
            'data' => ['negotiation' => $updated],
        ], Response::HTTP_OK);
    }
}
