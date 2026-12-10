<?php

namespace App\DTO;

use Illuminate\Foundation\Http\FormRequest;

final readonly class DraftFilterDTO
{
    public function __construct(
        public ?int $parentId,
        public ?bool $isRoot
    ) {}

    public static function fromRequest(FormRequest $request): self
    {
        return new self(
            parentId: $request->filled('parent_id') ? $request->integer('parent_id') : null,
            isRoot: $request->filled('is_root') ? $request->boolean('is_root') : null,
        );
    }
}
