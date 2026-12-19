@extends('layouts.app')

@section('title', __('auth.reset_title'))

@section('content')
    <div class="mx-auto max-w-md surface-card rounded-2xl p-6 sm:p-8 space-y-6">
        <div class="space-y-1">
            <h1 class="text-xl font-bold">{{ __('auth.reset_title') }}</h1>
            <p class="text-sm text-[var(--text-secondary)]">{{ __('auth.reset_subtitle') }}</p>
        </div>

        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            <x-honeypot />
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="block text-xs font-medium text-[var(--text-secondary)] mb-1.5">{{ __('auth.email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required class="input-field">
            </div>

            <div>
                <label for="password" class="block text-xs font-medium text-[var(--text-secondary)] mb-1.5">{{ __('auth.password') }}</label>
                <input id="password" type="password" name="password" required class="input-field">
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-medium text-[var(--text-secondary)] mb-1.5">{{ __('auth.password_confirmation') }}</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required class="input-field">
            </div>

            <button type="submit" class="btn-accent w-full py-2.5 text-sm cursor-pointer">
                {{ __('auth.submit_reset') }}
            </button>
        </form>
    </div>
@endsection
