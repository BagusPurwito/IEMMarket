<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function create(User $user): bool
    {
        return $user->isSeller();
    }

    public function update(User $user, Product $product): bool
    {
        return $user->isSeller()
            && (int) $product->seller_profile_id === (int) $user->sellerProfile->id;
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->update($user, $product);
    }

    public function interactAsBuyer(User $user, Product $product): bool
    {
        if (! $product->is_active) {
            return false;
        }

        return $user->sellerProfile === null
            || (int) $product->seller_profile_id !== (int) $user->sellerProfile->id;
    }
}
