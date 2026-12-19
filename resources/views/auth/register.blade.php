@extends('layouts.app')

@section('title', __('auth.register_title'))

@section('content')
    <div class="mx-auto max-w-md surface-card rounded-2xl p-6 sm:p-8 space-y-6">
        <div class="space-y-1">
            <h1 class="text-xl font-bold">{{ __('auth.register_title') }}</h1>
            <p class="text-sm text-[var(--text-secondary)]">{{ __('auth.register_subtitle') }}</p>
        </div>

        <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
            @csrf
            <x-honeypot />

            <div>
                <label for="name" class="block text-xs font-medium text-[var(--text-secondary)] mb-1.5">{{ __('auth.name') }}</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required class="input-field">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="username" class="block text-xs font-medium text-[var(--text-secondary)] mb-1.5">{{ __('auth.username') }}</label>
                    <input id="username" type="text" name="username" value="{{ old('username') }}" required class="input-field">
                </div>
                <div>
                    <label for="phone" class="block text-xs font-medium text-[var(--text-secondary)] mb-1.5">{{ __('auth.phone') }}</label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone') }}" class="input-field">
                </div>
            </div>

            <div>
                <label for="email" class="block text-xs font-medium text-[var(--text-secondary)] mb-1.5">{{ __('auth.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required class="input-field">
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="block text-xs font-medium text-[var(--text-secondary)] mb-1.5">{{ __('auth.password') }}</label>
                    <input id="password" type="password" name="password" required class="input-field">
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-medium text-[var(--text-secondary)] mb-1.5">{{ __('auth.password_confirmation') }}</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required class="input-field">
                </div>
            </div>

            <button type="submit" class="btn-accent w-full py-2.5 text-sm cursor-pointer">
                {{ __('auth.submit_register') }}
            </button>
        </form>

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
            {{ __('auth.have_account') }}
            <a href="{{ route('login') }}" class="text-[#D97706] dark:text-[#E5A93C] font-medium hover:underline">
                {{ __('app.nav.login') }}
            </a>
        </p>
    </div>
@endsection
