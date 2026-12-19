<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderLifecycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SellerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $seller = $request->user()->sellerProfile;
        $status = (string) $request->query('status', 'all');

        $query = $seller->orders()->with(['buyer:id,name,username', 'items']);
        if ($status !== 'all' && $status !== '') {
            $query->status($status);
        } else {
            $status = 'all';
        }

        return view('seller.orders', [
            'seller' => $seller,
            'orders' => $query->paginate(12)->withQueryString(),
            'statusFilter' => $status,
        ]);
    }

    public function process(Request $request, Order $order, OrderLifecycleService $lifecycle): RedirectResponse
    {
        $this->authorize('manageAsSeller', $order);

        $lifecycle->markProcessing($order, $request->user(), $request);

        return redirect()->route('orders.show', $order->order_number)->with('status', __('shop.orders.process_success'));
    }

    public function ship(Request $request, Order $order, OrderLifecycleService $lifecycle): RedirectResponse
    {
        $this->authorize('manageAsSeller', $order);

        $validated = $request->validate([
            'tracking_number' => ['required', 'string', 'min:5', 'max:100'],
        ]);

        $lifecycle->markShipped($order, $request->user(), $validated['tracking_number'], $request);

        return redirect()->route('orders.show', $order->order_number)->with('status', __('shop.orders.ship_success'));
    }
}
