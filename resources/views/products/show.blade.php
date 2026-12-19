@extends('layouts.app')

@section('title', $product->name)

@section('content')
    @php
        $hasQaFeedback = $errors->has('question') || $errors->has('answer') || session('status') === __('catalog.product.question_posted') || session('status') === __('catalog.product.answer_posted');
        $checklist = is_array($product->completeness_checklist) ? $product->completeness_checklist : [];
    @endphp

    <div class="product-detail space-y-8 sm:space-y-10">
        <nav aria-label="Breadcrumb" class="text-sm text-[var(--text-secondary)] flex flex-wrap items-center gap-2">
            <a href="{{ route('catalog.index') }}" class="hover:text-[var(--text-primary)]">{{ __('app.nav.catalog') }}</a>
            @if ($product->category?->parent)
                <span>/</span>
                <a href="{{ route('catalog.index', ['category' => $product->category->parent->slug]) }}" class="hover:text-[var(--text-primary)]">
                    {{ $product->category->parent->name }}
                </a>
            @endif
            @if ($product->category)
                <span>/</span>
                <a href="{{ route('catalog.index', ['category' => $product->category->slug]) }}" class="hover:text-[var(--text-primary)]">
                    {{ $product->category->name }}
                </a>
            @endif
            <span>/</span>
            <span class="text-[var(--text-primary)] font-medium">{{ $product->name }}</span>
        </nav>

        <div class="grid gap-6 lg:grid-cols-12 items-start">
            <section class="product-gallery lg:col-span-5 surface-card p-3 sm:p-4 space-y-3">
                <div class="aspect-square overflow-hidden bg-[#0E0E12] border border-[var(--border-subtle)]">
                    @if ($product->images->isNotEmpty())
                        <img
                            id="product-main-image"
                            src="{{ $product->images->first()->url }}"
                            alt="{{ $product->name }}"
                            class="h-full w-full object-cover"
                        >
                    @else
                        <div class="flex h-full w-full items-center justify-center font-mono text-sm text-[var(--text-secondary)]">
                            IEMMARKET
                        </div>
                    @endif
                </div>

                @if ($product->images->count() > 1)
                    <div class="grid grid-cols-5 gap-2">
                        @foreach ($product->images as $img)
                            <button
                                type="button"
                                data-gallery-thumb="{{ $img->url }}"
                                class="aspect-square overflow-hidden border border-[var(--border-subtle)] hover:border-[#E5A93C] transition cursor-pointer"
                            >
                                <img src="{{ $img->url }}" alt="{{ $product->name }}" class="h-full w-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="lg:col-span-7 space-y-4">
                <div class="product-purchase surface-card p-4 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <span class="font-mono font-semibold text-[#D97706] dark:text-[#E5A93C]">{{ $product->brand }}</span>
                        <span class="rounded-sm surface-elevated px-2.5 py-1 font-medium">{{ __('catalog.conditions.' . $product->condition) }}</span>
                        <span class="rounded-sm bg-[#E5A93C]/15 px-2.5 py-1 font-mono text-[#D97706] dark:text-[#E5A93C]">
                            {{ __('catalog.completeness.' . $product->completeness) }}
                        </span>
                        <span class="font-mono text-[var(--text-secondary)]">
                            {{ $product->stock > 0 ? __('catalog.stock_left', ['count' => $product->stock]) : __('catalog.out_of_stock') }}
                        </span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl font-semibold tracking-tight leading-tight">{{ $product->name }}</h1>

                    @if ($product->short_description)
                        <p class="text-base text-[var(--text-secondary)] leading-relaxed">{{ $product->short_description }}</p>
                    @endif

                    <div class="grid grid-cols-2 gap-x-4 border-y border-[var(--border-subtle)] py-3 sm:grid-cols-3">
                        @foreach ([
                            __('catalog.filters.connector_type') => $product->connector_type,
                            __('catalog.filters.termination_type') => $product->termination_type,
                            __('catalog.specs.impedance') => $product->impedance_ohm,
                        ] as $specLabel => $specValue)
                            @if ($specValue && $specValue !== 'N/A')
                                <div class="min-w-0 py-1">
                                    <p class="text-sm text-[var(--text-secondary)]">{{ $specLabel }}</p>
                                    <p class="break-words font-mono text-sm font-medium">{{ $specLabel === __('catalog.specs.impedance') ? $specValue . ' Ω' : $specValue }}</p>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    <div class="pt-2 space-y-2">
                        @if ($pricing['pricing_type'] === \App\Models\OrderItem::PRICING_NEGOTIATED)
                            <div class="inline-flex items-center gap-2 rounded-full bg-[#E5A93C]/20 px-3 py-1 text-xs font-semibold text-[#D97706] dark:text-[#E5A93C]">
                                {{ __('catalog.product.locked_deal_active') }}
                            </div>
                            <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                                <span class="text-2xl sm:text-3xl font-bold font-mono text-[#D97706] dark:text-[#E5A93C]">
                                    Rp{{ number_format($pricing['price'], 0, ',', '.') }}
                                </span>
                                <span class="text-xs sm:text-sm font-mono line-through text-[var(--text-secondary)]">
                                    Rp{{ number_format($pricing['original_price'], 0, ',', '.') }}
                                </span>
                            </div>
                        @else
                            <div class="text-2xl sm:text-3xl font-bold font-mono">
                                Rp{{ number_format($product->price, 0, ',', '.') }}
                            </div>
                        @endif

                        @if ($product->last_nego_deal_price)
                            <div class="rounded-xl border border-[#E5A93C]/30 bg-[#E5A93C]/10 px-3.5 py-2.5 text-xs flex flex-wrap items-center justify-between gap-2">
                                <span class="text-[var(--text-secondary)]">
                                    {{ __('catalog.last_nego_deal') }} ({{ $product->nego_deals_count }}x)
                                </span>
                                <span class="font-mono font-bold text-[#D97706] dark:text-[#E5A93C]">
                                    Rp{{ number_format($product->last_nego_deal_price, 0, ',', '.') }}
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="hidden md:flex flex-wrap items-center gap-3 pt-2">
                        @if ($isOwnProduct)
                            <span class="rounded-lg surface-elevated px-4 py-2.5 text-xs font-medium text-[var(--text-secondary)]">
                                {{ __('catalog.product.own_product_notice') }}
                            </span>
                        @else
                            <form method="POST" action="{{ route('cart.items.store') }}">
                                @csrf
                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" @disabled($product->stock < 1) class="btn-accent px-6 py-2.5 text-sm cursor-pointer disabled:opacity-50">
                                    {{ __('app.nav.cart') }}
                                </button>
                            </form>

                            @auth
                                @if ($product->isNegotiationAllowed())
                                    <button type="button" data-open-nego class="btn-secondary px-5 py-2.5 text-sm font-medium cursor-pointer">
                                        Nego Harga
                                    </button>
                                @endif

                                <form method="POST" action="{{ route('chat.start') }}">
                                    @csrf
                                    <input type="hidden" name="seller_profile_id" value="{{ $product->seller_profile_id }}">
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <button type="submit" class="btn-secondary px-4 py-2.5 text-sm font-medium cursor-pointer">
                                        Chat
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('wishlist.toggle', $product->slug) }}">
                                    @csrf
                                    <button type="submit" class="btn-secondary px-4 py-2.5 text-sm font-medium cursor-pointer">
                                        {{ auth()->user()->hasWishlisted($product->id) ? 'Saved' : 'Wishlist' }}
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('login') }}" class="btn-secondary px-5 py-2.5 text-sm font-medium">
                                    Nego / Chat
                                </a>
                            @endauth
                        @endif
                    </div>
                </div>

                @if ($product->sellerProfile)
                <div class="surface-card p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            @if ($product->sellerProfile->store_logo_url)
                                <img src="{{ $product->sellerProfile->store_logo_url }}" alt="{{ $product->sellerProfile->store_name }}" class="h-12 w-12 object-cover border border-[var(--border-subtle)]">
                            @else
                                <div class="h-12 w-12 bg-[#E5A93C]/20 text-[#E5A93C] flex items-center justify-center font-mono font-bold">
                                    {{ strtoupper(substr($product->sellerProfile->store_name, 0, 2)) }}
                                </div>
                            @endif
                            <div>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('stores.show', $product->sellerProfile->store_slug) }}" class="font-semibold text-sm hover:text-[#E5A93C]">
                                        {{ $product->sellerProfile->store_name }}
                                    </a>
                                    @if ($product->sellerProfile->is_verified)
                                        <span class="rounded-full bg-[#E5A93C]/20 px-2 py-0.5 text-[10px] font-medium text-[#D97706] dark:text-[#E5A93C]">
                                            {{ __('seller.verified_badge') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-[var(--text-secondary)] font-mono mt-0.5">
                                    {{ $product->sellerProfile->origin_city_name }} &middot; &#9733; {{ number_format((float) $product->sellerProfile->rating_avg, 2) }}
                                </p>
                            </div>
                        </div>

                        <a href="{{ route('stores.show', $product->sellerProfile->store_slug) }}" class="btn-secondary px-4 py-2 text-xs font-medium self-start sm:self-center">
                            {{ __('catalog.product.visit_store') }}
                        </a>
                    </div>
                @endif
            </section>
        </div>

        <section class="surface-card p-4 sm:p-6 space-y-6">
            <div class="tab-strip flex gap-2 overflow-x-auto" role="group" aria-label="{{ __('catalog.product.information_sections') }}">
                <button type="button" data-tab-btn="overview" aria-pressed="{{ ! $hasQaFeedback ? 'true' : 'false' }}" class="detail-tab min-w-max px-4 py-2 text-sm font-semibold cursor-pointer {{ ! $hasQaFeedback ? 'is-active' : 'text-[var(--text-secondary)]' }}">
                    {{ __('catalog.product.description_title') }}
                </button>
                <button type="button" data-tab-btn="specs" aria-pressed="false" class="detail-tab min-w-max px-4 py-2 text-sm font-semibold cursor-pointer text-[var(--text-secondary)]">
                    {{ __('catalog.product.specs_title') }}
                </button>
                <button type="button" data-tab-btn="qa" aria-pressed="{{ $hasQaFeedback ? 'true' : 'false' }}" class="detail-tab min-w-max px-4 py-2 text-sm font-semibold cursor-pointer {{ $hasQaFeedback ? 'is-active' : 'text-[var(--text-secondary)]' }}">
                    {{ __('catalog.product.qa_title') }} ({{ $product->questions->count() }})
                </button>
                <button type="button" data-tab-btn="reviews" aria-pressed="false" class="detail-tab min-w-max px-4 py-2 text-sm font-semibold cursor-pointer text-[var(--text-secondary)]">
                    {{ __('catalog.product.reviews_title') }} ({{ $product->reviews->count() }})
                </button>
            </div>

            <div data-tab-panel="overview" class="space-y-6 {{ $hasQaFeedback ? 'hidden' : '' }}">
                <div class="grid gap-6 lg:grid-cols-12">
                    <div class="lg:col-span-7 space-y-3">
                        <h2 class="text-lg font-semibold">{{ __('catalog.product.description_title') }}</h2>
                        <div class="text-base text-[var(--text-secondary)] whitespace-pre-line leading-relaxed">{{ $product->description }}</div>
                    </div>

                    <div class="lg:col-span-5 surface-elevated p-5 space-y-3">
                        <h3 class="text-sm font-semibold">{{ __('catalog.product.completeness_title') }}</h3>
                        <p class="text-xs font-mono text-[#D97706] dark:text-[#E5A93C]">
                            {{ __('catalog.completeness.' . $product->completeness) }}
                        </p>

                        @if ($checklist !== [])
                            <ul class="space-y-1.5 text-xs">
                                @foreach ($checklist as $key => $value)
                                    @if ($key !== 'notes')
                                        <li class="flex items-center justify-between">
                                            <span class="capitalize text-[var(--text-secondary)]">{{ str_replace('_', ' ', (string) $key) }}</span>
                                            <span class="font-mono font-semibold {{ $value ? 'text-emerald-500' : 'text-[var(--text-secondary)]' }}">
                                                {{ $value ? 'YES' : 'NO' }}
                                            </span>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                            @if (! empty($checklist['notes']))
                                <p class="text-xs text-[var(--text-secondary)] pt-2 border-t border-[var(--border-subtle)]">{{ $checklist['notes'] }}</p>
                            @endif
                        @endif

                        @if ($product->warranty_info)
                            <p class="text-xs text-[var(--text-secondary)] pt-2 border-t border-[var(--border-subtle)]">
                                {{ $product->warranty_info }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <div data-tab-panel="specs" class="hidden">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 font-mono text-xs">
                    @foreach ([
                        'Driver Type' => $product->driver_type,
                        'Configuration' => $product->driver_configuration,
                        'Impedance' => $product->impedance_ohm,
                        'Sensitivity' => $product->sensitivity_db,
                        'Frequency Response' => $product->frequency_response,
                        'Connector' => $product->connector_type,
                        'Termination' => $product->termination_type,
                        'Sound Signature' => $product->sound_signature,
                        'Weight' => $product->weight_grams . ' g',
                    ] as $specLabel => $specValue)
                        @if ($specValue)
                            <div class="surface-elevated rounded-xl p-3.5 space-y-1">
                                <p class="text-[11px] text-[var(--text-secondary)]">{{ $specLabel }}</p>
                                <p class="font-semibold text-[var(--text-primary)]">{{ $specValue }}</p>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>

            <div id="qa-section" data-tab-panel="qa" class="space-y-6 {{ $hasQaFeedback ? '' : 'hidden' }}">
                @auth
                    @if (! $isOwnProduct)
                        <form method="POST" action="{{ route('products.questions.store', $product->slug) }}" class="surface-elevated rounded-xl p-4 space-y-3">
                            @csrf
                            <x-honeypot />
                            <label for="question" class="block text-xs font-medium text-[var(--text-secondary)]">
                                {{ __('catalog.product.ask_label') }}
                            </label>
                            <textarea id="question" name="question" rows="2" required minlength="5" maxlength="600" placeholder="{{ __('catalog.product.ask_placeholder') }}" class="input-field">{{ old('question') }}</textarea>
                            <button type="submit" class="btn-accent px-4 py-2 text-xs cursor-pointer">
                                {{ __('catalog.product.ask_submit') }}
                            </button>
                        </form>
                    @endif
                @else
                    <div class="surface-elevated rounded-xl p-4 flex items-center justify-between gap-3 text-xs">
                        <span class="text-[var(--text-secondary)]">{{ __('catalog.product.login_to_ask') }}</span>
                        <a href="{{ route('login') }}" class="btn-secondary px-3 py-1.5 font-medium">{{ __('app.nav.login') }}</a>
                    </div>
                @endauth

                <div class="space-y-3">
                    @forelse ($product->questions as $q)
                        <div class="surface-elevated rounded-xl p-4 space-y-3">
                            <div class="space-y-1">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="font-semibold">{{ $q->user?->name ?? 'User' }}</span>
                                    <span class="font-mono text-[11px] text-[var(--text-secondary)]">{{ $q->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-sm">{{ $q->question }}</p>
                            </div>

                            @if ($q->answer)
                                <div class="rounded-lg border border-[#E5A93C]/30 bg-[#E5A93C]/10 p-3 space-y-1">
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="font-semibold text-[#D97706] dark:text-[#E5A93C]">
                                            {{ $product->sellerProfile?->store_name }}
                                        </span>
                                        <span class="font-mono text-[11px] text-[var(--text-secondary)]">
                                            {{ $q->answered_at?->diffForHumans() }}
                                        </span>
                                    </div>
                                    <p class="text-sm">{{ $q->answer }}</p>
                                </div>
                            @elseif ($isOwnProduct)
                                <form method="POST" action="{{ route('questions.answer', $q) }}" class="space-y-2 pt-2 border-t border-[var(--border-subtle)]">
                                    @csrf
                                    <x-honeypot />
                                    <textarea name="answer" rows="2" required minlength="3" maxlength="1000" placeholder="{{ __('catalog.product.answer_placeholder') }}" class="input-field"></textarea>
                                    <button type="submit" class="btn-accent px-4 py-1.5 text-xs cursor-pointer">
                                        {{ __('catalog.product.answer_submit') }}
                                    </button>
                                </form>
                            @else
                                <p class="text-xs italic text-[var(--text-secondary)]">{{ __('catalog.product.awaiting_answer') }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-[var(--text-secondary)]">{{ __('catalog.product.no_questions') }}</p>
                    @endforelse
                </div>
            </div>

            <div data-tab-panel="reviews" class="hidden space-y-3">
                @forelse ($product->reviews as $review)
                    <div class="surface-elevated rounded-xl p-4 space-y-2">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-semibold">{{ $review->user?->name ?? 'Buyer' }}</span>
                            <span class="font-mono text-[#E5A93C]">&#9733; {{ $review->rating }}/5</span>
                        </div>
                        <p class="text-sm">{{ $review->comment }}</p>
                        @if ($review->sound_impression)
                            <p class="text-xs font-mono text-[var(--text-secondary)]">{{ $review->sound_impression }}</p>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-[var(--text-secondary)]">{{ __('catalog.product.no_reviews') }}</p>
                @endforelse
            </div>
        </section>

        @if ($relatedProducts->isNotEmpty())
            <section class="space-y-4">
                <h2 class="text-lg font-bold">{{ __('app.home.featured_title') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($relatedProducts as $related)
                        <x-product-card :product="$related" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var mainImg = document.getElementById('product-main-image');
            document.querySelectorAll('[data-gallery-thumb]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (mainImg) mainImg.src = btn.getAttribute('data-gallery-thumb');
                });
            });

            var tabBtns = document.querySelectorAll('[data-tab-btn]');
            var panels = document.querySelectorAll('[data-tab-panel]');
            var activateTab = function (target) {
                tabBtns.forEach(function (btn) {
                    var active = btn.getAttribute('data-tab-btn') === target;
                    btn.classList.toggle('is-active', active);
                    btn.classList.toggle('text-[var(--text-secondary)]', !active);
                    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                panels.forEach(function (panel) {
                    panel.classList.toggle('hidden', panel.getAttribute('data-tab-panel') !== target);
                });
            };

            if (window.location.hash === '#qa-section') {
                activateTab('qa');
            }

            tabBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    activateTab(btn.getAttribute('data-tab-btn'));
                });
            });

            document.querySelectorAll('[data-open-nego]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    window.dispatchEvent(new CustomEvent('iem-open-nego'));
                });
            });
        });
    </script>

    @auth
        @if (! $isOwnProduct && $product->isNegotiationAllowed())
            <div id="nego-modal-app" data-endpoint="{{ route('api.nego.offer', $product->slug) }}"></div>
            <script id="nego-product-data" type="application/json">{!! json_encode(['id' => $product->id, 'name' => $product->name, 'price' => (int) $product->price, 'max_nego_rounds' => (int) $product->max_nego_rounds], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
            <script id="nego-labels-data" type="application/json">{!! json_encode(__('shop.nego'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>
        @endif
    @endauth
@endsection

@section('mobile_sticky_bar')
    <div class="mobile-product-actions md:hidden fixed inset-x-0 z-40 border-t border-[var(--border-subtle)] bg-[var(--bg-card)] px-3 py-2">
        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[10px] text-[var(--text-secondary)]">{{ __('catalog.completeness.' . $product->completeness) }}</p>
                <p class="truncate font-mono text-sm font-bold text-[#E5A93C]">
                    Rp{{ number_format($pricing['price'], 0, ',', '.') }}
                </p>
            </div>
            @if ($isOwnProduct)
                <span class="text-xs text-[var(--text-secondary)]">{{ __('catalog.product.own_product_notice') }}</span>
            @else
                <div class="flex shrink-0 items-center gap-1.5">
                    @auth
                        @if ($product->isNegotiationAllowed())
                            <button type="button" data-open-nego class="btn-secondary px-2.5 py-2 text-xs font-medium cursor-pointer">
                                Nego
                            </button>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn-secondary px-3.5 py-2 text-xs font-medium">Nego</a>
                    @endauth
                    <form method="POST" action="{{ route('cart.items.store') }}">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <input type="hidden" name="quantity" value="1">
                        <button type="submit" @disabled($product->stock < 1) class="btn-accent px-4 py-2 text-xs cursor-pointer disabled:opacity-50">
                            + {{ __('app.nav.cart') }}
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>
@endsection
