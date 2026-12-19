@extends('layouts.app')

@php($editing = $product->exists)

@section('title', $editing ? __('seller.products.edit_title') : __('seller.products.create_title'))

@section('content')
    <div class="mx-auto max-w-4xl space-y-6">
        <div>
            <a href="{{ route('seller.products.index') }}" class="text-sm text-[#D97706] hover:underline dark:text-[#E5A93C]">
                {{ __('seller.products.back_to_list') }}
            </a>
            <h1 class="mt-2 text-2xl font-bold">{{ $editing ? __('seller.products.edit_title') : __('seller.products.create_title') }}</h1>
            <p class="mt-1 text-sm text-[var(--text-secondary)]">{{ __('seller.products.form_intro') }}</p>
        </div>

        <form method="POST" action="{{ $editing ? route('seller.products.update', $product) : route('seller.products.store') }}" enctype="multipart/form-data" class="surface-card space-y-7 rounded-2xl p-5 sm:p-7">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif

            <section class="space-y-4">
                <h2 class="border-b border-[var(--border-subtle)] pb-2 text-base font-semibold">{{ __('seller.products.basic_section') }}</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="name" class="mb-1.5 block text-sm font-medium">{{ __('seller.products.fields.name') }}</label>
                        <input id="name" name="name" required minlength="3" maxlength="200" value="{{ old('name', $product->name) }}" class="input-field w-full">
                        @error('name')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="brand" class="mb-1.5 block text-sm font-medium">{{ __('seller.products.fields.brand') }}</label>
                        <input id="brand" name="brand" required maxlength="100" value="{{ old('brand', $product->brand) }}" class="input-field w-full">
                        @error('brand')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="sku" class="mb-1.5 block text-sm font-medium">{{ __('seller.products.fields.sku') }}</label>
                        <input id="sku" name="sku" maxlength="80" value="{{ old('sku', $product->sku) }}" class="input-field w-full">
                        @error('sku')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="category_id" class="mb-1.5 block text-sm font-medium">{{ __('seller.products.fields.category') }}</label>
                        <select id="category_id" name="category_id" required class="input-field w-full">
                            <option value="">{{ __('seller.products.select_category') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) old('category_id', $product->category_id) === (string) $category->id)>
                                    {{ $category->parent ? $category->parent->name . ' / ' : '' }}{{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="short_description" class="mb-1.5 block text-sm font-medium">{{ __('seller.products.fields.short_description') }}</label>
                        <input id="short_description" name="short_description" maxlength="255" value="{{ old('short_description', $product->short_description) }}" class="input-field w-full">
                        @error('short_description')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>

                    <div class="sm:col-span-2">
                        <label for="description" class="mb-1.5 block text-sm font-medium">{{ __('seller.products.fields.description') }}</label>
                        <textarea id="description" name="description" required minlength="20" maxlength="20000" rows="6" class="input-field w-full">{{ old('description', $product->description) }}</textarea>
                        @error('description')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="border-b border-[var(--border-subtle)] pb-2 text-base font-semibold">{{ __('seller.products.sale_section') }}</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="price" class="mb-1.5 block text-sm font-medium">{{ __('seller.products.fields.price') }}</label>
                        <input id="price" name="price" type="number" min="1000" max="1000000000000" step="1" required value="{{ old('price', $product->price) }}" class="input-field w-full font-mono">
                        @error('price')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="stock" class="mb-1.5 block text-sm font-medium">{{ __('seller.products.fields.stock') }}</label>
                        <input id="stock" name="stock" type="number" min="0" max="1000000" step="1" required value="{{ old('stock', $product->stock ?? 0) }}" class="input-field w-full font-mono">
                        @error('stock')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="weight_grams" class="mb-1.5 block text-sm font-medium">{{ __('seller.products.fields.weight_grams') }}</label>
                        <input id="weight_grams" name="weight_grams" type="number" min="1" max="100000" step="1" required value="{{ old('weight_grams', $product->weight_grams ?? 250) }}" class="input-field w-full font-mono">
                        @error('weight_grams')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex items-start gap-3 rounded-xl border border-[var(--border-subtle)] p-3 sm:mt-6">
                        <input id="is_negotiable" name="is_negotiable" type="checkbox" value="1" @checked(old('is_negotiable', $product->exists ? $product->is_negotiable : true)) class="mt-1 h-4 w-4 accent-[#E5A93C]">
                        <label for="is_negotiable" class="text-sm font-medium">{{ __('seller.products.fields.negotiable') }}</label>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="min_negotiable_price" class="mb-1.5 block text-sm font-medium">{{ __('seller.products.fields.minimum_offer') }}</label>
                        <input id="min_negotiable_price" name="min_negotiable_price" type="number" min="1000" max="1000000000000" step="1" value="{{ old('min_negotiable_price', $product->min_negotiable_price) }}" class="input-field w-full font-mono sm:max-w-sm">
                        <p class="mt-1 text-xs text-[var(--text-secondary)]">{{ __('seller.products.minimum_offer_hint') }}</p>
                        @error('min_negotiable_price')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="border-b border-[var(--border-subtle)] pb-2 text-base font-semibold">{{ __('seller.products.condition_section') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="condition" class="mb-1.5 block text-sm font-medium">{{ __('seller.products.fields.condition') }}</label>
                        <select id="condition" name="condition" required class="input-field w-full">
                            @foreach ([\App\Models\Product::CONDITION_NEW, \App\Models\Product::CONDITION_OPEN_BOX, \App\Models\Product::CONDITION_USED] as $condition)
                                <option value="{{ $condition }}" @selected(old('condition', $product->condition ?? \App\Models\Product::CONDITION_NEW) === $condition)>{{ __('catalog.conditions.' . $condition) }}</option>
                            @endforeach
                        </select>
                        @error('condition')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="completeness" class="mb-1.5 block text-sm font-medium">{{ __('seller.products.fields.completeness') }}</label>
                        <select id="completeness" name="completeness" required class="input-field w-full">
                            @foreach ([\App\Models\Product::COMPLETENESS_FULLSET, \App\Models\Product::COMPLETENESS_OPEN_BOX_PARTIAL, \App\Models\Product::COMPLETENESS_UNIT_ONLY] as $completeness)
                                <option value="{{ $completeness }}" @selected(old('completeness', $product->completeness ?? \App\Models\Product::COMPLETENESS_FULLSET) === $completeness)>{{ __('catalog.completeness.' . $completeness) }}</option>
                            @endforeach
                        </select>
                        @error('completeness')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="warranty_info" class="mb-1.5 block text-sm font-medium">{{ __('seller.products.fields.warranty_info') }}</label>
                        <input id="warranty_info" name="warranty_info" maxlength="150" value="{{ old('warranty_info', $product->warranty_info) }}" class="input-field w-full">
                        @error('warranty_info')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                    </div>
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="border-b border-[var(--border-subtle)] pb-2 text-base font-semibold">{{ __('seller.products.audio_specs_section') }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ([
                        'driver_type' => ['driver_type', 80],
                        'driver_configuration' => ['driver_configuration', 150],
                        'impedance_ohm' => ['impedance', 40],
                        'sensitivity_db' => ['sensitivity', 40],
                        'frequency_response' => ['frequency_response', 60],
                        'connector_type' => ['connector', 40],
                        'termination_type' => ['termination', 40],
                        'sound_signature' => ['sound_signature', 80],
                    ] as $field => $label)
                        <div>
                            <label for="{{ $field }}" class="mb-1.5 block text-sm font-medium">{{ __('seller.products.fields.' . $label[0]) }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" maxlength="{{ $label[1] }}" value="{{ old($field, $product->{$field}) }}" class="input-field w-full">
                            @error($field)<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="space-y-4">
                <h2 class="border-b border-[var(--border-subtle)] pb-2 text-base font-semibold">{{ __('seller.products.image_section') }}</h2>
                @if ($product->primaryImage)
                    <div class="flex items-center gap-4">
                        <img src="{{ $product->primaryImage->url }}" alt="{{ $product->name }}" class="h-24 w-24 rounded-xl border border-[var(--border-subtle)] object-cover">
                        <p class="text-sm text-[var(--text-secondary)]">{{ __('seller.products.current_image') }}</p>
                    </div>
                @endif
                <div>
                    <label for="image" class="mb-1.5 block text-sm font-medium">{{ __('seller.products.fields.image') }}</label>
                    <input id="image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" @required(! $editing) class="input-field w-full">
                    <p class="mt-1 text-xs text-[var(--text-secondary)]">{{ $editing ? __('seller.products.image_replace_hint') : __('seller.products.image_hint') }}</p>
                    @error('image')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                </div>
            </section>

            <div class="flex flex-col-reverse gap-3 border-t border-[var(--border-subtle)] pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('seller.products.index') }}" class="btn-secondary px-4 py-2.5 text-center text-sm font-medium">
                    {{ __('seller.products.cancel') }}
                </a>
                <button type="submit" class="btn-accent px-5 py-2.5 text-sm font-semibold">
                    {{ $editing ? __('seller.products.save') : __('seller.products.publish') }}
                </button>
            </div>
        </form>
    </div>
@endsection
