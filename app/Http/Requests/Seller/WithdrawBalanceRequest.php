<?php

namespace App\Http\Requests\Seller;

use Illuminate\Foundation\Http\FormRequest;

class WithdrawBalanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isSeller();
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:50000'],
            'bank_name' => ['required', 'string', 'max:60'],
            'bank_account_number' => ['required', 'string', 'min:5', 'max:60', 'regex:/^[0-9\-\s]+$/'],
            'bank_account_holder' => ['required', 'string', 'min:2', 'max:120'],
            'notes' => ['nullable', 'string', 'max:255'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ];
    }
}
