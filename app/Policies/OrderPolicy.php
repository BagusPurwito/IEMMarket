<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        if ((int) $order->buyer_id === (int) $user->id) {
            return true;
        }

        return $user->isSeller()
            && (int) $order->seller_profile_id === (int) $user->sellerProfile->id;
    }

    public function cancel(User $user, Order $order): bool
    {
        return (int) $order->buyer_id === (int) $user->id;
    }

    public function complete(User $user, Order $order): bool
    {
        return (int) $order->buyer_id === (int) $user->id;
    }

    public function dispute(User $user, Order $order): bool
    {
        return (int) $order->buyer_id === (int) $user->id
            && $order->canBeDisputedByBuyer();
    }

    public function submitPaymentProof(User $user, Order $order): bool
    {
        return (int) $order->buyer_id === (int) $user->id;
    }

    public function viewPaymentProof(User $user, Order $order): bool
    {
        if (! $order->payment_proof_path) {
            return false;
        }

        return (int) $order->buyer_id === (int) $user->id
            || $user->isPaymentReviewer();
    }

    public function verifyPayment(User $user, Order $order): bool
    {
        return $user->isPaymentReviewer();
    }

    public function rejectPayment(User $user, Order $order): bool
    {
        return $user->isPaymentReviewer();
    }

    public function manageAsSeller(User $user, Order $order): bool
    {
        return $user->isSeller()
            && (int) $order->seller_profile_id === (int) $user->sellerProfile->id;
    }
}
