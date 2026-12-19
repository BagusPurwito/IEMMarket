<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\ProductQuestion;
use App\Models\User;

class ProductQuestionPolicy
{
    public function ask(User $user, Product $product): bool
    {
        if (! $product->is_active) {
            return false;
        }

        // Prevent store owners from seeding fake buyer questions on their own listings.
        return $user->sellerProfile === null
            || (int) $product->seller_profile_id !== (int) $user->sellerProfile->id;
    }

    public function answer(User $user, ProductQuestion $question): bool
    {
        return $user->isSeller()
            && $question->product !== null
            && (int) $question->product->seller_profile_id === (int) $user->sellerProfile->id;
    }
}
