<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'locale_code' => ['required', 'string', 'max:10', 'exists:locales,code'],
            'key'         => [
                'required',
                'string',
                'max:255',
                Rule::unique('translations', 'key')
                    ->where('locale_code', $this->input('locale_code'))
                    ->whereNull('deleted_at'),
            ],
            'value'  => ['required', 'string'],
            'tags'   => ['sometimes', 'array'],
            'tags.*' => ['integer', 'exists:tags,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'locale_code.exists' => 'The specified locale does not exist. Create it first via POST /api/locales.',
            'key.unique'         => 'This key already exists for the given locale.',
            'tags.*.exists'      => 'One or more tag IDs do not exist. Create tags first via POST /api/tags.',
        ];
    }
}
