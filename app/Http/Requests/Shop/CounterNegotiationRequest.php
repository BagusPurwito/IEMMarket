<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

class CounterNegotiationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isSeller();
    }

    public function rules(): array
    {
        return [
            'counter_price' => ['required', 'integer', 'min:1000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
