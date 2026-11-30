<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReportRequest;
use App\Http\Requests\StoreUserReportRequest;
use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Contracts\Reportable;
use App\Models\NovelCover;
use App\Models\User;
use App\Repositories\ReportRepository;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

/**
 * @see memory-bank/decisions/ADR-08-soutien-positif-et-continuite-automatique.md
 * @see memory-bank/decisions/ADR-15-traitement-de-la-moderation.md
 */
class ReportController extends Controller
{
    public function __construct(
        private readonly ReportRepository $reportsR
    ) {}

    /**
     * @throws AuthorizationException
     */
    public function storeForChapter(StoreReportRequest $request, Chapter $chapter): JsonResponse
    {
        if (! $chapter->isPublished()) {
            abort(404);
        }

        return $this->store($request, $chapter);
    }

    /**
     * @throws AuthorizationException
     */
    public function storeForComment(StoreReportRequest $request, Comment $comment): JsonResponse
    {
        if (! $comment->isVisible()) {
            abort(404);
        }

        return $this->store($request, $comment);
    }

    /**
     * @see memory-bank/decisions/ADR-16-illustrations-du-roman.md
     *
     * @throws AuthorizationException
     */
    public function storeForCover(StoreReportRequest $request, NovelCover $cover): JsonResponse
    {
        return $this->store($request, $cover);
    }

    /**
     * @see memory-bank/decisions/ADR-17-profils-et-signalement-utilisateur.md
     *
     * @throws AuthorizationException
     */
    public function storeForUser(StoreUserReportRequest $request, User $user): JsonResponse
    {
        if ($request->user()?->id === $user->id) {
            throw new AuthorizationException(__('reports.denied.self'));
        }

        return $this->store($request, $user);
    }

    /**
     * @throws AuthorizationException
     */
    private function store(StoreReportRequest|StoreUserReportRequest $request, Reportable $reportable): JsonResponse
    {
        /** @var User $reporter */
        $reporter = $request->user();

        if ($reporter->isBanned()) {
            throw new AuthorizationException(__('reports.denied.banned'));
        }

        if ($reporter->id === $reportable->reportedUser()->id) {
            throw new AuthorizationException(__('reports.denied.own_content'));
        }

        if ($this->reportsR->exists($reporter->id, $reportable)) {
            return response()->json(['message' => __('reports.denied.already_reported')], 409);
        }

        $this->reportsR->create(
            $reporter->id,
            $reportable,
            $request->string('reason')->toString(),
            $request->filled('description') ? $request->string('description')->toString() : null
        );

        return response()->json(['message' => __('reports.created')], 201);
    }
}
