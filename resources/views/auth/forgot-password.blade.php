@extends('layouts.app')

@section('title', __('auth.forgot_title'))

@section('content')
    <div class="mx-auto max-w-md surface-card rounded-2xl p-6 sm:p-8 space-y-6">
        <div class="space-y-1">
            <h1 class="text-xl font-bold">{{ __('auth.forgot_title') }}</h1>
            <p class="text-sm text-[var(--text-secondary)]">{{ __('auth.forgot_subtitle') }}</p>
        </div>

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <x-honeypot />

            <div>
                <label for="email" class="block text-xs font-medium text-[var(--text-secondary)] mb-1.5">{{ __('auth.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus class="input-field">
            </div>

            <button type="submit" class="btn-accent w-full py-2.5 text-sm cursor-pointer">
                {{ __('auth.submit_forgot') }}
            </button>
        </form>

        <p class="text-center text-xs text-[var(--text-secondary)]">
            <a href="{{ route('login') }}" class="text-[#D97706] dark:text-[#E5A93C] hover:underline">{{ __('app.nav.login') }}</a>
        </p>
    </div>
@endsection
