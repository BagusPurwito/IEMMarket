<?php

namespace App\Http\Controllers;

use App\Http\Requests\Shop\SendMessageRequest;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ChatController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $conversations = $this->userConversations($user);
        $activeConversation = $conversations->first();

        return view('chat.index', [
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'chatPayload' => $activeConversation ? $this->buildConversationPayload($activeConversation, $user) : null,
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $request->validate([
            'seller_profile_id' => ['required', 'integer', 'exists:seller_profiles,id'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
        ]);

        $user = $request->user();
        $seller = SellerProfile::query()->whereKey((int) $request->input('seller_profile_id'))->where('is_active', true)->firstOrFail();

        if ($user->sellerProfile && (int) $user->sellerProfile->id === (int) $seller->id) {
            return back()->withErrors(['chat' => __('shop.chat.cannot_chat_own')]);
        }

        $productId = $request->filled('product_id') ? (int) $request->input('product_id') : null;
        if ($productId !== null) {
            Product::query()->whereKey($productId)->where('seller_profile_id', $seller->id)->firstOrFail();
        }

        $conversation = Conversation::query()->firstOrCreate(
            ['buyer_id' => $user->id, 'seller_profile_id' => $seller->id],
            ['product_id' => $productId, 'last_message_at' => now()]
        );

        return redirect()->route('chat.show', $conversation->id);
    }

    public function show(Request $request, Conversation $conversation): View
    {
        $this->authorize('view', $conversation);

        $user = $request->user();
        $this->markConversationRead($conversation, $user);

        return view('chat.index', [
            'conversations' => $this->userConversations($user),
            'activeConversation' => $conversation->load(['buyer', 'sellerProfile', 'product']),
            'chatPayload' => $this->buildConversationPayload($conversation, $user),
        ]);
    }

    public function messages(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $user = $request->user();
        $this->markConversationRead($conversation, $user);

        return response()->json([
            'status' => 'ok',
            'data' => $this->buildConversationPayload($conversation, $user),
        ], Response::HTTP_OK);
    }

    public function sendMessage(SendMessageRequest $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('sendMessage', $conversation);

        $user = $request->user();
        $isBuyer = (int) $conversation->buyer_id === (int) $user->id;
        $body = trim((string) $request->input('body'));

        $message = Message::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'product_id' => $request->input('product_id') ?? $conversation->product_id,
            'type' => Message::TYPE_TEXT,
            'body' => $body,
        ]);

        $conversation->forceFill([
            'last_message_at' => now(),
            'seller_unread_count' => $isBuyer ? (int) ($conversation->seller_unread_count ?? 0) + 1 : (int) ($conversation->seller_unread_count ?? 0),
            'buyer_unread_count' => $isBuyer ? (int) ($conversation->buyer_unread_count ?? 0) : (int) ($conversation->buyer_unread_count ?? 0) + 1,
        ])->save();

        $recipientId = $isBuyer ? $conversation->sellerProfile->user_id : $conversation->buyer_id;
        Notification::query()->create([
            'user_id' => $recipientId,
            'type' => Notification::TYPE_CHAT_MESSAGE,
            'title' => 'Pesan Baru dari ' . $user->name,
            'message' => mb_substr($body, 0, 120),
            'action_url' => route('chat.show', $conversation->id, false),
            'data' => ['conversation_id' => $conversation->id],
        ]);

        return response()->json([
            'status' => 'ok',
            'data' => $this->serializeMessage($message->load('sender:id,name,username')),
        ], Response::HTTP_CREATED);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Conversation>
     */
    private function userConversations(User $user)
    {
        $sellerProfileId = $user->sellerProfile?->id;

        return Conversation::query()
            ->where(function ($query) use ($user, $sellerProfileId): void {
                $query->where('buyer_id', $user->id);
                if ($sellerProfileId !== null) {
                    $query->orWhere('seller_profile_id', $sellerProfileId);
                }
            })
            ->with(['buyer:id,name,username', 'sellerProfile:id,user_id,store_name,store_slug', 'product:id,name,slug,price', 'latestMessage'])
            ->orderByDesc('last_message_at')
            ->get();
    }

    private function markConversationRead(Conversation $conversation, User $user): void
    {
        $isBuyer = (int) $conversation->buyer_id === (int) $user->id;

        $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $conversation->forceFill([
            $isBuyer ? 'buyer_unread_count' : 'seller_unread_count' => 0,
        ])->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildConversationPayload(Conversation $conversation, User $user): array
    {
        $conversation->loadMissing([
            'buyer:id,name,username',
            'sellerProfile:id,user_id,store_name,store_slug',
            'product:id,name,slug,price,is_negotiable',
            'messages.sender:id,name,username',
            'messages.product:id,name,slug,price',
            'negotiations.product:id,name,slug,price,min_negotiable_price,is_active,stock',
        ]);

        $isBuyer = (int) $conversation->buyer_id === (int) $user->id;

        return [
            'conversation' => [
                'id' => $conversation->id,
                'role' => $isBuyer ? 'buyer' : 'seller',
                'peer_name' => $isBuyer ? $conversation->sellerProfile->store_name : $conversation->buyer->name,
                'store_url' => route('stores.show', $conversation->sellerProfile->store_slug),
                'product' => $conversation->product ? [
                    'id' => $conversation->product->id,
                    'name' => $conversation->product->name,
                    'slug' => $conversation->product->slug,
                    'price' => (int) $conversation->product->price,
                    'url' => route('products.show', $conversation->product->slug),
                ] : null,
            ],
            'messages' => $conversation->messages->map(fn (Message $m): array => $this->serializeMessage($m))->values()->all(),
            'negotiations' => $conversation->negotiations->map(fn ($n): array => [
                'id' => $n->id,
                'product_id' => $n->product_id,
                'product_name' => $n->product?->name,
                'product_price' => (int) ($n->product?->price ?? $n->initial_product_price),
                'product_url' => $n->product ? route('products.show', $n->product->slug) : null,
                'buyer_offer_price' => (int) $n->buyer_offer_price,
                'seller_counter_price' => $n->seller_counter_price ? (int) $n->seller_counter_price : null,
                'locked_price' => $n->locked_price ? (int) $n->locked_price : null,
                'round_count' => (int) $n->round_count,
                'max_rounds' => $n->roundLimit(),
                'last_actor' => $n->last_actor,
                'status' => $n->status,
                'is_lock_valid' => $n->isLockValid($n->product),
                'expires_at' => $n->expires_at?->toIso8601String(),
                'can_accept' => ($n->status === 'pending' && $n->last_actor === 'buyer' && ! $isBuyer)
                    || ($n->status === 'countered' && $n->last_actor === 'seller' && $isBuyer),
                'can_counter' => $n->status === 'pending' && $n->last_actor === 'buyer' && ! $isBuyer && $n->canAdvanceRound(),
                'can_reject' => in_array($n->status, ['pending', 'countered'], true),
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMessage(Message $message): array
    {
        return [
            'id' => $message->id,
            'sender_id' => $message->sender_id,
            'sender_name' => $message->sender?->name ?? 'User',
            'type' => $message->type,
            'body' => $message->body,
            'metadata' => $message->metadata ?? [],
            'created_at' => $message->created_at->format('H:i'),
        ];
    }
}
