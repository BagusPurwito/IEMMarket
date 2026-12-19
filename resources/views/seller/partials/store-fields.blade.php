@php
    $seller = $seller ?? null;
@endphp

<div>
    <label for="store_name" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('seller.store_name') }}</label>
    <input id="store_name" type="text" name="store_name" value="{{ old('store_name', $seller?->store_name) }}" required class="input-field">
</div>

<div>
    <label for="description" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('seller.description') }}</label>
    <textarea id="description" name="description" rows="3" class="input-field">{{ old('description', $seller?->description) }}</textarea>
</div>

<div class="grid gap-4 sm:grid-cols-3">
    <div>
        <label for="origin_province_name" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('seller.origin_province') }}</label>
        <input id="origin_province_name" type="text" name="origin_province_name" value="{{ old('origin_province_name', $seller?->origin_province_name) }}" required class="input-field">
    </div>
    <div>
        <label for="origin_city_name" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('seller.origin_city') }}</label>
        <input id="origin_city_name" type="text" name="origin_city_name" value="{{ old('origin_city_name', $seller?->origin_city_name) }}" required class="input-field">
    </div>
    <div>
        <label for="origin_postal_code" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('seller.origin_postal_code') }}</label>
        <input id="origin_postal_code" type="text" name="origin_postal_code" value="{{ old('origin_postal_code', $seller?->origin_postal_code) }}" required class="input-field font-mono">
    </div>
</div>

<div class="grid gap-4 sm:grid-cols-3">
    <div>
        <label for="bank_name" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('seller.bank_name') }}</label>
        <input id="bank_name" type="text" name="bank_name" value="{{ old('bank_name', $seller?->bank_name) }}" placeholder="BCA / Mandiri / BNI" required class="input-field">
    </div>
    <div>
        <label for="bank_account_number" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('seller.bank_account_number') }}</label>
        <input id="bank_account_number" type="text" name="bank_account_number" value="{{ old('bank_account_number', $seller?->bank_account_number) }}" required class="input-field font-mono">
    </div>
    <div>
        <label for="bank_account_holder" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('seller.bank_account_holder') }}</label>
        <input id="bank_account_holder" type="text" name="bank_account_holder" value="{{ old('bank_account_holder', $seller?->bank_account_holder) }}" required class="input-field">
    </div>
</div>

<div>
    <label for="store_logo" class="block text-xs font-medium text-[var(--text-secondary)] mb-1">{{ __('seller.store_logo') }}</label>
    <input id="store_logo" type="file" name="store_logo" accept="image/jpeg,image/png,image/webp" class="block w-full text-xs text-[var(--text-secondary)]">
</div>
