<?php

namespace App\Http\Requests\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $userId = $this->user()->id;

        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($userId)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'locale' => ['required', 'string', Rule::in(['id', 'en'])],
            'sound_signature' => ['nullable', 'string', 'max:100'],
            'preferred_genres' => ['nullable', 'string', 'max:255'],
            'daily_driver' => ['nullable', 'string', 'max:150'],
            'avatar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }
}
