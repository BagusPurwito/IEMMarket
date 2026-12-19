@extends('layouts.app')

@section('title', __('shop.orders.detail_title') . ' ' . $order->order_number)

@section('content')
    @php
        $isPendingPayment = $order->status === \App\Models\Order::STATUS_PENDING_PAYMENT;
        $isPaymentProofRejected = $isBuyer && $order->isCancelledForInvalidPaymentProof();
        $paymentRejectionNote = $isPaymentProofRejected ? $order->paymentRejectionNote() : null;
        $paymentExpired = $order->payment_due_at !== null && $order->payment_due_at->isPast();
        $paymentReference = $order->payment_virtual_account ?: $order->order_number;
    @endphp

    <div class="mb-6">
        <a href="{{ route('orders.index') }}" class="text-xs text-[#E5A93C] hover:underline">← {{ __('shop.orders.title') }}</a>
        <h1 class="mt-2 text-2xl font-bold">{{ __('shop.orders.detail_title') }}</h1>
        <p class="mt-1 font-mono text-sm text-[var(--text-secondary)]">
            {{ $order->order_number }} · {{ $order->display_status_label }}
        </p>
    </div>

    @if ($isPaymentProofRejected)
        <div role="status" class="mb-6 rounded-xl border border-rose-500/40 bg-rose-500/10 p-4 text-rose-800 dark:text-rose-200">
            <p class="font-semibold">{{ __('shop.orders.payment_proof_invalid') }}</p>
            @if ($paymentRejectionNote)
                <p class="mt-1 text-sm"><span class="font-medium">{{ __('shop.orders.payment_rejection_note_label') }}:</span> {{ $paymentRejectionNote }}</p>
            @endif
        </div>
    @endif

    <div class="grid items-start gap-5 lg:grid-cols-12">
        <section class="surface-card space-y-5 rounded-2xl p-5 lg:col-span-8">
            <div class="space-y-4">
                @foreach ($order->items as $item)
                    @php
                        $productImageUrl = $item->product?->primaryImage?->url;
                        if (blank($productImageUrl) && filled($item->product_image)) {
                            $productImageUrl = Storage::disk(config('filesystems.default'))->url($item->product_image);
                        }
                    @endphp
                    <article class="flex gap-4 border-b border-[var(--border-subtle)] pb-4 last:border-0">
                        <div class="relative flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[var(--bg-elevated)]">
                            @if (filled($productImageUrl))
                                <img
                                    src="{{ $productImageUrl }}"
                                    alt="{{ $item->product_name }}"
                                    data-order-product-image
                                    class="h-full w-full object-cover"
                                >
                            @endif
                            <div data-order-image-fallback @class(['absolute inset-0 flex flex-col items-center justify-center gap-1 text-[var(--text-secondary)]', 'hidden' => filled($productImageUrl)])>
                                <svg viewBox="0 0 24 24" aria-hidden="true" class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 8.5A2.5 2.5 0 0 1 6.5 6h11A2.5 2.5 0 0 1 20 8.5v7a2.5 2.5 0 0 1-2.5 2.5h-11A2.5 2.5 0 0 1 4 15.5v-7Z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10v4m8-4v4M8 12h8"/>
                                </svg>
                                <span class="px-1 text-center text-[9px] leading-tight">{{ __('shop.orders.product_image_unavailable') }}</span>
                            </div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="font-semibold">{{ $item->product_name }}</h2>
                            <p class="mt-1 font-mono text-sm">{{ $item->quantity }} × Rp{{ number_format($item->unit_price, 0, ',', '.') }}</p>
                            <p class="font-mono text-sm font-semibold">Rp{{ number_format($item->line_total, 0, ',', '.') }}</p>
                        </div>
                    </article>

                    @if ($isBuyer && $order->status === \App\Models\Order::STATUS_COMPLETED && ! $item->review)
                        <form method="POST" action="{{ route('reviews.store', [$order->order_number, $item->id]) }}" class="grid gap-2 rounded-xl bg-[var(--bg-elevated)] p-4 sm:grid-cols-2">
                            @csrf
                            <label class="text-xs">{{ __('shop.orders.product_rating') }}
                                <select name="rating" class="input-field mt-1" required>
                                    @for ($rating = 5; $rating >= 1; $rating--)
                                        <option value="{{ $rating }}">{{ $rating }}</option>
                                    @endfor
                                </select>
                            </label>
                            <label class="text-xs">{{ __('shop.orders.seller_rating') }}
                                <select name="seller_rating" class="input-field mt-1" required>
                                    @for ($rating = 5; $rating >= 1; $rating--)
                                        <option value="{{ $rating }}">{{ $rating }}</option>
                                    @endfor
                                </select>
                            </label>
                            <label class="text-xs sm:col-span-2">{{ __('shop.orders.review_label') }}
                                <textarea name="comment" minlength="5" maxlength="1000" required class="input-field mt-1" rows="3"></textarea>
                            </label>
                            <label class="text-xs sm:col-span-2">{{ __('shop.orders.sound_impression') }}
                                <input name="sound_impression" maxlength="255" class="input-field mt-1">
                            </label>
                            <button class="btn-accent px-4 py-2 text-xs sm:col-span-2">{{ __('shop.orders.write_review') }}</button>
                        </form>
                    @elseif ($item->review)
                        <p class="text-xs text-emerald-500">{{ __('shop.orders.verified_review') }} · {{ $item->review->rating }}/5</p>
                        @if ($isBuyer && $order->status === \App\Models\Order::STATUS_COMPLETED)
                            <div class="mt-2 flex flex-wrap items-start gap-2">
                                <details class="w-full">
                                    <summary class="btn-secondary inline-flex min-h-11 cursor-pointer px-3 py-2 text-xs">{{ __('shop.orders.edit_review') }}</summary>
                                    <form method="POST" action="{{ route('reviews.update', [$order->order_number, $item->id]) }}" class="mt-2 grid gap-2 rounded-xl bg-[var(--bg-elevated)] p-4 sm:grid-cols-2">
                                        @csrf
                                        @method('PUT')
                                        <label class="text-xs">{{ __('shop.orders.product_rating') }}
                                            <select name="rating" class="input-field mt-1" required>
                                                @for ($rating = 5; $rating >= 1; $rating--)
                                                    <option value="{{ $rating }}" @selected(old('rating', $item->review->rating) == $rating)>{{ $rating }}</option>
                                                @endfor
                                            </select>
                                        </label>
                                        <label class="text-xs">{{ __('shop.orders.seller_rating') }}
                                            <select name="seller_rating" class="input-field mt-1" required>
                                                @for ($rating = 5; $rating >= 1; $rating--)
                                                    <option value="{{ $rating }}" @selected(old('seller_rating', $item->review->seller_rating) == $rating)>{{ $rating }}</option>
                                                @endfor
                                            </select>
                                        </label>
                                        <label class="text-xs sm:col-span-2">{{ __('shop.orders.review_label') }}
                                            <textarea name="comment" minlength="5" maxlength="1000" required class="input-field mt-1" rows="3">{{ old('comment', $item->review->comment) }}</textarea>
                                        </label>
                                        <label class="text-xs sm:col-span-2">{{ __('shop.orders.sound_impression') }}
                                            <input name="sound_impression" maxlength="255" class="input-field mt-1" value="{{ old('sound_impression', $item->review->sound_impression) }}">
                                        </label>
                                        <button class="btn-accent px-4 py-2 text-xs sm:col-span-2">{{ __('shop.orders.save_review_changes') }}</button>
                                    </form>
                                </details>
                                <form method="POST" action="{{ route('reviews.destroy', [$order->order_number, $item->id]) }}" data-confirm="{{ __('shop.orders.confirm_delete_review') }}" onsubmit="return window.confirm(this.dataset.confirm)">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn-secondary px-3 py-2 text-xs text-rose-500">{{ __('shop.orders.delete_review') }}</button>
                                </form>
                            </div>
                        @endif
                    @endif
                @endforeach
            </div>

            <div class="border-t border-[var(--border-subtle)] pt-4">
                <h2 class="font-semibold">Alamat pengiriman</h2>
                <p class="mt-2 text-sm">{{ $order->shipping_recipient_name }} · {{ $order->shipping_recipient_phone }}</p>
                <p class="text-sm text-[var(--text-secondary)]">
                    {{ $order->shipping_full_address }}, {{ $order->shipping_district }} {{ $order->shipping_city_name }}, {{ $order->shipping_province_name }} {{ $order->shipping_postal_code }}
                </p>
                <p class="mt-2 text-xs">{{ $order->courier_name }} {{ $order->courier_service }} · {{ $order->tracking_number }}</p>
            </div>

            @if ($order->status === \App\Models\Order::STATUS_DISPUTED)
                <div class="rounded-xl border border-rose-500/30 p-4">
                    <p class="font-semibold">Komplain sedang ditinjau</p>
                    <p class="mt-1 text-sm">{{ $order->dispute_reason }}</p>
                    @if ($order->dispute_evidence_url)
                        <a class="mt-2 inline-block text-xs text-[#E5A93C]" href="{{ $order->dispute_evidence_url }}" target="_blank" rel="noopener">Lihat bukti unboxing</a>
                    @endif
                </div>
            @endif
        </section>

        <aside @class([
            'surface-card h-fit space-y-4 rounded-2xl p-5 lg:col-span-4',
            'order-first lg:order-none' => $isPendingPayment && $isBuyer,
        ])>
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-semibold">{{ __('shop.orders.payment_title') }}</h2>
                @if ($isPendingPayment)
                    <span class="rounded-sm bg-[var(--bg-elevated)] px-2 py-1 text-xs font-medium">{{ $order->display_status_label }}</span>
                @endif
            </div>

            <div class="space-y-2 border-b border-[var(--border-subtle)] pb-3 text-xs">
                <div class="flex justify-between gap-4"><span>{{ __('shop.orders.subtotal') }}</span><span class="font-mono">Rp{{ number_format($order->subtotal, 0, ',', '.') }}</span></div>
                <div class="flex justify-between gap-4"><span>{{ __('shop.orders.shipping_cost') }}</span><span class="font-mono">Rp{{ number_format($order->shipping_cost, 0, ',', '.') }}</span></div>
                <div class="flex justify-between gap-4"><span>{{ __('shop.orders.voucher_discount') }}</span><span class="font-mono">−Rp{{ number_format($order->voucher_discount, 0, ',', '.') }}</span></div>
                <div class="flex justify-between gap-4"><span>{{ __('shop.orders.service_fee') }}</span><span class="font-mono">Rp{{ number_format($order->service_fee, 0, ',', '.') }}</span></div>
            </div>
            <div class="flex justify-between gap-4 font-mono font-bold">
                <span>{{ __('shop.orders.total') }}</span>
                <span>Rp{{ number_format($order->grand_total, 0, ',', '.') }}</span>
            </div>

            @if ($isPendingPayment && $isBuyer)
                <div class="space-y-4 border-t border-[var(--border-subtle)] pt-4">
                    <div>
                        <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.payment_method') }}</p>
                        <p class="mt-1 text-sm font-semibold">{{ __('shop.orders.methods.' . $order->payment_method_code) }}</p>
                    </div>

                    @if ($order->payment_method_code === 'qris')
                        <div class="grid grid-cols-[minmax(0,7rem)_minmax(0,1fr)] items-center gap-3">
                            <svg viewBox="0 0 25 25" role="img" aria-label="{{ __('shop.orders.qris_preview') }}" class="aspect-square w-full rounded-sm bg-white p-1">
                                <rect width="25" height="25" fill="#fff"/>
                                <g fill="#101013">
                                    <path d="M2 2h7v7H2z M16 2h7v7h-7z M2 16h7v7H2z"/>
                                    <path fill="#fff" d="M3 3h5v5H3z M17 3h5v5h-5z M3 17h5v5H3z"/>
                                    <path d="M4 4h3v3H4z M18 4h3v3h-3z M4 18h3v3H4z"/>
                                    <path d="M10 1h2v1h-2z M13 1h1v2h-1z M9 3h2v2H9z M12 4h2v1h-2z M10 6h1v2h-1z M13 7h2v2h-2z M9 10h1v2H9z M11 9h2v1h-2z M14 10h1v2h-1z M17 10h2v1h-2z M21 10h2v2h-2z M2 10h2v1H2z M5 10h2v2H5z M7 13h2v1H7z M10 13h1v2h-1z M12 12h2v2h-2z M15 13h2v1h-2z M18 12h1v2h-1z M21 14h2v1h-2z M10 16h2v2h-2z M13 15h1v2h-1z M15 17h2v1h-2z M19 16h2v2h-2z M9 20h1v2H9z M12 19h2v1h-2z M15 20h1v2h-1z M18 21h2v1h-2z M22 19h1v2h-1z"/>
                                </g>
                            </svg>
                            <div class="min-w-0 space-y-3">
                                <div>
                                    <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.payment_amount') }}</p>
                                    <p class="mt-1 break-words font-mono text-lg font-bold">Rp{{ number_format($order->grand_total, 0, ',', '.') }}</p>
                                </div>
                                <div>
                                    <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.payment_reference') }}</p>
                                    <p class="mt-1 break-all font-mono text-xs font-semibold">{{ $paymentReference }}</p>
                                    <button type="button" data-copy-value="{{ $paymentReference }}" data-copy-success="{{ __('shop.orders.copied') }}" data-copy-failure="{{ __('shop.orders.copy_failed') }}" class="mt-2 min-h-11 text-xs font-semibold text-[#D97706] hover:underline dark:text-[#E5A93C]">
                                        {{ __('shop.orders.copy_reference') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                        <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.qris_notice') }}</p>
                    @elseif ($order->payment_method_code === 'bank_transfer')
                        <div class="space-y-3 rounded-lg border border-[var(--border-subtle)] bg-[var(--bg-elevated)] p-3">
                            <div>
                                <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.bank_account') }}</p>
                                <p class="mt-1 font-mono text-lg font-semibold">{{ $paymentMethod['va_prefix'] }}</p>
                                <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.account_holder') }}: IEMMarket ({{ __('shop.orders.simulated') }})</p>
                            </div>
                            <button type="button" data-copy-value="{{ $paymentMethod['va_prefix'] }}" data-copy-success="{{ __('shop.orders.copied') }}" data-copy-failure="{{ __('shop.orders.copy_failed') }}" class="btn-secondary w-full px-3 py-2 text-xs">
                                {{ __('shop.orders.copy_account') }}
                            </button>
                            <div class="border-t border-[var(--border-subtle)] pt-3">
                                <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.payment_reference') }}</p>
                                <p class="mt-1 break-all font-mono text-xs font-semibold">{{ $paymentReference }}</p>
                            </div>
                        </div>
                        <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.bank_transfer_guide') }}</p>
                    @elseif (($paymentMethod['category'] ?? null) === 'virtual_account')
                        <div class="space-y-3 rounded-lg border border-[var(--border-subtle)] bg-[var(--bg-elevated)] p-3">
                            <div>
                                <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.virtual_account_number') }}</p>
                                <p class="mt-1 break-all font-mono text-lg font-semibold">{{ $paymentReference }}</p>
                            </div>
                            <button type="button" data-copy-value="{{ $paymentReference }}" data-copy-success="{{ __('shop.orders.copied') }}" data-copy-failure="{{ __('shop.orders.copy_failed') }}" class="btn-secondary w-full px-3 py-2 text-xs">
                                {{ __('shop.orders.copy_account') }}
                            </button>
                            <div class="border-t border-[var(--border-subtle)] pt-3">
                                <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.payment_amount') }}</p>
                                <p class="mt-1 font-mono text-lg font-bold">Rp{{ number_format($order->grand_total, 0, ',', '.') }}</p>
                            </div>
                        </div>
                        <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.virtual_account_guide') }}</p>
                    @else
                        <div class="space-y-3 rounded-lg border border-[var(--border-subtle)] bg-[var(--bg-elevated)] p-3">
                            <div>
                                <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.payment_reference') }}</p>
                                <p class="mt-1 break-all font-mono text-sm font-semibold">{{ $paymentReference }}</p>
                            </div>
                            <p class="font-mono text-lg font-bold">Rp{{ number_format($order->grand_total, 0, ',', '.') }}</p>
                            <button type="button" data-copy-value="{{ $paymentReference }}" data-copy-success="{{ __('shop.orders.copied') }}" data-copy-failure="{{ __('shop.orders.copy_failed') }}" class="btn-secondary w-full px-3 py-2 text-xs">
                                {{ __('shop.orders.copy_reference') }}
                            </button>
                        </div>
                        <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.wallet_guide') }}</p>
                    @endif

                    <div class="rounded-lg border border-[var(--border-subtle)] p-3">
                        <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.payment_due') }}</p>
                        <p class="mt-1 font-mono text-sm font-semibold">{{ $order->payment_due_at?->translatedFormat('d M Y · H:i') ?? '—' }}</p>
                    </div>
                    <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.payment_simulation_note') }}</p>

                    @if ($order->payment_proof_path)
                        <div class="space-y-2 rounded-lg border border-[var(--border-subtle)] p-3">
                            <p class="text-sm font-semibold">{{ __('shop.orders.proof_existing') }}</p>
                            <a href="{{ route('orders.payment-proof.show', $order->order_number) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-md">
                                <img src="{{ route('orders.payment-proof.show', $order->order_number) }}" alt="{{ __('shop.orders.proof_existing') }}" class="max-h-64 w-full bg-[var(--bg-elevated)] object-contain">
                            </a>
                            <p class="text-xs text-[var(--text-secondary)]">
                                {{ __('shop.orders.proof_submitted_at') }}:
                                <span class="font-mono">{{ $order->payment_proof_submitted_at?->translatedFormat('d M Y · H:i') }}</span>
                            </p>
                        </div>
                    @endif

                    @if ($isBuyer && ! $paymentExpired)
                        <form method="POST" enctype="multipart/form-data" action="{{ route('orders.payment-proof.store', $order->order_number) }}" class="space-y-3 rounded-lg border border-[var(--border-subtle)] bg-[var(--bg-elevated)] p-3">
                            @csrf
                            <h3 class="text-sm font-semibold">{{ __('shop.orders.proof_heading') }}</h3>
                            <label for="payment-proof" class="block text-xs">{{ __('shop.orders.proof_file') }}</label>
                            <input id="payment-proof" name="payment_proof" type="file" accept="image/jpeg,image/png,image/webp" required class="input-field text-xs">
                            <p class="text-xs text-[var(--text-secondary)]">{{ __('shop.orders.proof_upload_help') }}</p>
                            <button class="btn-accent w-full py-3 text-sm">
                                {{ $order->payment_proof_path ? __('shop.orders.replace_proof') : __('shop.orders.send_proof') }}
                            </button>
                        </form>
                    @elseif ($isBuyer && $paymentExpired && ! $order->payment_proof_path)
                        <p role="alert" class="rounded-lg border border-rose-500/40 bg-rose-500/10 p-3 text-xs text-rose-700 dark:text-rose-300">{{ __('shop.orders.payment_expired') }}</p>
                    @endif

                    <p data-copy-feedback role="status" aria-live="polite" class="min-h-5 text-center text-xs text-[var(--text-secondary)]"></p>
                </div>
            @endif

            @if ($isPendingPayment && ! $isBuyer)
                <p class="rounded-lg border border-[var(--border-subtle)] p-3 text-xs text-[var(--text-secondary)]">
                    {{ $order->payment_proof_path ? __('shop.orders.payment_awaiting_platform_review') : __('shop.orders.waiting_for_proof') }}
                </p>
            @endif

            @if (! $isBuyer && $order->status === \App\Models\Order::STATUS_PAID)
                <form method="POST" action="{{ route('seller.orders.process', $order->order_number) }}">
                    @csrf
                    <button class="btn-secondary w-full py-2 text-xs">{{ __('shop.orders.process_order') }}</button>
                </form>
            @endif
            @if (! $isBuyer && $order->status === \App\Models\Order::STATUS_PROCESSING)
                <form method="POST" action="{{ route('seller.orders.ship', $order->order_number) }}" class="space-y-2">
                    @csrf
                    <input name="tracking_number" minlength="5" maxlength="100" required placeholder="{{ __('shop.orders.tracking_placeholder') }}" class="input-field">
                    <button class="btn-accent w-full py-2 text-xs">{{ __('shop.orders.ship_order') }}</button>
                </form>
            @endif
            @if ($isBuyer && $order->status === \App\Models\Order::STATUS_SHIPPED)
                <form method="POST" action="{{ route('orders.complete', $order->order_number) }}">
                    @csrf
                    <button class="btn-accent w-full py-2 text-xs">{{ __('shop.orders.complete_order') }}</button>
                </form>
                <form method="POST" enctype="multipart/form-data" action="{{ route('orders.dispute', $order->order_number) }}" class="space-y-2">
                    @csrf
                    <textarea name="dispute_reason" minlength="10" maxlength="1000" required placeholder="{{ __('shop.orders.dispute_reason') }}" class="input-field"></textarea>
                    <input type="file" name="dispute_evidence" accept="image/jpeg,image/png,image/webp" required class="input-field">
                    <button class="btn-secondary w-full py-2 text-xs text-rose-500">{{ __('shop.orders.open_dispute') }}</button>
                </form>
            @endif
            @if ($isBuyer && $order->canBeCancelledByBuyer())
                <form method="POST" action="{{ route('orders.cancel', $order->order_number) }}">
                    @csrf
                    <button class="w-full py-2 text-xs text-rose-500 hover:underline">{{ __('shop.orders.cancel_order') }}</button>
                </form>
            @endif
        </aside>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var feedback = document.querySelector('[data-copy-feedback]');

            document.querySelectorAll('[data-order-product-image]').forEach(function (image) {
                function showFallback() {
                    image.classList.add('hidden');
                    var fallback = image.parentElement.querySelector('[data-order-image-fallback]');
                    if (fallback) fallback.classList.remove('hidden');
                }

                image.addEventListener('error', showFallback, { once: true });
                if (image.complete && image.naturalWidth === 0) showFallback();
            });

            document.querySelectorAll('[data-copy-value]').forEach(function (button) {
                button.addEventListener('click', async function () {
                    var value = button.getAttribute('data-copy-value') || '';

                    try {
                        if (navigator.clipboard && window.isSecureContext) {
                            await navigator.clipboard.writeText(value);
                        } else {
                            var input = document.createElement('textarea');
                            input.value = value;
                            input.setAttribute('readonly', '');
                            input.style.position = 'fixed';
                            input.style.opacity = '0';
                            document.body.appendChild(input);
                            input.select();
                            var copied = document.execCommand('copy');
                            input.remove();
                            if (!copied) throw new Error('Clipboard copy failed.');
                        }
                        if (feedback) feedback.textContent = button.getAttribute('data-copy-success') || '';
                    } catch (error) {
                        if (feedback) feedback.textContent = button.getAttribute('data-copy-failure') || '';
                    }
                });
            });
        });
    </script>
@endsection
