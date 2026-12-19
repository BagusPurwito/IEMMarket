<?php

namespace App\Http\Controllers;

use App\Http\Requests\Shop\DisputeOrderRequest;
use App\Http\Requests\Shop\SubmitPaymentProofRequest;
use App\Models\Order;
use App\Services\ImageStorageService;
use App\Services\OrderLifecycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $group = trim((string) $request->query('group', ''));

        $query = $request->user()->buyerOrders()->with(['sellerProfile', 'items']);

        if ($status !== 'all' && $status !== '') {
            $query->status($status);
        } else {
            $status = 'all';
        }

        if ($group !== '') {
            $query->where('checkout_group_code', $group);
        }

        return view('orders.index', [
            'orders' => $query->paginate(10)->withQueryString(),
            'statusFilter' => $status,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorize('view', $order);

        $order->load([
            'buyer:id,name,email,phone',
            'sellerProfile',
            'items.product.primaryImage',
            'items.review',
        ]);

        return view('orders.show', [
            'order' => $order,
            'isBuyer' => (int) $order->buyer_id === (int) $request->user()->id,
            'paymentMethod' => Order::PAYMENT_METHODS[$order->payment_method_code] ?? [
                'category' => 'other',
                'va_prefix' => '',
            ],
        ]);
    }

    public function submitPaymentProof(
        SubmitPaymentProofRequest $request,
        Order $order,
        OrderLifecycleService $lifecycle,
        ImageStorageService $imageStorage,
    ): RedirectResponse {
        $this->authorize('submitPaymentProof', $order);

        try {
            $proofPath = $imageStorage->storePrivateUploadedImage(
                $request->file('payment_proof'),
                'payment-proofs',
                1600,
                82,
            );
        } catch (InvalidArgumentException|RuntimeException) {
            throw ValidationException::withMessages([
                'payment_proof' => __('shop.orders.proof_invalid'),
            ]);
        }

        $lifecycle->submitPaymentProof($order, $request->user(), $proofPath, $imageStorage, $request);

        return redirect()->route('orders.show', $order->order_number)->with('status', __('shop.orders.proof_submitted'));
    }

    public function paymentProof(Order $order, ImageStorageService $imageStorage): StreamedResponse
    {
        $this->authorize('viewPaymentProof', $order);

        $disk = Storage::disk($imageStorage->privateDiskName());
        abort_unless($disk->exists($order->payment_proof_path), 404);

        return $disk->response(
            $order->payment_proof_path,
            'payment-proof.webp',
            [
                'Content-Type' => 'image/webp',
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline',
        );
    }

    public function complete(Request $request, Order $order, OrderLifecycleService $lifecycle): RedirectResponse
    {
        $this->authorize('complete', $order);

        $lifecycle->markCompleted($order, $request->user(), $request);

        return redirect()->route('orders.show', $order->order_number)->with('status', __('shop.orders.completed_success'));
    }

    public function cancel(Request $request, Order $order, OrderLifecycleService $lifecycle): RedirectResponse
    {
        $this->authorize('cancel', $order);

        $request->validate(['cancellation_reason' => ['nullable', 'string', 'max:255']]);
        $reason = trim((string) $request->input('cancellation_reason', __('shop.orders.default_cancel_reason')));

        $lifecycle->cancelOrder($order, $reason ?: __('shop.orders.default_cancel_reason'), $request->user(), false, $request);

        return redirect()->route('orders.show', $order->order_number)->with('status', __('shop.orders.cancelled_success'));
    }

    public function dispute(
        DisputeOrderRequest $request,
        Order $order,
        OrderLifecycleService $lifecycle,
        ImageStorageService $imageStorage,
    ): RedirectResponse {
        $this->authorize('dispute', $order);

        try {
            $lifecycle->openDispute(
                $order,
                $request->user(),
                (string) $request->input('dispute_reason'),
                $request->file('dispute_evidence'),
                $imageStorage,
                $request
            );
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['dispute_evidence' => $e->getMessage()]);
        }

        return redirect()->route('orders.show', $order->order_number)->with('status', __('shop.orders.dispute_submitted'));
    }
}
