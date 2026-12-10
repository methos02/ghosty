<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\Rule;

final class UpdateNovelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, string|array<int, mixed>>
     */
    public function rules(): array
    {
        $titleMin = Config::integer('ghosty.chapters.title_min_length');
        $titleMax = Config::integer('ghosty.chapters.title_max_length');

        return [
            'title' => "required|string|min:{$titleMin}|max:{$titleMax}",
            'genre_id' => 'required|integer|exists:genres,id',
            'language' => ['required', 'string', Rule::in(Config::array('ghosty.locales'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => __('validation.novel.title.required'),
            'title.min' => __('validation.novel.title.min'),
            'genre_id.required' => __('validation.novel.genre.required'),
            'genre_id.exists' => __('validation.novel.genre.exists'),
            'language.required' => __('validation.novel.language.in'),
            'language.string' => __('validation.novel.language.in'),
            'language.in' => __('validation.novel.language.in'),
        ];
    }
}
