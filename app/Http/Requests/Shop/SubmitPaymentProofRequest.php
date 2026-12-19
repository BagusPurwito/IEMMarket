<?php

namespace App\Http\Requests\Shop;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class SubmitPaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');

        return $order instanceof Order
            && $this->user()?->can('submitPaymentProof', $order) === true;
    }

    public function rules(): array
    {
        return [
            'payment_proof' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:3072'],
        ];
    }

    public function attributes(): array
    {
        return [
            'payment_proof' => __('shop.orders.proof_file'),
        ];
    }

    public function messages(): array
    {
        return [
            'payment_proof.required' => __('shop.orders.proof_required'),
            'payment_proof.image' => __('shop.orders.proof_invalid'),
            'payment_proof.mimes' => __('shop.orders.proof_invalid'),
            'payment_proof.mimetypes' => __('shop.orders.proof_invalid'),
            'payment_proof.max' => __('shop.orders.proof_invalid'),
        ];
    }
}
