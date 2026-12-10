<?php

namespace App\DTO;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Config;

final readonly class NovelFilterDTO
{
    public function __construct(
        public string $search,
        public ?int $genreId,
        public string $language
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        return new self(
            search: $request->string('search')->trim()->toString(),
            genreId: $request->filled('genre_id') ? $request->integer('genre_id') : null,
            language: $request->string('language', Config::string('app.fallback_locale'))->toString(),
        );
    }
}
