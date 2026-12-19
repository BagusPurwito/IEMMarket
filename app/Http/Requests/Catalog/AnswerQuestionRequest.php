<?php

namespace App\Http\Requests\Catalog;

use Illuminate\Foundation\Http\FormRequest;

class AnswerQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isSeller();
    }

    public function rules(): array
    {
        return [
            'answer' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }
}
