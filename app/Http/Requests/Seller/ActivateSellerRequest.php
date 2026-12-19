<?php

namespace App\Http\Requests\Seller;

use App\Http\Requests\Seller\Concerns\SellerStoreRules;
use Illuminate\Foundation\Http\FormRequest;

class ActivateSellerRequest extends FormRequest
{
    use SellerStoreRules;

    public function authorize(): bool
    {
        return $this->user() !== null && ! $this->user()->isSeller();
    }

    public function rules(): array
    {
        return $this->baseStoreRules();
    }
}
