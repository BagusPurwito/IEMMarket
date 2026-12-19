<?php

namespace App\Http\Requests\Seller\Concerns;

trait SellerStoreRules
{
    /**
     * @return array<string, mixed>
     */
    protected function baseStoreRules(): array
    {
        return [
            'store_name' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'origin_province_id' => ['nullable', 'integer', 'min:1'],
            'origin_province_name' => ['required', 'string', 'max:100'],
            'origin_city_id' => ['nullable', 'integer', 'min:1'],
            'origin_city_name' => ['required', 'string', 'max:120'],
            'origin_postal_code' => ['required', 'string', 'max:15'],
            'bank_name' => ['required', 'string', 'max:60'],
            'bank_account_number' => ['required', 'string', 'min:5', 'max:60', 'regex:/^[0-9\-\s]+$/'],
            'bank_account_holder' => ['required', 'string', 'min:2', 'max:120'],
            'store_logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ];
    }
}
