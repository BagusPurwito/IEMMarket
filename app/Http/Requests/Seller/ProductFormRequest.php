<?php

namespace App\Http\Requests\Seller;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product instanceof Product
            ? $this->user()?->can('update', $product) === true
            : $this->user()?->can('create', Product::class) === true;
    }

    /** @return array<string, array<int, mixed>|string> */
    public function rules(): array
    {
        $isEdit = $this->route('product') instanceof Product;

        return [
            'category_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('is_active', true),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $category = Category::query()->with('parent')->find($value);
                    if ($category?->parent && ! $category->parent->is_active) {
                        $fail(__('seller.products.category_invalid'));
                    }
                },
            ],
            'name' => ['required', 'string', 'min:3', 'max:200'],
            'brand' => ['required', 'string', 'max:100'],
            'sku' => ['nullable', 'string', 'max:80'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:20', 'max:20000'],
            'price' => ['required', 'integer', 'min:1000', 'max:1000000000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'weight_grams' => ['required', 'integer', 'min:1', 'max:100000'],
            'condition' => ['required', Rule::in([
                Product::CONDITION_NEW,
                Product::CONDITION_OPEN_BOX,
                Product::CONDITION_USED,
            ])],
            'completeness' => ['required', Rule::in([
                Product::COMPLETENESS_FULLSET,
                Product::COMPLETENESS_OPEN_BOX_PARTIAL,
                Product::COMPLETENESS_UNIT_ONLY,
            ])],
            'warranty_info' => ['nullable', 'string', 'max:150'],
            'driver_type' => ['nullable', 'string', 'max:80'],
            'driver_configuration' => ['nullable', 'string', 'max:150'],
            'impedance_ohm' => ['nullable', 'string', 'max:40'],
            'sensitivity_db' => ['nullable', 'string', 'max:40'],
            'frequency_response' => ['nullable', 'string', 'max:60'],
            'connector_type' => ['nullable', 'string', 'max:40'],
            'termination_type' => ['nullable', 'string', 'max:40'],
            'sound_signature' => ['nullable', 'string', 'max:80'],
            'is_negotiable' => ['sometimes', 'boolean'],
            'min_negotiable_price' => ['exclude_unless:is_negotiable,1', 'nullable', 'integer', 'min:1000', 'lt:price'],
            'image' => [
                $isEdit ? 'nullable' : 'required',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:3072',
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'category_id' => __('seller.products.fields.category'),
            'name' => __('seller.products.fields.name'),
            'brand' => __('seller.products.fields.brand'),
            'sku' => __('seller.products.fields.sku'),
            'short_description' => __('seller.products.fields.short_description'),
            'description' => __('seller.products.fields.description'),
            'price' => __('seller.products.fields.price'),
            'stock' => __('seller.products.fields.stock'),
            'weight_grams' => __('seller.products.fields.weight_grams'),
            'condition' => __('seller.products.fields.condition'),
            'completeness' => __('seller.products.fields.completeness'),
            'warranty_info' => __('seller.products.fields.warranty_info'),
            'driver_type' => __('seller.products.fields.driver_type'),
            'driver_configuration' => __('seller.products.fields.driver_configuration'),
            'impedance_ohm' => __('seller.products.fields.impedance'),
            'sensitivity_db' => __('seller.products.fields.sensitivity'),
            'frequency_response' => __('seller.products.fields.frequency_response'),
            'connector_type' => __('seller.products.fields.connector'),
            'termination_type' => __('seller.products.fields.termination'),
            'sound_signature' => __('seller.products.fields.sound_signature'),
            'min_negotiable_price' => __('seller.products.fields.minimum_offer'),
            'image' => __('seller.products.fields.image'),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'image.required' => __('seller.products.image_required'),
            'image.image' => __('seller.products.image_invalid'),
            'image.mimes' => __('seller.products.image_invalid'),
            'image.mimetypes' => __('seller.products.image_invalid'),
            'image.max' => __('seller.products.image_invalid'),
        ];
    }
}
