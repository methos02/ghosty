<?php

namespace App\Http\Controllers\Api\V1;

use App\DTO\ChapterDTO;
use App\DTO\NovelDTO;
use App\DTO\NovelFilterDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\NovelFilterRequest;
use App\Http\Requests\StoreNovelRequest;
use App\Http\Requests\UpdateNovelRequest;
use App\Http\Resources\NovelResource;
use App\Models\Novel;
use App\Models\User;
use App\Repositories\NovelRepository;
use App\Services\NovelService;
use Illuminate\Http\JsonResponse;

class NovelController extends Controller
{
    public function __construct(
        private readonly NovelRepository $novelsR,
        private readonly NovelService $novelService
    ) {}

    public function index(NovelFilterRequest $request): JsonResponse
    {
        $novels = $this->novelsR->paginate(NovelFilterDTO::fromRequest($request));

        return response()->json([
            'novels' => NovelResource::collection($novels->items()),
            'meta' => [
                'current_page' => $novels->currentPage(),
                'per_page' => $novels->perPage(),
                'total' => $novels->total(),
                'last_page' => $novels->lastPage(),
            ],
        ]);
    }

    public function show(Novel $novel): NovelResource
    {
        $novelDetailed = $this->novelsR->loadDetails($novel);

        return new NovelResource($novelDetailed);
    }

    public function update(UpdateNovelRequest $request, Novel $novel): NovelResource
    {
        $this->novelService->update($novel, NovelDTO::fromRequest($request));

        $updated = $this->novelsR->findBySlug($novel->slug);

        return new NovelResource($updated);
    }

    public function store(StoreNovelRequest $request): JsonResponse
    {
        /** @var User $author */
        $author = $request->user();

        $novel = $this->novelService->create(
            $author,
            NovelDTO::fromNovelCreation($request),
            ChapterDTO::fromNovelCreation($request)
        );

        $created = $this->novelsR->findBySlug($novel->slug);

        return (new NovelResource($created))
            ->response()
            ->setStatusCode(201);
    }
}
