<?php

namespace App\Http\Requests;

use App\Helpers\RouteBindingHelper;
use App\Models\Chapter;
use App\Rules\LimitedTextChange;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Config;

/**
 * @see memory-bank/decisions/ADR-11-chapitre-publie-non-reecrivable.md
 */
final class UpdateChapterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(RouteBindingHelper $routeBinding): array
    {
        $chapter = $routeBinding->chapter($this);

        if ($chapter->isDraft()) {
            return $this->draftRules();
        }

        return $this->correctionRules($chapter);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => __('validation.chapter.title.required'),
            'title.min' => __('validation.chapter.title.min'),
            'content.required' => __('validation.chapter.content.required'),
            'content.max' => __('validation.chapter.content.max'),
            'summary.required' => __('validation.chapter.summary.required'),
            'summary.max' => __('validation.chapter.summary.max'),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function draftRules(): array
    {
        $titleMin = Config::integer('ghosty.chapters.title_min_length');
        $titleMax = Config::integer('ghosty.chapters.title_max_length');

        return [
            'title' => ['required', 'string', "min:{$titleMin}", "max:{$titleMax}"],
            'content' => ['required', 'string', 'max:'.Config::integer('ghosty.chapters.content_max_length')],
            'summary' => ['required', 'string', 'max:'.Config::integer('ghosty.chapters.summary_max_length')],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function correctionRules(Chapter $published): array
    {
        $titleMax = Config::integer('ghosty.chapters.title_max_length');
        $contentMax = Config::integer('ghosty.chapters.content_max_length');
        $summaryMax = Config::integer('ghosty.chapters.summary_max_length');

        return [
            'title' => ['bail', 'required', 'string', "max:{$titleMax}", new LimitedTextChange($published->title)],
            'content' => ['bail', 'required', 'string', "max:{$contentMax}", new LimitedTextChange($published->content)],
            'summary' => ['bail', 'required', 'string', "max:{$summaryMax}", new LimitedTextChange($published->summary ?? '')],
        ];
    }
}
