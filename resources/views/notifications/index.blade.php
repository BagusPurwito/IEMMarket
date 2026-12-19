@extends('layouts.app')

@section('title', __('app.notifications.title'))

@section('content')
    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">{{ __('app.notifications.title') }}</h1>
                <p class="text-sm text-[var(--text-secondary)]">{{ __('app.notifications.subtitle') }}</p>
            </div>

            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read_all') }}">
                    @csrf
                    <button type="submit" class="btn-secondary px-4 py-2 text-xs font-medium cursor-pointer">
                        {{ __('app.notifications.mark_all_read') }} ({{ $unreadCount }})
                    </button>
                </form>
            @endif
        </div>

        <div class="inline-flex rounded-lg border border-[var(--border-subtle)] bg-[var(--bg-elevated)] p-0.5 text-xs">
            <a href="{{ route('notifications.index', ['filter' => 'all']) }}"
               class="px-3 py-1 rounded-md {{ $filter === 'all' ? 'bg-[#E5A93C] text-[#0A0A0C] font-semibold' : 'text-[var(--text-secondary)]' }}">
                {{ __('app.notifications.all') }}
            </a>
            <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
               class="px-3 py-1 rounded-md {{ $filter === 'unread' ? 'bg-[#E5A93C] text-[#0A0A0C] font-semibold' : 'text-[var(--text-secondary)]' }}">
                {{ __('app.notifications.unread_only') }}
            </a>
        </div>

        <div class="space-y-3">
            @forelse ($notifications as $notification)
                <div class="surface-card rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $notification->read_at === null ? 'border-[#E5A93C]/50' : '' }}">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            @if ($notification->read_at === null)
                                <span class="h-2 w-2 rounded-full bg-[#E5A93C] shrink-0"></span>
                            @endif
                            <p class="font-semibold text-sm">{{ $notification->title }}</p>
                        </div>
                        <p class="text-xs text-[var(--text-secondary)]">{{ $notification->message }}</p>
                        <p class="text-[11px] font-mono text-[var(--text-secondary)]">{{ $notification->created_at->diffForHumans() }}</p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        @if ($notification->action_url && \Illuminate\Support\Str::startsWith($notification->action_url, '/'))
                            <a href="{{ $notification->action_url }}" class="btn-secondary px-3 py-1.5 text-xs">
                                {{ __('app.notifications.open') }}
                            </a>
                        @endif
                        @if ($notification->read_at === null)
                            <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn-accent px-3 py-1.5 text-xs cursor-pointer">
                                    {{ __('app.notifications.mark_read') }}
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="surface-card rounded-2xl p-6 text-sm text-[var(--text-secondary)]">
                    {{ __('app.notifications.empty') }}
                </div>
            @endforelse
        </div>

        <div>
            {{ $notifications->links() }}
        </div>
    </div>
@endsection
