<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\Rule;

/**
 * @see memory-bank/decisions/ADR-25-langue-neerlandaise.md
 */
final class UpdateLocaleRequest extends FormRequest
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
            'locale' => ['required', 'string', Rule::in(Config::array('ghosty.locales'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'locale.required' => __('validation.account.locale.in'),
            'locale.string' => __('validation.account.locale.in'),
            'locale.in' => __('validation.account.locale.in'),
        ];
    }
}
