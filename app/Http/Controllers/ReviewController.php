<?php

namespace App\Http\Controllers;

use App\Http\Requests\Shop\StoreReviewRequest;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\SellerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, Order $order, OrderItem $orderItem): RedirectResponse
    {
        abort_unless((int) $order->buyer_id === (int) $request->user()->id, 403);
        abort_unless((int) $orderItem->order_id === (int) $order->id, 404);

        if ($order->status !== Order::STATUS_COMPLETED) {
            throw ValidationException::withMessages(['rating' => __('shop.orders.review_requires_completed_order')]);
        }

        if ($orderItem->review()->exists()) {
            throw ValidationException::withMessages(['rating' => __('shop.orders.review_already_exists')]);
        }

        $data = $request->validated();
        DB::transaction(function () use ($request, $order, $orderItem, $data): void {
            Review::query()->create([
                'order_id' => $order->id,
                'order_item_id' => $orderItem->id,
                'product_id' => $orderItem->product_id,
                'seller_profile_id' => $order->seller_profile_id,
                'user_id' => $request->user()->id,
                'rating' => (int) $data['rating'],
                'seller_rating' => (int) $data['seller_rating'],
                'comment' => trim($data['comment']),
                'sound_impression' => filled($data['sound_impression'] ?? null) ? trim($data['sound_impression']) : null,
                'is_verified_purchase' => true,
            ]);

            $this->syncReviewStats((int) $orderItem->product_id, (int) $order->seller_profile_id);
        });

        ActivityLog::record('review.created', $request->user(), $orderItem, 'Verified purchase review submitted.', [
            'order_number' => $order->order_number,
        ], $request);

        return redirect()->route('orders.show', $order->order_number)->with('status', __('shop.orders.review_saved'));
    }

    public function update(StoreReviewRequest $request, Order $order, OrderItem $orderItem): RedirectResponse
    {
        $review = $this->ownedCompletedReview($request, $order, $orderItem);
        $data = $request->validated();

        DB::transaction(function () use ($review, $data, $orderItem, $order): void {
            $review->update([
                'rating' => (int) $data['rating'],
                'seller_rating' => (int) $data['seller_rating'],
                'comment' => trim($data['comment']),
                'sound_impression' => filled($data['sound_impression'] ?? null) ? trim($data['sound_impression']) : null,
                'seller_reply' => null,
                'seller_replied_at' => null,
            ]);

            $this->syncReviewStats((int) $orderItem->product_id, (int) $order->seller_profile_id);
        });

        ActivityLog::record('review.updated', $request->user(), $review, 'Verified purchase review updated.', [
            'order_number' => $order->order_number,
        ], $request);

        return redirect()->route('orders.show', $order->order_number)->with('status', __('shop.orders.review_updated'));
    }

    public function destroy(Request $request, Order $order, OrderItem $orderItem): RedirectResponse
    {
        $review = $this->ownedCompletedReview($request, $order, $orderItem);

        DB::transaction(function () use ($request, $review, $order, $orderItem): void {
            ActivityLog::record('review.deleted', $request->user(), $review, 'Verified purchase review deleted.', [
                'order_number' => $order->order_number,
            ], $request);

            $review->delete();
            $this->syncReviewStats((int) $orderItem->product_id, (int) $order->seller_profile_id);
        });

        return redirect()->route('orders.show', $order->order_number)->with('status', __('shop.orders.review_deleted'));
    }

    private function ownedCompletedReview(Request $request, Order $order, OrderItem $orderItem): Review
    {
        abort_unless((int) $order->buyer_id === (int) $request->user()->id, 403);
        abort_unless((int) $orderItem->order_id === (int) $order->id, 404);
        abort_unless($order->status === Order::STATUS_COMPLETED, 403);

        $review = $orderItem->review()->firstOrFail();
        abort_unless((int) $review->user_id === (int) $request->user()->id, 403);

        return $review;
    }

    private function syncReviewStats(int $productId, int $sellerProfileId): void
    {
        $productStats = Review::query()
            ->where('product_id', $productId)
            ->selectRaw('COUNT(*) as total, COALESCE(AVG(rating), 0) as avg_rating')
            ->first();

        Product::query()->whereKey($productId)->update([
            'reviews_count' => (int) ($productStats->total ?? 0),
            'rating_avg' => round((float) ($productStats->avg_rating ?? 0), 2),
        ]);

        $sellerStats = Review::query()
            ->where('seller_profile_id', $sellerProfileId)
            ->selectRaw('COUNT(*) as total, COALESCE(AVG(seller_rating), 0) as avg_rating')
            ->first();

        SellerProfile::query()->whereKey($sellerProfileId)->update([
            'total_reviews' => (int) ($sellerStats->total ?? 0),
            'rating_avg' => round((float) ($sellerStats->avg_rating ?? 0), 2),
        ]);
    }

    public function reply(Request $request, Review $review): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isSeller() && (int) $review->seller_profile_id === (int) $user->sellerProfile->id, 403);

        $validated = $request->validate([
            'seller_reply' => ['required', 'string', 'min:3', 'max:600'],
        ]);

        $review->update([
            'seller_reply' => trim($validated['seller_reply']),
            'seller_replied_at' => now(),
        ]);

        return back()->with('status', 'Balasan ulasan berhasil disimpan.');
    }
}
