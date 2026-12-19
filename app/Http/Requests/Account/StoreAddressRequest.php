<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;

class StoreAddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:120'],
            'recipient_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'province_id' => ['nullable', 'integer', 'min:1'],
            'province_name' => ['required', 'string', 'max:100'],
            'city_id' => ['nullable', 'integer', 'min:1'],
            'city_name' => ['required', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['required', 'string', 'max:15'],
            'full_address' => ['required', 'string', 'min:5', 'max:500'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
        ];
    }
}
