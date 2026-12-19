@extends('layouts.app')

@section('title', __('auth.login_title'))

@section('content')
    <div class="mx-auto max-w-md surface-card rounded-2xl p-6 sm:p-8 space-y-6">
        <div class="space-y-1">
            <h1 class="text-xl font-bold">{{ __('auth.login_title') }}</h1>
            <p class="text-sm text-[var(--text-secondary)]">{{ __('auth.login_subtitle') }}</p>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf
            <x-honeypot />

            <div>
                <label for="email" class="block text-xs font-medium text-[var(--text-secondary)] mb-1.5">
                    {{ __('auth.email_or_username') }}
                </label>
                <input id="email" type="text" name="email" value="{{ old('email') }}" required autofocus class="input-field">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="password" class="block text-xs font-medium text-[var(--text-secondary)]">
                        {{ __('auth.password') }}
                    </label>
                    <a href="{{ route('password.request') }}" class="text-xs text-[#D97706] dark:text-[#E5A93C] hover:underline">
                        {{ __('auth.forgot_link') }}
                    </a>
                </div>
                <input id="password" type="password" name="password" required class="input-field">
            </div>

            <label class="inline-flex items-center gap-2 text-xs text-[var(--text-secondary)]">
                <input type="checkbox" name="remember" value="1" class="rounded border-[var(--border-subtle)] accent-[#E5A93C]">
                <span>{{ __('auth.remember') }}</span>
            </label>

            <button type="submit" class="btn-accent w-full py-2.5 text-sm cursor-pointer">
                {{ __('auth.submit_login') }}
            </button>
        </form>

        <div class="relative flex items-center py-1">
            <div class="flex-grow border-t border-[var(--border-subtle)]"></div>
            <span class="mx-3 text-xs text-[var(--text-secondary)]">{{ __('auth.or_continue') }}</span>
            <div class="flex-grow border-t border-[var(--border-subtle)]"></div>
        </div>

        <div class="grid gap-2.5 sm:grid-cols-2">
            <a href="{{ route('oauth.redirect', 'google') }}" class="btn-secondary inline-flex items-center justify-center gap-2.5 py-2.5 px-3 text-xs font-medium text-center">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 48 48" aria-hidden="true">
                    <path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.8-.4-4.1H24v7.8h11c-.5 2.5-1.9 4.6-4.1 6v5h6.6c3.9-3.6 6.1-8.8 6.1-14.7z"/>
                    <path fill="#34A853" d="M24 44c5.5 0 10.1-1.8 13.5-4.8l-6.6-5c-1.8 1.2-4.1 2-6.9 2-5.3 0-9.8-3.6-11.4-8.4H5.8v5.2C9.2 39.5 16 44 24 44z"/>
                    <path fill="#FBBC05" d="M12.6 27.8a12 12 0 0 1 0-7.6V15H5.8a20 20 0 0 0 0 18z"/>
                    <path fill="#EA4335" d="M24 11.8c3 0 5.7 1 7.8 3.1l5.9-5.9C34.1 5.7 29.5 4 24 4 16 4 9.2 8.5 5.8 15l6.8 5.2c1.6-4.8 6.1-8.4 11.4-8.4z"/>
                </svg>
                <span>{{ __('auth.google') }}</span>
            </a>
            <a href="{{ route('oauth.redirect', 'facebook') }}" class="btn-secondary inline-flex items-center justify-center gap-2.5 py-2.5 px-3 text-xs font-medium text-center">
                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#1877F2" d="M24 12a12 12 0 1 0-13.9 11.9v-8.4H7.1V12h3V9.3c0-3 1.8-4.7 4.5-4.7 1.3 0 2.6.2 2.6.2v2.9h-1.5c-1.5 0-2 .9-2 1.9V12H17l-.5 3.5h-2.8v8.4A12 12 0 0 0 24 12z"/>
                </svg>
                <span>{{ __('auth.facebook') }}</span>
            </a>
        </div>

        <p class="text-center text-xs text-[var(--text-secondary)]">
            {{ __('auth.no_account') }}
            <a href="{{ route('register') }}" class="text-[#D97706] dark:text-[#E5A93C] font-medium hover:underline">
                {{ __('app.nav.register') }}
            </a>
        </p>
    </div>
@endsection
