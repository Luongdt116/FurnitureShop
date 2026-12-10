<?php

namespace App\Http\Requests\Storefront;

use Illuminate\Foundation\Http\FormRequest;

class SearchSuggestionRequest extends FormRequest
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
            'q' => ['nullable', 'string'],
        ];
    }

    public function normalizedQuery(): string
    {
        $raw = trim((string) $this->query('q', ''));

        return mb_substr($raw, 0, 120);
    }
}
