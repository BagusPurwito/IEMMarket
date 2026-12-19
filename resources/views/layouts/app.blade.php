<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('app.brand')) — {{ __('app.brand') }}</title>

    {{-- Apply saved theme synchronously before paint to prevent FOUC --}}
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('iemmarket_theme');
                var theme = (saved === 'light' || saved === 'dark') ? saved : 'dark';
                var root = document.documentElement;
                root.classList.toggle('dark', theme === 'dark');
                root.setAttribute('data-theme', theme);
            } catch (e) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700|jetbrains-mono:400,500,600" rel="stylesheet" />

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <link rel="stylesheet" href="{{ asset('css/fallback.css') }}">
    @endif
</head>
<body class="min-h-screen flex flex-col overflow-x-hidden antialiased">
    <header class="sticky top-0 z-50 border-b border-[var(--border-subtle)] bg-[var(--bg-card)]">
        @php($isAuthPage = request()->routeIs('login', 'register'))
        <div class="mx-auto max-w-[1720px] px-4 sm:px-6 2xl:px-8">
            <div class="flex min-h-14 flex-wrap items-center justify-between gap-2 py-2 2xl:h-16 2xl:flex-nowrap 2xl:gap-4 2xl:py-0">
                <div class="flex min-w-0 items-center gap-4 2xl:gap-5">
                    <a href="{{ route('home') }}" aria-label="{{ __('app.brand') }}" class="flex shrink-0 items-center gap-2.5 font-bold tracking-tight text-lg">
                        <span class="navbar-brand-mark" aria-hidden="true">
                            @if (file_exists(public_path('images/brand/iemmarket-logo-putih.jpg')) && file_exists(public_path('images/brand/iemmarket-logo-hitam.jpg')))
                                <img class="navbar-brand-logo h-8 w-8 shrink-0 object-contain opacity-100" src="{{ asset('images/brand/iemmarket-logo-putih.jpg') }}" data-logo-dark="{{ asset('images/brand/iemmarket-logo-putih.jpg') }}" data-logo-light="{{ asset('images/brand/iemmarket-logo-hitam.jpg') }}" width="32" height="32" alt="" onerror="this.hidden = true; this.nextElementSibling.hidden = false">
                                <span class="navbar-brand-fallback" hidden>IM</span>
                            @else
                                <span class="navbar-brand-fallback">IM</span>
                            @endif
                        </span>
                        <span class="hidden sm:inline">{{ __('app.brand') }}</span>
                    </a>
                    @unless ($isAuthPage)
                    <nav class="hidden shrink-0 items-center gap-3 whitespace-nowrap text-[13px] text-[var(--text-secondary)] 2xl:flex">
                        <a href="{{ route('home') }}" class="navbar-link shrink-0 whitespace-nowrap hover:text-[var(--text-primary)] transition {{ request()->routeIs('home') ? 'text-[var(--text-primary)] font-semibold' : '' }}">{{ __('app.nav.home') }}</a>
                        <a href="{{ route('catalog.index') }}" class="navbar-link shrink-0 whitespace-nowrap hover:text-[var(--text-primary)] transition {{ request()->routeIs('catalog.*') ? 'text-[var(--text-primary)] font-semibold' : '' }}">{{ __('app.nav.catalog') }}</a>
                        <a href="{{ route('cart.index') }}" class="navbar-link shrink-0 whitespace-nowrap hover:text-[var(--text-primary)] transition {{ request()->routeIs('cart.*') ? 'text-[var(--text-primary)] font-semibold' : '' }}">
                            {{ __('app.nav.cart') }}@if(($cartItemsCount ?? 0) > 0) <span class="font-mono text-[#E5A93C]">({{ $cartItemsCount }})</span>@endif
                        </a>
                        @auth
                            <a href="{{ route('wishlist.index') }}" class="navbar-link shrink-0 whitespace-nowrap hover:text-[var(--text-primary)] transition {{ request()->routeIs('wishlist.*') ? 'text-[var(--text-primary)] font-semibold' : '' }}">{{ __('app.nav.wishlist') }}</a>
                            <a href="{{ route('chat.index') }}" class="navbar-link shrink-0 whitespace-nowrap hover:text-[var(--text-primary)] transition {{ request()->routeIs('chat.*') ? 'text-[var(--text-primary)] font-semibold' : '' }}">{{ __('app.nav.chat') }}</a>
                            <a href="{{ route('orders.index') }}" class="navbar-link shrink-0 whitespace-nowrap hover:text-[var(--text-primary)] transition {{ request()->routeIs('orders.*') ? 'text-[var(--text-primary)] font-semibold' : '' }}">{{ __('app.nav.orders') }}</a>
                        @if (auth()->user()->isPaymentReviewer())
                            <a href="{{ route('payments.verify.index') }}" class="navbar-link shrink-0 whitespace-nowrap hover:text-[var(--text-primary)] transition {{ request()->routeIs('payments.verify.*') ? 'text-[var(--text-primary)] font-semibold' : '' }}">{{ __('app.nav.payment_review') }}</a>
                        @endif
                            <a href="{{ route('profile.edit') }}" class="navbar-link shrink-0 whitespace-nowrap hover:text-[var(--text-primary)] transition {{ request()->routeIs('profile.*') ? 'text-[var(--text-primary)] font-semibold' : '' }}">{{ __('app.nav.profile') }}</a>
                            @if (auth()->user()->isSeller())
                                <a href="{{ route('seller.dashboard') }}" class="navbar-link shrink-0 whitespace-nowrap hover:text-[var(--text-primary)] transition {{ request()->routeIs('seller.*') ? 'text-[var(--text-primary)] font-semibold' : '' }}">{{ __('app.nav.seller_dashboard') }}</a>
                                <a href="{{ route('seller.products.index') }}" class="navbar-link shrink-0 whitespace-nowrap hover:text-[var(--text-primary)] transition {{ request()->routeIs('seller.products.*') ? 'text-[var(--text-primary)] font-semibold' : '' }}">{{ __('seller.products.manage') }}</a>
                            @else
                                <a href="{{ route('seller.activate') }}" class="navbar-link shrink-0 whitespace-nowrap text-[#E5A93C] font-medium hover:underline">{{ __('app.nav.become_seller') }}</a>
                            @endif
                        @endauth
                    </nav>
                    @endunless
                </div>

                @unless ($isAuthPage)
                <div class="navbar-controls flex shrink-0 items-center gap-1.5 sm:gap-2">
                    <div class="inline-flex shrink-0 rounded-sm border border-[var(--border-subtle)] bg-[var(--bg-elevated)] p-0.5 text-xs font-mono">
                        <a href="{{ route('locale.switch', 'id') }}"
                           class="inline-flex min-h-11 min-w-11 items-center justify-center px-2.5 py-1 rounded-sm text-xs font-medium transition {{ app()->getLocale() === 'id' ? 'bg-[#E5A93C] text-[#0A0A0C] font-semibold' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]' }}">
                            ID
                        </a>
                        <a href="{{ route('locale.switch', 'en') }}"
                           class="inline-flex min-h-11 min-w-11 items-center justify-center px-2.5 py-1 rounded-sm text-xs font-medium transition {{ app()->getLocale() === 'en' ? 'bg-[#E5A93C] text-[#0A0A0C] font-semibold' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)]' }}">
                            EN
                        </a>
                    </div>

                    <button type="button"
                            data-theme-toggle
                            data-label-dark="{{ __('app.nav.dark_mode') }}"
                            data-label-light="{{ __('app.nav.light_mode') }}"
                            aria-label="{{ __('app.nav.theme_toggle') }}"
                            class="btn-secondary nav-control inline-flex shrink-0 items-center gap-1.5 px-2.5 text-xs font-medium cursor-pointer">
                        <svg data-icon-sun class="h-3.5 w-3.5 text-[#E5A93C]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
                        </svg>
                        <svg data-icon-moon class="hidden h-3.5 w-3.5 text-[#D97706]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
                        </svg>
                        <span data-theme-label class="hidden sm:inline">{{ __('app.nav.dark_mode') }}</span>
                    </button>

                    <a href="{{ route('cart.index') }}" class="btn-secondary nav-control relative inline-flex h-22 w-22 shrink-0 items-center justify-center 2xl:hidden" aria-label="{{ __('app.nav.cart') }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M3 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 8H6"/><circle cx="10" cy="21" r="1"/><circle cx="19" cy="21" r="1"/>
                        </svg>
                        @if (($cartItemsCount ?? 0) > 0)
                            <span class="nav-badge absolute right-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full border border-[var(--bg-card)] bg-[#E5A93C] px-1 text-center font-mono font-bold text-[#0A0A0C]">{{ $cartItemsCount }}</span>
                        @endif
                    </a>

                    @auth
                        <details class="relative">
                            <summary class="btn-secondary nav-control relative list-none inline-flex h-22 w-22 items-center justify-center gap-1 text-xs font-medium cursor-pointer" aria-label="{{ __('app.nav.notifications') }}">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                                </svg>
                                @if ($unreadNotificationsCount > 0)
                                    <span class="nav-badge absolute right-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full border border-[var(--bg-card)] bg-[#E5A93C] px-1 text-center font-mono font-bold text-[#0A0A0C]">
                                        {{ $unreadNotificationsCount }}
                                    </span>
                                @endif
                            </summary>

                                <div class="mobile-notification-panel absolute right-0 mt-2 w-80 surface-card p-3 space-y-2 z-50">
                                <div class="flex items-center justify-between pb-2 border-b border-[var(--border-subtle)]">
                                    <span class="text-xs font-semibold">{{ __('app.notifications.title') }}</span>
                                    <a href="{{ route('notifications.index') }}" class="text-[11px] text-[#D97706] dark:text-[#E5A93C] hover:underline">
                                        {{ __('app.notifications.view_all') }}
                                    </a>
                                </div>

                                @forelse ($recentNotifications as $notif)
                                    <div class="surface-elevated rounded-lg p-2.5 text-xs space-y-1 {{ $notif->read_at === null ? 'border-[#E5A93C]/40' : '' }}">
                                        <p class="font-semibold text-[var(--text-primary)]">{{ $notif->title }}</p>
                                        <p class="text-[var(--text-secondary)] line-clamp-2">{{ $notif->message }}</p>
                                        <div class="flex items-center justify-between pt-1">
                                            <span class="text-[10px] font-mono text-[var(--text-secondary)]">{{ $notif->created_at->diffForHumans() }}</span>
                                            @if ($notif->read_at === null)
                                                <form method="POST" action="{{ route('notifications.read', $notif) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="follow" value="1">
                                                    <button type="submit" class="text-[11px] text-[#D97706] dark:text-[#E5A93C] hover:underline cursor-pointer">
                                                        {{ __('app.notifications.mark_read') }}
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </div>
                                @empty
                                    <p class="text-xs text-[var(--text-secondary)] py-2">{{ __('app.notifications.empty') }}</p>
                                @endforelse
                            </div>
                        </details>

                        <form method="POST" action="{{ route('logout') }}" class="hidden 2xl:block">
                            @csrf
                            <button type="submit" class="btn-secondary nav-control px-3 text-xs font-medium cursor-pointer">
                                {{ __('app.nav.logout') }}
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn-secondary nav-control hidden 2xl:inline-flex px-3 text-xs font-medium">{{ __('app.nav.login') }}</a>
                        <a href="{{ route('register') }}" class="btn-accent nav-control hidden 2xl:inline-flex px-3 text-xs">{{ __('app.nav.register') }}</a>
                    @endauth

                    <details class="relative 2xl:hidden">
                        <summary class="btn-secondary navbar-menu-button list-none inline-flex shrink-0 items-center justify-center cursor-pointer" aria-label="{{ __('app.nav.menu') }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </summary>
                        <nav class="mobile-menu-panel fixed inset-0 z-50 overflow-y-auto bg-[var(--bg-app)] p-4 sm:p-6" aria-label="{{ __('app.nav.menu') }}">
                            <div class="mx-auto w-full max-w-md">
                                <div class="mb-5 flex items-center justify-between gap-3 border-b border-[var(--border-subtle)] pb-4">
                                    <span class="font-semibold">{{ __('app.nav.menu') }}</span>
                                    <button type="button" data-mobile-menu-close class="btn-secondary navbar-menu-button inline-flex shrink-0 items-center justify-center" aria-label="{{ __('app.nav.close_menu') }}">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                                    </button>
                                </div>
                                <div class="grid gap-1 text-base">
                                <a href="{{ route('home') }}" class="border-b border-[var(--border-subtle)] px-3 py-3 hover:bg-[var(--bg-elevated)]">{{ __('app.nav.home') }}</a>
                                <a href="{{ route('catalog.index') }}" class="border-b border-[var(--border-subtle)] px-3 py-3 hover:bg-[var(--bg-elevated)]">{{ __('app.nav.catalog') }}</a>
                                @auth
                                    <a href="{{ route('wishlist.index') }}" class="border-b border-[var(--border-subtle)] px-3 py-3 hover:bg-[var(--bg-elevated)]">{{ __('app.nav.wishlist') }}</a>
                                    <a href="{{ route('chat.index') }}" class="border-b border-[var(--border-subtle)] px-3 py-3 hover:bg-[var(--bg-elevated)]">{{ __('app.nav.chat') }}</a>
                                    <a href="{{ route('orders.index') }}" class="border-b border-[var(--border-subtle)] px-3 py-3 hover:bg-[var(--bg-elevated)]">{{ __('app.nav.orders') }}</a>
                                    @if (auth()->user()->isPaymentReviewer())
                                        <a href="{{ route('payments.verify.index') }}" class="border-b border-[var(--border-subtle)] px-3 py-3 hover:bg-[var(--bg-elevated)]">{{ __('app.nav.payment_review') }}</a>
                                    @endif
                                    <a href="{{ route('profile.edit') }}" class="border-b border-[var(--border-subtle)] px-3 py-3 hover:bg-[var(--bg-elevated)]">{{ __('app.nav.profile') }}</a>
                                    @if (auth()->user()->isSeller())
                                        <a href="{{ route('seller.dashboard') }}" class="border-b border-[var(--border-subtle)] px-3 py-3 hover:bg-[var(--bg-elevated)]">{{ __('app.nav.seller_dashboard') }}</a>
                                        <a href="{{ route('seller.products.index') }}" class="border-b border-[var(--border-subtle)] px-3 py-3 hover:bg-[var(--bg-elevated)]">{{ __('seller.products.manage') }}</a>
                                    @else
                                        <a href="{{ route('seller.activate') }}" class="border-b border-[var(--border-subtle)] px-3 py-3 hover:bg-[var(--bg-elevated)]">{{ __('app.nav.become_seller') }}</a>
                                    @endif
                                    <form method="POST" action="{{ route('logout') }}" class="border-t border-[var(--border-subtle)] pt-1">
                                        @csrf
                                        <button type="submit" class="w-full rounded-lg px-3 py-3 text-left text-rose-500 hover:bg-[var(--bg-elevated)]">{{ __('app.nav.logout') }}</button>
                                    </form>
                                @else
                                <a href="{{ route('login') }}" class="border-b border-[var(--border-subtle)] px-3 py-3 hover:bg-[var(--bg-elevated)]">{{ __('app.nav.login') }}</a>
                                <a href="{{ route('register') }}" class="border-b border-[var(--border-subtle)] px-3 py-3 text-[#E5A93C] hover:bg-[var(--bg-elevated)]">{{ __('app.nav.register') }}</a>
                                @endauth
                                </div>
                            </div>
                        </nav>
                    </details>
                </div>
                @endunless
            </div>

            @if (! $isAuthPage && ! request()->routeIs('catalog.*'))
                <form method="GET" action="{{ route('catalog.index') }}" class="basis-full pb-2 2xl:hidden">
                <label for="mobile-search" class="sr-only">{{ __('catalog.search_placeholder') }}</label>
                <div class="relative">
                    <input id="mobile-search" name="q" type="search" value="{{ request('q') }}" placeholder="{{ __('catalog.search_placeholder') }}" class="input-field w-full pr-12 text-sm">
                    <button type="submit" class="absolute right-0 top-0 inline-flex h-11 w-11 items-center justify-center rounded-md text-[var(--text-secondary)] hover:text-[var(--text-primary)]" aria-label="{{ __('catalog.search_placeholder') }}">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg>
                    </button>
                </div>
                </form>
            @endif
        </div>
    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 min-w-0 px-4 py-6 sm:px-6 sm:py-8 @hasSection('mobile_sticky_bar') pb-44 @else pb-24 @endif lg:pb-8">
        @if (session('status'))
            <div class="mb-6 rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-lg border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-sm text-rose-700 dark:text-rose-300">
                <ul class="list-disc pl-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-[var(--border-subtle)] bg-[var(--bg-card)] py-6 @hasSection('mobile_sticky_bar') pb-44 @else pb-24 @endif lg:pb-6 text-[13px] text-[var(--text-secondary)]">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
            <p>&copy; {{ date('Y') }} {{ __('app.footer.rights') }}</p>
            <p>{{ __('app.footer.security_note') }}</p>
        </div>
    </footer>

    @unless ($isAuthPage)
    <nav aria-label="Mobile navigation" class="mobile-bottom-nav lg:hidden fixed bottom-0 inset-x-0 z-40 border-t border-[var(--border-subtle)] bg-[var(--bg-card)]">
            <div class="mobile-nav-items grid grid-cols-5 text-[13px]">
                <a href="{{ route('home') }}" class="flex min-h-14 min-w-0 flex-col items-center justify-center px-1 py-2 text-center leading-tight {{ request()->routeIs('home') ? 'text-[#E5A93C] font-semibold' : 'text-[var(--text-secondary)]' }}">
                    <span>{{ __('app.nav.home') }}</span>
                </a>
                <a href="{{ route('catalog.index') }}" class="flex min-h-14 min-w-0 flex-col items-center justify-center px-1 py-2 text-center leading-tight {{ request()->routeIs('catalog.*') ? 'text-[#E5A93C] font-semibold' : 'text-[var(--text-secondary)]' }}">
                    <span>{{ __('app.nav.catalog') }}</span>
                </a>
                <a href="{{ route('cart.index') }}" class="flex min-h-14 min-w-0 flex-col items-center justify-center px-1 py-2 text-center leading-tight {{ request()->routeIs('cart.*') ? 'text-[#E5A93C] font-semibold' : 'text-[var(--text-secondary)]' }}">
                    <span>{{ __('app.nav.cart') }}@if(($cartItemsCount ?? 0) > 0) ({{ $cartItemsCount }})@endif</span>
                </a>
                @auth
                    <a href="{{ route('wishlist.index') }}" class="flex min-h-14 min-w-0 flex-col items-center justify-center px-1 py-2 text-center leading-tight {{ request()->routeIs('wishlist.*') ? 'text-[#E5A93C] font-semibold' : 'text-[var(--text-secondary)]' }}">
                        <span>{{ __('app.nav.wishlist') }}</span>
                    </a>
                    <a href="{{ route('chat.index') }}" class="flex min-h-14 min-w-0 flex-col items-center justify-center px-1 py-2 text-center leading-tight {{ request()->routeIs('chat.*') ? 'text-[#E5A93C] font-semibold' : 'text-[var(--text-secondary)]' }}">
                        <span>{{ __('app.nav.chat') }}</span>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="flex min-h-14 min-w-0 flex-col items-center justify-center px-1 py-2 text-center leading-tight text-[var(--text-secondary)]">
                        <span>{{ __('app.nav.login') }}</span>
                    </a>
                    <a href="{{ route('register') }}" class="flex min-h-14 min-w-0 flex-col items-center justify-center px-1 py-2 text-center leading-tight text-[#E5A93C] font-semibold">
                        <span>{{ __('app.nav.register') }}</span>
                    </a>
                @endauth
            </div>
    </nav>
    @endunless

    @hasSection('mobile_sticky_bar')
        @yield('mobile_sticky_bar')
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var root = document.documentElement;
            document.querySelectorAll('[data-mobile-menu-close]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var menu = button.closest('details');
                    if (menu) menu.open = false;
                });
            });
            var buttons = document.querySelectorAll('[data-theme-toggle]');
            var sync = function (theme) {
                var logo = document.querySelector('[data-logo-dark][data-logo-light]');
                if (logo) {
                    logo.src = logo.getAttribute(theme === 'dark' ? 'data-logo-dark' : 'data-logo-light');
                    logo.hidden = false;
                    logo.nextElementSibling.hidden = true;
                }
                buttons.forEach(function (btn) {
                    var label = btn.querySelector('[data-theme-label]');
                    var sun = btn.querySelector('[data-icon-sun]');
                    var moon = btn.querySelector('[data-icon-moon]');
                    if (label) label.textContent = btn.getAttribute(theme === 'dark' ? 'data-label-dark' : 'data-label-light');
                    if (sun && moon) {
                        sun.classList.toggle('hidden', theme !== 'dark');
                        moon.classList.toggle('hidden', theme === 'dark');
                    }
                    btn.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
                });
            };
            sync(root.classList.contains('dark') ? 'dark' : 'light');
            buttons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var next = root.classList.contains('dark') ? 'light' : 'dark';
                    root.classList.toggle('dark', next === 'dark');
                    root.setAttribute('data-theme', next);
                    try { localStorage.setItem('iemmarket_theme', next); } catch (e) {}
                    sync(next);
                });
            });
        });
    </script>
</body>
</html>
