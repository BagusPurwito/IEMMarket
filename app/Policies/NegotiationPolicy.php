<?php

namespace App\Policies;

use App\Models\Negotiation;
use App\Models\User;

class NegotiationPolicy
{
    public function view(User $user, Negotiation $negotiation): bool
    {
        return $this->actAsBuyer($user, $negotiation)
            || $this->actAsSeller($user, $negotiation);
    }

    public function actAsBuyer(User $user, Negotiation $negotiation): bool
    {
        return (int) $negotiation->buyer_id === (int) $user->id;
    }

    public function actAsSeller(User $user, Negotiation $negotiation): bool
    {
        return $user->isSeller()
            && (int) $negotiation->seller_profile_id === (int) $user->sellerProfile->id;
    }
}
