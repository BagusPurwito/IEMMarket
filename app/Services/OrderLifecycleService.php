<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerBalanceTransaction;
use App\Models\SellerProfile;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderLifecycleService
{
    public function submitPaymentProof(
        Order $order,
        User $buyer,
        string $proofPath,
        ImageStorageService $imageStorage,
        ?Request $request = null,
    ): Order {
        $previousPath = null;

        try {
            $updated = DB::transaction(function () use ($order, $buyer, $proofPath, $request, &$previousPath): Order {
                $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

                if ((int) $locked->buyer_id !== (int) $buyer->id) {
                    throw new AuthorizationException();
                }

                if ($locked->status !== Order::STATUS_PENDING_PAYMENT) {
                    throw ValidationException::withMessages(['order' => __('shop.orders.proof_order_unavailable')]);
                }

                if ($locked->payment_due_at !== null && $locked->payment_due_at->isPast()) {
                    throw ValidationException::withMessages(['order' => __('shop.orders.payment_expired')]);
                }

                $previousPath = $locked->payment_proof_path;
                $locked->update([
                    'payment_proof_path' => $proofPath,
                    'payment_proof_submitted_at' => now(),
                ]);

                $reviewerIds = config('payments.reviewer_user_ids', []);
                $reviewers = User::query()
                    ->whereIn('id', $reviewerIds)
                    ->get(['id', 'locale']);

                foreach ($reviewers as $reviewer) {
                    Notification::query()->create([
                        'user_id' => $reviewer->id,
                        'type' => Notification::TYPE_ORDER_STATUS,
                        'title' => __('shop.orders.proof_notification_title', ['order' => $locked->order_number], $reviewer->locale),
                        'message' => __('shop.orders.proof_notification_message', [], $reviewer->locale),
                        'action_url' => route('payments.verify.index', [], false),
                        'data' => ['order_number' => $locked->order_number],
                    ]);
                }

                ActivityLog::record('order.payment_proof_submitted', $buyer, $locked, 'Buyer submitted payment proof.', [
                    'order_number' => $locked->order_number,
                ], $request);

                return $locked->fresh();
            });
        } catch (Throwable $e) {
            $imageStorage->deletePrivate($proofPath);
            throw $e;
        }

        if ($previousPath !== null && $previousPath !== $proofPath) {
            $imageStorage->deletePrivate($previousPath);
        }

        return $updated;
    }

    public function verifyPayment(Order $order, User $reviewer, ?Request $request = null): Order
    {
        return DB::transaction(function () use ($order, $reviewer, $request): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $reviewer->isPaymentReviewer()) {
                throw new AuthorizationException();
            }

            if ($locked->status !== Order::STATUS_PENDING_PAYMENT) {
                throw ValidationException::withMessages(['order' => __('shop.orders.payment_already_verified')]);
            }

            if ($locked->payment_proof_path === null || $locked->payment_proof_submitted_at === null) {
                throw ValidationException::withMessages(['order' => __('shop.orders.proof_required_before_verification')]);
            }

            if ($locked->payment_due_at !== null && $locked->payment_proof_submitted_at->isAfter($locked->payment_due_at)) {
                throw ValidationException::withMessages(['order' => __('shop.orders.proof_submitted_late')]);
            }

            if (! Storage::disk(config('filesystems.private_disk', 'local'))->exists($locked->payment_proof_path)) {
                throw ValidationException::withMessages(['order' => __('shop.orders.proof_file_missing')]);
            }

            $locked->update([
                'status' => Order::STATUS_PAID,
                'paid_at' => now(),
            ]);

            $buyer = User::query()->findOrFail($locked->buyer_id);
            Notification::query()->create([
                'user_id' => $buyer->id,
                'type' => Notification::TYPE_ORDER_STATUS,
                'title' => __('shop.orders.payment_verified_notification_title', ['order' => $locked->order_number], $buyer->locale),
                'message' => __('shop.orders.payment_verified_notification_message', [], $buyer->locale),
                'action_url' => route('orders.show', $locked->order_number, false),
                'data' => ['order_number' => $locked->order_number],
            ]);

            $seller = SellerProfile::query()->findOrFail($locked->seller_profile_id);
            Notification::query()->create([
                'user_id' => $seller->user_id,
                'type' => Notification::TYPE_ORDER_STATUS,
                'title' => __('shop.orders.payment_verified_notification_title', ['order' => $locked->order_number], $seller->user?->locale),
                'message' => __('shop.orders.payment_verified_notification_message', [], $seller->user?->locale),
                'action_url' => route('orders.show', $locked->order_number, false),
                'data' => ['order_number' => $locked->order_number],
            ]);

            ActivityLog::record('order.payment_verified', $reviewer, $locked, 'Platform reviewer verified payment proof into platform escrow.', [
                'order_number' => $locked->order_number,
                'escrow_amount' => (int) $locked->grand_total,
                'seller_payout_amount' => (int) $locked->seller_payout_amount,
                'escrow_state' => 'held_by_platform',
            ], $request);

            return $locked->fresh();
        });
    }

    public function markProcessing(Order $order, User $sellerUser, ?Request $request = null): Order
    {
        return DB::transaction(function () use ($order, $sellerUser, $request): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $seller = SellerProfile::query()
                ->whereKey($locked->seller_profile_id)
                ->where('user_id', $sellerUser->id)
                ->lockForUpdate()
                ->first();

            if ($seller === null) {
                throw new AuthorizationException();
            }

            if ($locked->status !== Order::STATUS_PAID) {
                throw ValidationException::withMessages(['order' => __('shop.orders.processing_only_after_payment')]);
            }

            $locked->update([
                'status' => Order::STATUS_PROCESSING,
                'processed_at' => now(),
            ]);

            $buyer = User::query()->findOrFail($locked->buyer_id);
            Notification::query()->create([
                'user_id' => $locked->buyer_id,
                'type' => Notification::TYPE_ORDER_STATUS,
                'title' => __('shop.orders.processing_notification_title', ['order' => $locked->order_number], $buyer->locale),
                'message' => __('shop.orders.processing_notification_message', [], $buyer->locale),
                'action_url' => route('orders.show', $locked->order_number, false),
                'data' => ['order_number' => $locked->order_number],
            ]);

            ActivityLog::record('order.processing', $sellerUser, $locked, 'Seller marked order processing.', [], $request);

            return $locked->fresh();
        });
    }

    public function markShipped(Order $order, User $sellerUser, string $trackingNumber, ?Request $request = null): Order
    {
        return DB::transaction(function () use ($order, $sellerUser, $trackingNumber, $request): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $seller = SellerProfile::query()
                ->whereKey($locked->seller_profile_id)
                ->where('user_id', $sellerUser->id)
                ->lockForUpdate()
                ->first();

            if ($seller === null) {
                throw new AuthorizationException();
            }

            if ($locked->status !== Order::STATUS_PROCESSING) {
                throw ValidationException::withMessages(['order' => __('shop.orders.processing_required_before_shipping')]);
            }

            $locked->update([
                'status' => Order::STATUS_SHIPPED,
                'tracking_number' => trim($trackingNumber),
                'processed_at' => $locked->processed_at ?? now(),
                'shipped_at' => now(),
            ]);

            $buyer = User::query()->findOrFail($locked->buyer_id);
            Notification::query()->create([
                'user_id' => $locked->buyer_id,
                'type' => Notification::TYPE_ORDER_STATUS,
                'title' => __('shop.orders.shipping_notification_title', ['order' => $locked->order_number], $buyer->locale),
                'message' => __('shop.orders.shipping_notification_message', ['tracking_number' => $locked->tracking_number], $buyer->locale),
                'action_url' => route('orders.show', $locked->order_number, false),
                'data' => ['tracking_number' => $locked->tracking_number],
            ]);

            ActivityLog::record('order.shipped', $sellerUser, $locked, 'Seller shipped order.', [
                'tracking_number' => $locked->tracking_number,
            ], $request);

            return $locked->fresh();
        });
    }

    public function markCompleted(Order $order, User $buyer, ?Request $request = null): Order
    {
        return DB::transaction(function () use ($order, $buyer, $request): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->buyer_id !== (int) $buyer->id) {
                throw new AuthorizationException();
            }

            if ($locked->status !== Order::STATUS_SHIPPED) {
                throw ValidationException::withMessages(['order' => __('shop.orders.complete_only_after_shipping')]);
            }

            $seller = SellerProfile::query()->whereKey($locked->seller_profile_id)->lockForUpdate()->firstOrFail();
            $payout = (int) $locked->seller_payout_amount;

            // Release escrow recorded by the earlier seller-held flow, if this is a legacy order.
            $legacyEscrow = SellerBalanceTransaction::query()
                ->where('order_id', $locked->id)
                ->where('type', SellerBalanceTransaction::TYPE_PENDING_IN)
                ->where('bucket', SellerBalanceTransaction::BUCKET_PENDING)
                ->where('status', SellerBalanceTransaction::STATUS_COMPLETED)
                ->lockForUpdate()
                ->first();
            $legacyReleaseExists = SellerBalanceTransaction::query()
                ->where('order_id', $locked->id)
                ->where('type', SellerBalanceTransaction::TYPE_PENDING_RELEASE)
                ->exists();
            $pendingBefore = (int) $seller->pending_balance;
            $legacyReleaseAmount = $legacyEscrow !== null && ! $legacyReleaseExists
                ? min($pendingBefore, (int) $legacyEscrow->amount)
                : 0;
            $pendingAfter = $pendingBefore - $legacyReleaseAmount;

            $receivableBefore = (int) $seller->receivable_balance;
            $receivableAfter = $receivableBefore + $payout;

            $locked->update([
                'status' => Order::STATUS_COMPLETED,
                'completed_at' => now(),
            ]);

            $seller->update([
                'pending_balance' => $pendingAfter,
                'receivable_balance' => $receivableAfter,
                'total_sales' => (int) $seller->total_sales + 1,
            ]);

            foreach ($locked->items as $item) {
                Product::query()->whereKey($item->product_id)->increment('sold_count', $item->quantity);
            }

            if ($legacyReleaseAmount > 0) {
                SellerBalanceTransaction::query()->create([
                    'seller_profile_id' => $seller->id,
                    'order_id' => $locked->id,
                    'reference_code' => 'TRX-' . $locked->order_number . '-PEN-REL',
                    'type' => SellerBalanceTransaction::TYPE_PENDING_RELEASE,
                    'direction' => SellerBalanceTransaction::DIRECTION_DEBIT,
                    'bucket' => SellerBalanceTransaction::BUCKET_PENDING,
                    'amount' => $legacyReleaseAmount,
                    'balance_before' => $pendingBefore,
                    'balance_after' => $pendingAfter,
                    'status' => SellerBalanceTransaction::STATUS_COMPLETED,
                    'description' => 'Legacy escrow release on order completion #' . $locked->order_number,
                    'processed_at' => now(),
                ]);
            }

            SellerBalanceTransaction::query()->create([
                'seller_profile_id' => $seller->id,
                'order_id' => $locked->id,
                'reference_code' => 'TRX-' . $locked->order_number . '-REL',
                'type' => SellerBalanceTransaction::TYPE_ORDER_COMPLETED,
                'direction' => SellerBalanceTransaction::DIRECTION_CREDIT,
                'bucket' => SellerBalanceTransaction::BUCKET_RECEIVABLE,
                'amount' => $payout,
                'balance_before' => $receivableBefore,
                'balance_after' => $receivableAfter,
                'status' => SellerBalanceTransaction::STATUS_COMPLETED,
                'description' => 'Pelepasan saldo terima pesanan selesai #' . $locked->order_number,
                'processed_at' => now(),
            ]);

            $sellerUser = User::query()->findOrFail($seller->user_id);
            Notification::query()->create([
                'user_id' => $seller->user_id,
                'type' => Notification::TYPE_BALANCE_RELEASED,
                'title' => __('shop.orders.balance_released_title', ['amount' => number_format($payout, 0, ',', '.')], $sellerUser->locale),
                'message' => __('shop.orders.balance_released_message', ['order' => $locked->order_number], $sellerUser->locale),
                'action_url' => route('seller.balance.index', [], false),
                'data' => ['order_number' => $locked->order_number, 'amount' => $payout],
            ]);

            ActivityLog::record('order.completed', $buyer, $locked, 'Order completed and funds released to receivable balance.', [
                'order_number' => $locked->order_number,
                'payout' => $payout,
            ], $request);

            return $locked->fresh();
        });
    }

    public function cancelOrder(
        Order $order,
        string $reason,
        ?User $actor = null,
        bool $isAutoTimeout = false,
        ?Request $request = null,
    ): Order {
        return $this->cancelPendingOrder($order, $reason, $actor, $isAutoTimeout, false, $request);
    }

    public function rejectPayment(Order $order, User $reviewer, ?Request $request = null): Order
    {
        return $this->cancelPendingOrder(
            $order,
            Order::CANCELLATION_REASON_PAYMENT_REJECTED,
            $reviewer,
            false,
            true,
            $request,
        );
    }

    private function cancelPendingOrder(
        Order $order,
        string $reason,
        ?User $actor,
        bool $isAutoTimeout,
        bool $isPaymentRejection,
        ?Request $request,
    ): Order {
        if (! $isAutoTimeout) {
            $authorized = $isPaymentRejection
                ? $actor?->isPaymentReviewer() === true
                : $actor !== null && (int) $order->buyer_id === (int) $actor->id;

            if (! $authorized) {
                throw new AuthorizationException();
            }
        }

        return DB::transaction(function () use ($order, $reason, $actor, $isAutoTimeout, $isPaymentRejection, $request): Order {
            $identity = Order::query()
                ->select(['id', 'buyer_id', 'voucher_id', 'checkout_group_code'])
                ->whereKey($order->id)
                ->firstOrFail();

            if ($identity->voucher_id !== null) {
                $groupQuery = Order::query()
                    ->where('buyer_id', $identity->buyer_id)
                    ->where('voucher_id', $identity->voucher_id);

                if ($identity->checkout_group_code !== null) {
                    $groupQuery->where('checkout_group_code', $identity->checkout_group_code);
                }

                // Lock split orders in a stable order so only the last cancellation returns the quota.
                $groupOrders = $groupQuery->orderBy('id')->lockForUpdate()->get();
                $locked = $groupOrders->firstWhere('id', $identity->id);
                if ($locked === null) {
                    throw new AuthorizationException();
                }
            } else {
                $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
                $groupOrders = collect([$locked]);
            }

            $locked->load('items');

            if (! $isAutoTimeout) {
                $authorized = $isPaymentRejection
                    ? $actor?->isPaymentReviewer() === true
                    : $actor !== null && (int) $locked->buyer_id === (int) $actor->id;

                if (! $authorized) {
                    throw new AuthorizationException();
                }
            }

            if ($isAutoTimeout && (
                $locked->status !== Order::STATUS_PENDING_PAYMENT
                || $locked->payment_proof_path !== null
                || $locked->payment_due_at === null
                || $locked->payment_due_at->isFuture()
            )) {
                return $locked->fresh();
            }

            if ($isPaymentRejection) {
                if ($locked->status !== Order::STATUS_PENDING_PAYMENT) {
                    throw ValidationException::withMessages(['order' => __('shop.orders.payment_already_verified')]);
                }

                if ($locked->payment_proof_path === null || $locked->payment_proof_submitted_at === null) {
                    throw ValidationException::withMessages(['order' => __('shop.orders.payment_rejection_requires_proof')]);
                }
            } elseif ($isAutoTimeout && $locked->status !== Order::STATUS_PENDING_PAYMENT) {
                throw ValidationException::withMessages(['order' => __('shop.orders.cannot_cancel_status')]);
            } elseif (! $isAutoTimeout && ! $locked->canBeCancelledByBuyer()) {
                $message = $locked->status === Order::STATUS_PENDING_PAYMENT && filled($locked->payment_proof_path)
                    ? __('shop.orders.cancel_after_payment_proof')
                    : __('shop.orders.cannot_cancel_status');

                throw ValidationException::withMessages(['order' => $message]);
            }

            $products = Product::query()
                ->whereIn('id', $locked->items->pluck('product_id')->filter()->unique())
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($locked->items as $item) {
                $product = $products->get($item->product_id);
                if ($product !== null) {
                    $product->increment('stock', $item->quantity);
                }
            }

            $voucher = $locked->voucher_id !== null
                ? Voucher::query()->whereKey($locked->voucher_id)->lockForUpdate()->first()
                : null;

            $locked->update([
                'status' => Order::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            if ($locked->voucher_id !== null && $voucher !== null) {
                $hasOtherActiveInGroup = $groupOrders->contains(
                    fn (Order $groupOrder): bool => (int) $groupOrder->id !== (int) $locked->id
                        && $groupOrder->status !== Order::STATUS_CANCELLED,
                );

                if (! $hasOtherActiveInGroup && $voucher->used_count > 0) {
                    $voucher->decrement('used_count');
                }
            }

            $buyer = User::query()->findOrFail($locked->buyer_id);
            Notification::query()->create([
                'user_id' => $locked->buyer_id,
                'type' => Notification::TYPE_ORDER_STATUS,
                'title' => $isPaymentRejection
                    ? __('shop.orders.payment_rejected_notification_title', ['order' => $locked->order_number], $buyer->locale)
                    : __('shop.orders.cancellation_notification_title', ['order' => $locked->order_number], $buyer->locale),
                'message' => $isAutoTimeout
                    ? __('shop.orders.payment_timeout_cancelled', [], $buyer->locale)
                    : ($isPaymentRejection
                        ? __('shop.orders.payment_rejected_notification_message', [], $buyer->locale)
                        : $reason),
                'action_url' => route('orders.show', $locked->order_number, false),
                'data' => ['order_number' => $locked->order_number],
            ]);

            $event = $isAutoTimeout
                ? 'order.auto_cancelled'
                : ($isPaymentRejection ? 'order.payment_rejected' : 'order.cancelled');
            $activityDescription = $isPaymentRejection
                ? __('shop.orders.payment_rejection_reason')
                : $reason;

            ActivityLog::record(
                $event,
                $actor,
                $locked,
                $activityDescription,
                ['order_number' => $locked->order_number],
                $request,
            );

            return $locked->fresh();
        });
    }

    public function openDispute(
        Order $order,
        User $buyer,
        string $reason,
        UploadedFile $evidence,
        ImageStorageService $imageStorage,
        ?Request $request = null,
    ): Order {
        $evidencePath = $imageStorage->storeUploadedImage($evidence, 'disputes', $order->dispute_evidence_path, 1280, 82);

        try {
            return DB::transaction(function () use ($order, $buyer, $reason, $evidencePath, $request): Order {
                $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== Order::STATUS_SHIPPED) {
                    throw ValidationException::withMessages(['dispute_reason' => 'Komplain hanya tersedia saat pesanan berstatus dikirim.']);
                }

                $locked->update([
                    'status' => Order::STATUS_DISPUTED,
                    'disputed_at' => now(),
                    'dispute_reason' => trim($reason),
                    'dispute_evidence_path' => $evidencePath,
                ]);

                Notification::query()->create([
                    'user_id' => $locked->sellerProfile->user_id,
                    'type' => Notification::TYPE_ORDER_STATUS,
                    'title' => 'Komplain Pesanan #' . $locked->order_number,
                    'message' => 'Pembeli mengajukan komplain dengan bukti unboxing.',
                    'action_url' => route('orders.show', $locked->order_number, false),
                    'data' => ['order_number' => $locked->order_number],
                ]);

                ActivityLog::record('order.disputed', $buyer, $locked, 'Buyer opened dispute with unboxing evidence.', [
                    'order_number' => $locked->order_number,
                ], $request);

                return $locked->fresh();
            });
        } catch (Throwable $e) {
            $imageStorage->delete($evidencePath);
            throw $e;
        }
    }
}
