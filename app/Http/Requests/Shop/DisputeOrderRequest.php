<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

class DisputeOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'dispute_reason' => ['required', 'string', 'min:10', 'max:1000'],
            'dispute_evidence' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ];
    }
}
