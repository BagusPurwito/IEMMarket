<?php

namespace App\Http\Controllers;

use App\Http\Requests\Catalog\AnswerQuestionRequest;
use App\Http\Requests\Catalog\StoreQuestionRequest;
use App\Models\ActivityLog;
use App\Models\Notification;
use App\Models\Product;
use App\Models\ProductQuestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class ProductQuestionController extends Controller
{
    public function store(StoreQuestionRequest $request, Product $product): RedirectResponse|JsonResponse
    {
        if (! $product->is_active || ! $product->sellerProfile || ! $product->sellerProfile->is_active) {
            abort(404);
        }

        $user = $request->user();
        if ($user->cannot('ask', [ProductQuestion::class, $product])) {
            $message = __('catalog.product.cannot_ask_own');

            if ($request->expectsJson()) {
                return response()->json(['status' => 'error', 'message' => $message], Response::HTTP_FORBIDDEN);
            }

            return back()->withErrors(['question' => $message]);
        }

        $question = ProductQuestion::query()->create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'question' => trim((string) $request->input('question')),
            'is_visible' => true,
        ]);

        Notification::query()->create([
            'user_id' => $product->sellerProfile->user_id,
            'type' => Notification::TYPE_PRODUCT_QUESTION,
            'title' => 'Pertanyaan Baru: ' . $product->name,
            'message' => $user->name . ' bertanya: "' . mb_substr($question->question, 0, 100) . '"',
            'action_url' => route('products.show', $product->slug, false) . '#qa-section',
            'data' => ['product_id' => $product->id, 'question_id' => $question->id],
        ]);

        ActivityLog::record('product.question_posted', $user, $question, 'Public question posted on product.', [
            'product_id' => $product->id,
        ], $request);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'data' => $question->load('user:id,name,username'),
            ], Response::HTTP_CREATED);
        }

        return redirect(route('products.show', $product->slug) . '#qa-section')
            ->with('status', __('catalog.product.question_posted'));
    }

    public function answer(AnswerQuestionRequest $request, ProductQuestion $question): RedirectResponse|JsonResponse
    {
        $question->load(['product.sellerProfile', 'user']);
        $this->authorize('answer', $question);

        $user = $request->user();
        $question->update([
            'answer' => trim((string) $request->input('answer')),
            'answered_by' => $user->id,
            'answered_at' => now(),
        ]);

        if ($question->user_id !== $user->id) {
            Notification::query()->create([
                'user_id' => $question->user_id,
                'type' => Notification::TYPE_PRODUCT_ANSWER,
                'title' => 'Jawaban Penjual: ' . $question->product->name,
                'message' => $question->product->sellerProfile->store_name . ' menjawab pertanyaan Anda.',
                'action_url' => route('products.show', $question->product->slug, false) . '#qa-section',
                'data' => ['product_id' => $question->product_id, 'question_id' => $question->id],
            ]);
        }

        ActivityLog::record('product.question_answered', $user, $question, 'Seller replied to product Q&A.', [
            'product_id' => $question->product_id,
        ], $request);

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'data' => $question->fresh(['user:id,name,username', 'answeredBy:id,name,username']),
            ], Response::HTTP_OK);
        }

        return redirect(route('products.show', $question->product->slug) . '#qa-section')
            ->with('status', __('catalog.product.answer_posted'));
    }
}
