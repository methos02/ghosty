<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\Rule;

final class NovelFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string'],
            'genre_id' => ['nullable', 'integer'],
            'language' => ['sometimes', 'string', Rule::in(Config::array('ghosty.locales'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'search.string' => __('validation.novel_filter.search.string'),
            'genre_id.integer' => __('validation.novel_filter.genre_id.integer'),
            'language.string' => __('validation.novel_filter.language.in'),
            'language.in' => __('validation.novel_filter.language.in'),
        ];
    }
}
