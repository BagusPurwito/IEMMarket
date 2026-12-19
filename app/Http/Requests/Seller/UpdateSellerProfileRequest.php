<?php

namespace App\Http\Requests\Seller;

use App\Http\Requests\Seller\Concerns\SellerStoreRules;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSellerProfileRequest extends FormRequest
{
    use SellerStoreRules;

    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isSeller();
    }

    public function rules(): array
    {
        return array_merge($this->baseStoreRules(), [
            'store_banner' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);
    }
}
