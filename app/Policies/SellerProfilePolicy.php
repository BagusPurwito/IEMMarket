<?php

namespace App\Policies;

use App\Models\SellerProfile;
use App\Models\User;

class SellerProfilePolicy
{
    public function view(User $user, SellerProfile $sellerProfile): bool
    {
        return (int) $sellerProfile->user_id === (int) $user->id;
    }

    public function update(User $user, SellerProfile $sellerProfile): bool
    {
        return $user->isSeller() && (int) $sellerProfile->user_id === (int) $user->id;
    }

    public function withdraw(User $user, SellerProfile $sellerProfile): bool
    {
        return $user->isSeller()
            && (int) $sellerProfile->user_id === (int) $user->id
            && $sellerProfile->is_active;
    }
}
