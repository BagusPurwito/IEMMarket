<?php

namespace App\Http\Requests\Shop;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'string', 'min:8', 'max:100'],
            'address_id' => ['required', 'integer', 'exists:user_addresses,id'],
            'payment_method_code' => ['required', 'string', Rule::in(array_keys(Order::PAYMENT_METHODS))],
            'voucher_code' => ['nullable', 'string', 'max:40'],
            'couriers' => ['required', 'array', 'min:1'],
            'couriers.*.courier_code' => ['required', 'string', 'max:30'],
            'couriers.*.courier_service' => ['required', 'string', 'max:80'],
            'buyer_notes' => ['nullable', 'array'],
            'buyer_notes.*' => ['nullable', 'string', 'max:500'],
        ];
    }
}
