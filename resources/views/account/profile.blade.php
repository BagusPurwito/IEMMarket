@extends('layouts.app')

@section('title', __('account.profile_title'))

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold">{{ __('account.profile_title') }}</h1>
                <p class="text-sm text-[var(--text-secondary)]">{{ __('account.profile_subtitle') }}</p>
            </div>
            @if ($user->isSeller())
                <a href="{{ route('seller.dashboard') }}" class="btn-accent px-4 py-2 text-xs self-start">
                    {{ __('app.nav.seller_dashboard') }}
                </a>
            @else
                <a href="{{ route('seller.activate') }}" class="btn-accent px-4 py-2 text-xs self-start">
                    {{ __('app.nav.become_seller') }}
                </a>
            @endif
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            <div class="lg:col-span-6 space-y-6">
                <section class="surface-card rounded-2xl p-6 space-y-4">
                    <h2 class="text-lg font-semibold">{{ __('account.profile_section') }}</h2>

                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <div class="flex items-center gap-4">
                            @if ($user->avatar_url)
                                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="h-14 w-14 rounded-full object-cover border border-[var(--border-subtle)]">
                            @else
                                <div class="h-14 w-14 rounded-full bg-[#E5A93C]/20 text-[#E5A93C] flex items-center justify-center font-bold font-mono text-lg">
                                    {{ strtoupper(substr($user->name, 0, 2)) }}
                                </div>
                            @endif
                            <div class="flex-1 space-y-1">
                                <label for="avatar" class="block text-xs font-medium text-[var(--text-secondary)]">{{ __('account.avatar') }}</label>
                                <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-[var(--text-secondary)]">
                                @if ($user->avatar)
                                    <label class="inline-flex items-center gap-1.5 text-xs text-[var(--text-secondary)] pt-1">
                                        <input type="checkbox" name="remove_avatar" value="1" class="accent-[#E5A93C]">
                                        <span>{{ __('account.remove_avatar') }}</span>
                                    </label>
                                @endif
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="name" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('auth.name') }}</label>
                                <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" required class="input-field">
                            </div>
                            <div>
                                <label for="username" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('auth.username') }}</label>
                                <input id="username" type="text" name="username" value="{{ old('username', $user->username) }}" required class="input-field">
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="phone" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('auth.phone') }}</label>
                                <input id="phone" type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="input-field">
                            </div>
                            <div>
                                <label for="locale" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.locale') }}</label>
                                <select id="locale" name="locale" class="input-field">
                                    <option value="id" @selected(old('locale', $user->locale) === 'id')>Bahasa Indonesia (ID)</option>
                                    <option value="en" @selected(old('locale', $user->locale) === 'en')>English (EN)</option>
                                </select>
                            </div>
                        </div>

                        <div class="pt-2 border-t border-[var(--border-subtle)] space-y-3">
                            <h3 class="text-sm font-semibold">{{ __('account.audio_prefs_section') }}</h3>
                            <div>
                                <label for="sound_signature" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.sound_signature') }}</label>
                                <input id="sound_signature" type="text" name="sound_signature"
                                       value="{{ old('sound_signature', data_get($user->audio_preferences, 'sound_signature')) }}"
                                       placeholder="Harman Neutral, Warm Musical, V-Shape" class="input-field">
                            </div>
                            <div>
                                <label for="preferred_genres" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.preferred_genres') }}</label>
                                <input id="preferred_genres" type="text" name="preferred_genres"
                                       value="{{ old('preferred_genres', implode(', ', (array) data_get($user->audio_preferences, 'preferred_genres', []))) }}"
                                       placeholder="Jazz, Acoustic, City Pop" class="input-field">
                            </div>
                            <div>
                                <label for="daily_driver" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.daily_driver') }}</label>
                                <input id="daily_driver" type="text" name="daily_driver"
                                       value="{{ old('daily_driver', data_get($user->audio_preferences, 'daily_driver')) }}"
                                       placeholder="Moondrop Blessing 3 + Tanchjim Space" class="input-field">
                            </div>
                        </div>

                        <button type="submit" class="btn-accent px-5 py-2.5 text-sm cursor-pointer">
                            {{ __('account.save_profile') }}
                        </button>
                    </form>
                </section>

                <section class="surface-card rounded-2xl p-6 space-y-4">
                    <h2 class="text-lg font-semibold">{{ __('account.password_section') }}</h2>
                    <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
                        @csrf
                        @method('PUT')

                        @if ($user->password !== null)
                            <div>
                                <label for="current_password" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.current_password') }}</label>
                                <input id="current_password" type="password" name="current_password" required class="input-field">
                            </div>
                        @endif

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="new_password" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.new_password') }}</label>
                                <input id="new_password" type="password" name="password" required class="input-field">
                            </div>
                            <div>
                                <label for="new_password_confirmation" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.new_password_confirmation') }}</label>
                                <input id="new_password_confirmation" type="password" name="password_confirmation" required class="input-field">
                            </div>
                        </div>

                        <button type="submit" class="btn-secondary px-5 py-2 text-sm font-medium cursor-pointer">
                            {{ __('account.save_password') }}
                        </button>
                    </form>
                </section>
            </div>

            <div class="lg:col-span-6 space-y-6">
                <section class="surface-card rounded-2xl p-6 space-y-4">
                    <h2 class="text-lg font-semibold">{{ __('account.addresses_section') }}</h2>

                    @forelse ($addresses as $address)
                        <div class="surface-elevated rounded-xl p-4 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-sm">{{ $address->label }}</span>
                                    @if ($address->is_default)
                                        <span class="rounded-full bg-[#E5A93C]/20 px-2.5 py-0.5 text-[11px] font-semibold text-[#D97706] dark:text-[#E5A93C]">
                                            {{ __('account.default_badge') }}
                                        </span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2">
                                    @unless ($address->is_default)
                                        <form method="POST" action="{{ route('addresses.default', $address) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="text-xs text-[#D97706] dark:text-[#E5A93C] hover:underline cursor-pointer">
                                                {{ __('account.set_default') }}
                                            </button>
                                        </form>
                                    @endunless
                                    <form method="POST" action="{{ route('addresses.destroy', $address) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-rose-500 hover:underline cursor-pointer">
                                            {{ __('account.delete_address') }}
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div class="text-xs space-y-0.5 text-[var(--text-secondary)]">
                                <p class="font-medium text-[var(--text-primary)]">{{ $address->recipient_name }} &middot; {{ $address->recipient_phone }}</p>
                                <p>{{ $address->formattedAddress() }}</p>
                                @if ($address->notes)
                                    <p class="italic">{{ $address->notes }}</p>
                                @endif
                            </div>

                            <details class="pt-2 border-t border-[var(--border-subtle)] text-xs">
                                <summary class="cursor-pointer text-[#D97706] dark:text-[#E5A93C] hover:underline">{{ __('account.edit_address') }}</summary>
                                <form method="POST" action="{{ route('addresses.update', $address) }}" class="mt-3 space-y-2.5">
                                    @csrf
                                    @method('PUT')
                                    <div class="grid gap-2.5 sm:grid-cols-2">
                                        <input type="text" name="label" value="{{ $address->label }}" required class="input-field" placeholder="{{ __('account.address_label') }}">
                                        <input type="text" name="postal_code" value="{{ $address->postal_code }}" required class="input-field font-mono" placeholder="{{ __('account.postal_code') }}">
                                    </div>
                                    <div class="grid gap-2.5 sm:grid-cols-2">
                                        <input type="text" name="recipient_name" value="{{ $address->recipient_name }}" required class="input-field" placeholder="{{ __('account.recipient_name') }}">
                                        <input type="text" name="recipient_phone" value="{{ $address->recipient_phone }}" required class="input-field" placeholder="{{ __('account.recipient_phone') }}">
                                    </div>
                                    <div class="grid gap-2.5 sm:grid-cols-3">
                                        <input type="text" name="province_name" value="{{ $address->province_name }}" required class="input-field" placeholder="{{ __('account.province_name') }}">
                                        <input type="text" name="city_name" value="{{ $address->city_name }}" required class="input-field" placeholder="{{ __('account.city_name') }}">
                                        <input type="text" name="district" value="{{ $address->district }}" class="input-field" placeholder="{{ __('account.district') }}">
                                    </div>
                                    <textarea name="full_address" rows="2" required class="input-field">{{ $address->full_address }}</textarea>
                                    <input type="text" name="notes" value="{{ $address->notes }}" class="input-field" placeholder="{{ __('account.notes') }}">
                                    <button type="submit" class="btn-secondary px-3 py-1.5 text-xs font-medium cursor-pointer">
                                        {{ __('account.save_address') }}
                                    </button>
                                </form>
                            </details>
                        </div>
                    @empty
                        <p class="text-sm text-[var(--text-secondary)]">{{ __('account.no_addresses') }}</p>
                    @endforelse
                </section>

                <section class="surface-card rounded-2xl p-6 space-y-4">
                    <h2 class="text-lg font-semibold">{{ __('account.add_address') }}</h2>
                    <form method="POST" action="{{ route('addresses.store') }}" class="space-y-3">
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.address_label') }}</label>
                                <input type="text" name="label" value="{{ old('label', 'Rumah') }}" required class="input-field">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.postal_code') }}</label>
                                <input type="text" name="postal_code" value="{{ old('postal_code') }}" required class="input-field font-mono">
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.recipient_name') }}</label>
                                <input type="text" name="recipient_name" value="{{ old('recipient_name', $user->name) }}" required class="input-field">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.recipient_phone') }}</label>
                                <input type="text" name="recipient_phone" value="{{ old('recipient_phone', $user->phone) }}" required class="input-field">
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.province_name') }}</label>
                                <input type="text" name="province_name" value="{{ old('province_name') }}" required class="input-field">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.city_name') }}</label>
                                <input type="text" name="city_name" value="{{ old('city_name') }}" required class="input-field">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.district') }}</label>
                                <input type="text" name="district" value="{{ old('district') }}" class="input-field">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.full_address') }}</label>
                            <textarea name="full_address" rows="2" required class="input-field">{{ old('full_address') }}</textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('account.notes') }}</label>
                            <input type="text" name="notes" value="{{ old('notes') }}" class="input-field">
                        </div>

                        <label class="inline-flex items-center gap-2 text-xs text-[var(--text-secondary)]">
                            <input type="checkbox" name="is_default" value="1" class="accent-[#E5A93C]">
                            <span>{{ __('account.set_default') }}</span>
                        </label>

                        <div>
                            <button type="submit" class="btn-accent px-5 py-2 text-sm cursor-pointer">
                                {{ __('account.save_address') }}
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </div>
    </div>
@endsection
