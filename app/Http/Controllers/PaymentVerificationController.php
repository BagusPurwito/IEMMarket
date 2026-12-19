<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderLifecycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentVerificationController extends Controller
{
    public function index(): View
    {
        $orders = Order::query()
            ->with(['buyer:id,name,email', 'sellerProfile:id,store_name', 'items'])
            ->where('status', Order::STATUS_PENDING_PAYMENT)
            ->whereNotNull('payment_proof_path')
            ->whereNotNull('payment_proof_submitted_at')
            ->orderBy('payment_proof_submitted_at')
            ->paginate(12);

        return view('payments.verify.index', compact('orders'));
    }

    public function verify(Request $request, Order $order, OrderLifecycleService $lifecycle): RedirectResponse
    {
        $this->authorize('verifyPayment', $order);

        $lifecycle->verifyPayment($order, $request->user(), $request);

        return redirect()->route('payments.verify.index')->with('status', __('shop.orders.payment_verified'));
    }

    public function reject(Request $request, Order $order, OrderLifecycleService $lifecycle): RedirectResponse
    {
        $this->authorize('rejectPayment', $order);

        $lifecycle->rejectPayment($order, $request->user(), $request);

        return redirect()->route('payments.verify.index')->with('status', __('shop.orders.payment_rejected'));
    }
}
