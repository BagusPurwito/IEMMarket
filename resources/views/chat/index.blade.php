@extends('layouts.app')

@section('title', __('shop.chat.title'))

@section('content')
    <div class="mb-6"><p class="text-xs uppercase tracking-widest text-[#E5A93C]">IEMMarket</p><h1 class="mt-1 text-2xl font-bold">{{ __('shop.chat.title') }}</h1></div>
    <div class="grid min-w-0 gap-4 lg:grid-cols-12">
        <aside class="surface-card max-h-56 overflow-y-auto rounded-2xl p-3 lg:col-span-4 lg:max-h-[620px]">
            <h2 class="px-2 py-2 text-sm font-semibold">Percakapan</h2>
            <div class="space-y-1">
                @forelse ($conversations as $thread)
                    @php
                        $isBuyer = (int) $thread->buyer_id === (int) auth()->id();
                    @endphp
                    <a href="{{ route('chat.show', $thread) }}" class="block rounded-xl p-3 hover:bg-[var(--bg-elevated)] {{ $activeConversation?->id === $thread->id ? 'bg-[var(--bg-elevated)] ring-1 ring-[#E5A93C]/50' : '' }}">
                        <div class="flex justify-between gap-2"><span class="truncate text-sm font-medium">{{ $isBuyer ? $thread->sellerProfile?->store_name : $thread->buyer?->name }}</span><span class="text-[10px] text-[var(--text-secondary)]">{{ $thread->last_message_at?->diffForHumans() }}</span></div>
                        <p class="mt-1 truncate text-xs text-[var(--text-secondary)]">{{ $thread->latestMessage?->body ?? $thread->product?->name ?? 'Percakapan baru' }}</p>
                    </a>
                @empty
                    <p class="px-2 py-4 text-sm text-[var(--text-secondary)]">{{ __('shop.chat.empty') }}</p>
                @endforelse
            </div>
        </aside>
        <section class="surface-card min-w-0 overflow-hidden rounded-2xl lg:col-span-8">
            @if ($activeConversation && $chatPayload)
                @php
                    $chatLabels = [
                        'send_placeholder' => __('shop.chat.send_placeholder'),
                        'send_button' => __('shop.chat.send_button'),
                        'accept' => __('shop.nego.accept'),
                        'reject' => __('shop.nego.reject'),
                        'counter_submit' => __('shop.nego.counter_submit'),
                    ];
                @endphp
                <div id="live-chat-app" data-user-id="{{ auth()->id() }}" data-messages-url="{{ route('api.chat.messages', $activeConversation) }}"></div>
                <script id="chat-initial-data" type="application/json">@json($chatPayload)</script>
                <script id="chat-labels-data" type="application/json">@json($chatLabels)</script>
            @else
                <div class="flex min-h-[360px] items-center justify-center p-6 text-center text-sm text-[var(--text-secondary)] sm:min-h-[440px]">{{ __('shop.chat.select_thread') }}</div>
            @endif
        </section>
    </div>
@endsection
