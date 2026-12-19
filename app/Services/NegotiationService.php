<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Negotiation;
use App\Models\Notification;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NegotiationService
{
    public function submitOffer(
        User $buyer,
        Product $product,
        int $offerPrice,
        int $quantity = 1,
        ?string $note = null,
        ?Request $request = null,
    ): Negotiation {
        $this->guardBuyerCanNegotiate($buyer, $product, $quantity);

        $minOffer = $product->getMinimumAllowedOffer();
        if ($offerPrice < $minOffer) {
            throw ValidationException::withMessages([
                'offer_price' => __('shop.nego.below_minimum', ['min' => number_format($minOffer, 0, ',', '.')]),
            ]);
        }

        if ($offerPrice >= $product->price) {
            throw ValidationException::withMessages([
                'offer_price' => __('shop.nego.must_be_lower'),
            ]);
        }

        return DB::transaction(function () use ($buyer, $product, $offerPrice, $quantity, $note, $request): Negotiation {
            $lockedProduct = Product::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            $this->guardBuyerCanNegotiate($buyer, $lockedProduct, $quantity);
            $minOffer = $lockedProduct->getMinimumAllowedOffer();
            if ($offerPrice < $minOffer) {
                throw ValidationException::withMessages(['offer_price' => __('shop.nego.below_minimum', ['min' => number_format($minOffer, 0, ',', '.')])]);
            }
            if ($offerPrice >= $lockedProduct->price) {
                throw ValidationException::withMessages(['offer_price' => __('shop.nego.must_be_lower')]);
            }

            $conversation = Conversation::query()->firstOrCreate(
                ['buyer_id' => $buyer->id, 'seller_profile_id' => $lockedProduct->seller_profile_id],
                ['product_id' => $lockedProduct->id]
            );

            $open = Negotiation::query()
                ->where('product_id', $lockedProduct->id)
                ->where('buyer_id', $buyer->id)
                ->whereIn('status', [Negotiation::STATUS_PENDING, Negotiation::STATUS_COUNTERED])
                ->lockForUpdate()
                ->latest()
                ->first();

            if ($open !== null && (
                ($open->expires_at !== null && $open->expires_at->isPast())
                || $open->hasSignificantPriceChange($lockedProduct)
            )) {
                $open->update(['status' => Negotiation::STATUS_EXPIRED]);
                $open = null;
            }

            if ($open !== null && $open->status === Negotiation::STATUS_COUNTERED) {
                if (! $open->canAdvanceRound()) {
                    throw ValidationException::withMessages([
                        'offer_price' => __('shop.nego.rounds_exhausted', ['max' => $open->roundLimit()]),
                    ]);
                }

                $open->update([
                    'buyer_offer_price' => $offerPrice,
                    'quantity' => $quantity,
                    'round_count' => $open->round_count + 1,
                    'last_actor' => 'buyer',
                    'status' => Negotiation::STATUS_PENDING,
                    'buyer_note' => $note,
                    'expires_at' => now()->addHours(48),
                ]);
                $negotiation = $open->fresh();
            } elseif ($open !== null && $open->status === Negotiation::STATUS_PENDING) {
                $open->update([
                    'buyer_offer_price' => $offerPrice,
                    'quantity' => $quantity,
                    'buyer_note' => $note,
                    'expires_at' => now()->addHours(48),
                ]);
                $negotiation = $open->fresh();
            } else {
                $negotiation = Negotiation::query()->create([
                    'product_id' => $lockedProduct->id,
                    'buyer_id' => $buyer->id,
                    'seller_profile_id' => $lockedProduct->seller_profile_id,
                    'conversation_id' => $conversation->id,
                    'initial_product_price' => $lockedProduct->price,
                    'buyer_offer_price' => $offerPrice,
                    'quantity' => $quantity,
                    'round_count' => 1,
                    'max_rounds' => min(Negotiation::MAX_ROUNDS, max(1, (int) ($lockedProduct->max_nego_rounds ?: Negotiation::MAX_ROUNDS))),
                    'last_actor' => 'buyer',
                    'status' => Negotiation::STATUS_PENDING,
                    'buyer_note' => $note,
                    'expires_at' => now()->addHours(48),
                ]);
            }

            $body = "Mengajukan penawaran Rp" . number_format($offerPrice, 0, ',', '.') . " untuk {$lockedProduct->name} (Ronde {$negotiation->round_count}/{$negotiation->max_rounds}).";
            $this->recordNegoMessage($conversation, $buyer, $lockedProduct, $negotiation, Message::TYPE_NEGO_OFFER, $body, [
                'offer_price' => $offerPrice,
                'round' => $negotiation->round_count,
                'note' => $note,
            ], true);

            Notification::query()->create([
                'user_id' => $lockedProduct->sellerProfile->user_id,
                'type' => Notification::TYPE_NEGO_OFFER,
                'title' => 'Penawaran Nego Baru: ' . $lockedProduct->name,
                'message' => $buyer->name . ' menawar Rp' . number_format($offerPrice, 0, ',', '.') . '.',
                'action_url' => route('chat.show', $conversation->id, false),
                'data' => ['negotiation_id' => $negotiation->id, 'offer_price' => $offerPrice],
            ]);

            ActivityLog::record('nego.offer_submitted', $buyer, $negotiation, 'Buyer submitted negotiation offer.', [
                'product_id' => $lockedProduct->id,
                'offer_price' => $offerPrice,
            ], $request);

            return $negotiation;
        });
    }

    public function counterOffer(
        User $sellerUser,
        Negotiation $negotiation,
        int $counterPrice,
        ?string $note = null,
        ?Request $request = null,
    ): Negotiation {
        return DB::transaction(function () use ($sellerUser, $negotiation, $counterPrice, $note, $request): Negotiation {
            $locked = Negotiation::query()->whereKey($negotiation->id)->lockForUpdate()->firstOrFail();
            $product = Product::query()->whereKey($locked->product_id)->lockForUpdate()->firstOrFail();

            if (! $product->is_active
                || $product->stock < max(1, (int) $locked->quantity)
                || ($locked->expires_at !== null && $locked->expires_at->isPast())
                || $locked->hasSignificantPriceChange($product)) {
                $locked->update(['status' => Negotiation::STATUS_EXPIRED]);

                return $locked->fresh();
            }

            if ($locked->status !== Negotiation::STATUS_PENDING || $locked->last_actor !== 'buyer') {
                throw ValidationException::withMessages(['counter_price' => __('shop.nego.wrong_turn')]);
            }

            if (! $locked->canAdvanceRound()) {
                throw ValidationException::withMessages([
                    'counter_price' => __('shop.nego.rounds_exhausted', ['max' => $locked->roundLimit()]),
                ]);
            }

            $minAllowed = $product->getMinimumAllowedOffer();
            if ($counterPrice < $minAllowed || $counterPrice > $product->price) {
                throw ValidationException::withMessages([
                    'counter_price' => __('shop.nego.counter_invalid_range', [
                        'min' => number_format($minAllowed, 0, ',', '.'),
                        'max' => number_format($product->price, 0, ',', '.'),
                    ]),
                ]);
            }

            $locked->update([
                'seller_counter_price' => $counterPrice,
                'round_count' => $locked->round_count + 1,
                'last_actor' => 'seller',
                'status' => Negotiation::STATUS_COUNTERED,
                'seller_note' => $note,
                'expires_at' => now()->addHours(48),
            ]);

            $conversation = Conversation::query()->findOrFail($locked->conversation_id);
            $body = "Penjual mengajukan counter-offer Rp" . number_format($counterPrice, 0, ',', '.') . " (Ronde {$locked->round_count}/{$locked->max_rounds}).";
            $this->recordNegoMessage($conversation, $sellerUser, $product, $locked, Message::TYPE_NEGO_COUNTER, $body, [
                'counter_price' => $counterPrice,
                'round' => $locked->round_count,
                'note' => $note,
            ], false);

            Notification::query()->create([
                'user_id' => $locked->buyer_id,
                'type' => Notification::TYPE_NEGO_COUNTER,
                'title' => 'Counter-Offer: ' . $product->name,
                'message' => 'Toko menawarkan Rp' . number_format($counterPrice, 0, ',', '.') . '.',
                'action_url' => route('chat.show', $conversation->id, false),
                'data' => ['negotiation_id' => $locked->id, 'counter_price' => $counterPrice],
            ]);

            ActivityLog::record('nego.counter_submitted', $sellerUser, $locked, 'Seller submitted counter offer.', [
                'counter_price' => $counterPrice,
            ], $request);

            return $locked->fresh();
        });
    }

    public function accept(User $actor, Negotiation $negotiation, ?Request $request = null): Negotiation
    {
        return DB::transaction(function () use ($actor, $negotiation, $request): Negotiation {
            $locked = Negotiation::query()->whereKey($negotiation->id)->lockForUpdate()->firstOrFail();
            $product = Product::query()->whereKey($locked->product_id)->lockForUpdate()->firstOrFail();

            if (! $product->is_active || $product->stock < max(1, (int) $locked->quantity)) {
                $locked->update(['status' => Negotiation::STATUS_EXPIRED]);

                return $locked->fresh();
            }

            if ($locked->expires_at !== null && $locked->expires_at->isPast()) {
                $locked->update(['status' => Negotiation::STATUS_EXPIRED]);

                return $locked->fresh();
            }

            if ($locked->hasSignificantPriceChange($product)) {
                $locked->update(['status' => Negotiation::STATUS_EXPIRED]);

                return $locked->fresh();
            }

            $isSeller = $actor->isSeller() && (int) $actor->sellerProfile->id === (int) $locked->seller_profile_id;
            $isBuyer = (int) $actor->id === (int) $locked->buyer_id;

            if ($locked->status === Negotiation::STATUS_PENDING && $locked->last_actor === 'buyer' && $isSeller) {
                $lockedPrice = (int) $locked->buyer_offer_price;
                $actorIsBuyer = false;
                $recipientUserId = $locked->buyer_id;
            } elseif ($locked->status === Negotiation::STATUS_COUNTERED && $locked->last_actor === 'seller' && $isBuyer) {
                $lockedPrice = (int) $locked->seller_counter_price;
                $actorIsBuyer = true;
                $recipientUserId = $product->sellerProfile->user_id;
            } else {
                throw ValidationException::withMessages(['negotiation' => __('shop.nego.wrong_turn')]);
            }

            $expiresAt = now()->addHours(Negotiation::LOCK_DURATION_HOURS);

            $locked->update([
                'locked_price' => $lockedPrice,
                'status' => Negotiation::STATUS_ACCEPTED,
                'accepted_at' => now(),
                'expires_at' => $expiresAt,
            ]);

            $product->update([
                'last_nego_deal_price' => $lockedPrice,
                'last_nego_deal_at' => now(),
                'nego_deals_count' => (int) $product->nego_deals_count + 1,
            ]);

            $conversation = Conversation::query()->findOrFail($locked->conversation_id);
            $body = "Deal disepakati pada harga terkunci Rp" . number_format($lockedPrice, 0, ',', '.') . " (berlaku 24 jam).";
            $this->recordNegoMessage($conversation, $actor, $product, $locked, Message::TYPE_NEGO_ACCEPTED, $body, [
                'locked_price' => $lockedPrice,
                'expires_at' => $expiresAt->toIso8601String(),
            ], $actorIsBuyer);

            Notification::query()->create([
                'user_id' => $recipientUserId,
                'type' => Notification::TYPE_NEGO_ACCEPTED,
                'title' => 'Nego Disepakati: ' . $product->name,
                'message' => 'Harga terkunci Rp' . number_format($lockedPrice, 0, ',', '.') . ' berlaku 24 jam.',
                'action_url' => route('products.show', $product->slug, false),
                'data' => ['negotiation_id' => $locked->id, 'locked_price' => $lockedPrice],
            ]);

            ActivityLog::record('nego.accepted', $actor, $locked, 'Negotiation deal accepted and locked for 24 hours.', [
                'locked_price' => $lockedPrice,
            ], $request);

            return $locked->fresh();
        });
    }

    public function reject(User $actor, Negotiation $negotiation, ?string $note = null, ?Request $request = null): Negotiation
    {
        return DB::transaction(function () use ($actor, $negotiation, $note, $request): Negotiation {
            $locked = Negotiation::query()->whereKey($negotiation->id)->lockForUpdate()->firstOrFail();
            $product = Product::query()->whereKey($locked->product_id)->firstOrFail();

            if (! in_array($locked->status, [Negotiation::STATUS_PENDING, Negotiation::STATUS_COUNTERED], true)) {
                throw ValidationException::withMessages(['negotiation' => __('shop.nego.wrong_turn')]);
            }

            $isBuyer = (int) $actor->id === (int) $locked->buyer_id;
            $update = ['status' => Negotiation::STATUS_REJECTED];
            if ($note !== null) {
                $update[$isBuyer ? 'buyer_note' : 'seller_note'] = $note;
            }
            $locked->update($update);

            $conversation = Conversation::query()->findOrFail($locked->conversation_id);
            $body = 'Penawaran negosiasi ditolak' . ($note ? ": {$note}" : '.');
            $this->recordNegoMessage($conversation, $actor, $product, $locked, Message::TYPE_NEGO_REJECTED, $body, [
                'note' => $note,
            ], $isBuyer);

            $recipientUserId = $isBuyer ? $product->sellerProfile->user_id : $locked->buyer_id;
            Notification::query()->create([
                'user_id' => $recipientUserId,
                'type' => Notification::TYPE_NEGO_REJECTED,
                'title' => 'Nego Ditolak: ' . $product->name,
                'message' => $body,
                'action_url' => route('chat.show', $conversation->id, false),
                'data' => ['negotiation_id' => $locked->id],
            ]);

            ActivityLog::record('nego.rejected', $actor, $locked, 'Negotiation offer declined.', [], $request);

            return $locked->fresh();
        });
    }

    private function guardBuyerCanNegotiate(User $buyer, Product $product, int $quantity): void
    {
        if ($buyer->sellerProfile !== null && (int) $buyer->sellerProfile->id === (int) $product->seller_profile_id) {
            throw ValidationException::withMessages(['offer_price' => __('shop.nego.cannot_own')]);
        }

        if (! $product->isNegotiationAllowed() || $product->stock < $quantity) {
            throw ValidationException::withMessages(['offer_price' => __('shop.nego.unavailable')]);
        }
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function recordNegoMessage(
        Conversation $conversation,
        User $sender,
        Product $product,
        Negotiation $negotiation,
        string $type,
        string $body,
        array $metadata,
        bool $senderIsBuyer,
    ): void {
        Message::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $sender->id,
            'product_id' => $product->id,
            'negotiation_id' => $negotiation->id,
            'type' => $type,
            'body' => $body,
            'metadata' => $metadata,
        ]);

        $conversation->forceFill([
            'product_id' => $product->id,
            'last_message_at' => now(),
            'seller_unread_count' => $senderIsBuyer ? (int) ($conversation->seller_unread_count ?? 0) + 1 : (int) ($conversation->seller_unread_count ?? 0),
            'buyer_unread_count' => $senderIsBuyer ? (int) ($conversation->buyer_unread_count ?? 0) : (int) ($conversation->buyer_unread_count ?? 0) + 1,
        ])->save();
    }
}
