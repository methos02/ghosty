<?php

namespace App\Services;

use App\DTO\ChapterDTO;
use App\Models\Chapter;
use App\Models\Novel;
use App\Models\User;
use App\Repositories\ChapterRepository;
use App\Repositories\ChapterVersionRepository;
use App\Repositories\NovelRepository;
use App\Repositories\ReportRepository;
use App\Repositories\UserRepository;
use App\Services\Notifications\ChapterContinuedNotificationService;
use App\Services\Notifications\FollowedBranchExtendedNotificationService;
use Illuminate\Support\Facades\DB;

/**
 * @see memory-bank/decisions/ADR-07-modele-multivers-arbre-de-chapitres.md
 * @see memory-bank/decisions/ADR-11-chapitre-publie-non-reecrivable.md
 */
class ChapterService
{
    public function __construct(
        private readonly ChapterRepository $chaptersR,
        private readonly NovelRepository $novelsR,
        private readonly ChapterVersionRepository $chapterVersionsR,
        private readonly UserRepository $usersR,
        private readonly ReportRepository $reportsR,
        private readonly ChapterContinuedNotificationService $chapterContinuedNotificationService,
        private readonly FollowedBranchExtendedNotificationService $followedBranchExtendedNotificationService
    ) {}

    public function create(Novel $novel, User $author, ChapterDTO $chapterDTO): Chapter
    {
        return DB::transaction(function () use ($novel, $author, $chapterDTO) {
            $chapter = $this->chaptersR->create($this->attributes($chapterDTO, $author, [
                'novel_id' => $novel->id,
                'parent_id' => null,
                'depth' => 0,
            ]));

            if (! $chapterDTO->asDraft) {
                $this->registerPublication($chapter, null);
            }

            return $this->withPath($chapter, Chapter::PATH_SEPARATOR);
        });
    }

    public function createChild(Chapter $parent, User $author, ChapterDTO $chapterDTO): Chapter
    {
        return DB::transaction(function () use ($parent, $author, $chapterDTO) {
            $chapter = $this->chaptersR->create($this->attributes($chapterDTO, $author, [
                'novel_id' => $parent->novel_id,
                'parent_id' => $parent->id,
                'depth' => $parent->depth + 1,
            ]));

            if (! $chapterDTO->asDraft) {
                $this->registerPublication($chapter, $parent);
            }

            return $this->withPath($chapter, $parent->path);
        });
    }

    public function publish(Chapter $chapter): Chapter
    {
        return DB::transaction(function () use ($chapter) {
            $published = $this->chaptersR->update($chapter, [
                'status' => Chapter::STATUS_PUBLISHED,
                'published_at' => now(),
            ]);

            $this->registerPublication($published, $this->chaptersR->findParent($published));

            return $published;
        });
    }

    public function update(Chapter $chapter, ChapterDTO $chapterDTO): Chapter
    {
        if ($chapter->isDraft()) {
            return $this->chaptersR->update($chapter, $chapterDTO->attributes());
        }

        return $this->chaptersR->update($chapter, [
            ...$chapterDTO->attributes(),
            'corrected_at' => now(),
        ]);
    }

    public function delete(Chapter $chapter): void
    {
        DB::transaction(function () use ($chapter) {
            if (! $chapter->isRoot()) {
                $this->trimMainBranchAt($chapter);
                $this->reportsR->deleteAllOnReportable($chapter);
                $this->chaptersR->delete($chapter);

                return;
            }

            $this->reportsR->deleteAllOnChaptersOfNovel($chapter->novel_id);
            $this->chaptersR->deleteByNovel($chapter->novel_id);
            $this->novelsR->deleteById($chapter->novel_id);
        });
    }

    /**
     * @see memory-bank/decisions/ADR-15-traitement-de-la-moderation.md
     */
    public function hide(Chapter $chapter): void
    {
        DB::transaction(function () use ($chapter) {
            $this->trimMainBranchAt($chapter);
            $this->chaptersR->update($chapter, ['status' => Chapter::STATUS_HIDDEN]);
            $this->novelsR->decrementChapterCount($chapter->novel_id);

            $parent = $this->chaptersR->findParent($chapter);

            if ($parent !== null) {
                $this->chaptersR->decrementChildrenCount($parent);
            }
        });
    }

    /**
     * @see memory-bank/decisions/ADR-15-traitement-de-la-moderation.md
     */
    public function restore(Chapter $chapter): void
    {
        DB::transaction(function () use ($chapter) {
            $this->chaptersR->update($chapter, ['status' => Chapter::STATUS_PUBLISHED]);
            $this->novelsR->incrementChapterCount($chapter->novel_id);

            $parent = $this->chaptersR->findParent($chapter);

            if ($parent !== null) {
                $this->chaptersR->incrementChildrenCount($parent);
            }
        });
    }

    /**
     * @see memory-bank/decisions/ADR-15-traitement-de-la-moderation.md
     */
    public function removePassages(Chapter $chapter, User $moderator, string $contentAfterRemoval): void
    {
        DB::transaction(function () use ($chapter, $moderator, $contentAfterRemoval) {
            $this->chapterVersionsR->create($chapter->id, $moderator->id, $chapter->content);
            $this->chaptersR->update($chapter, [
                'content' => $contentAfterRemoval,
                'corrected_at' => now(),
            ]);
        });
    }

    /**
     * @see memory-bank/decisions/ADR-08-soutien-positif-et-continuite-automatique.md
     */
    private function trimMainBranchAt(Chapter $deletedChapter): void
    {
        $lastChapterOfMainBranch = $this->chaptersR->lastChapterOfMainBranch($deletedChapter->novel_id);
        $parent = $this->chaptersR->findParent($deletedChapter);

        if ($lastChapterOfMainBranch === null || $parent === null) {
            return;
        }

        if (! in_array($deletedChapter->id, $lastChapterOfMainBranch->pathChapterIds(), true)) {
            return;
        }

        $this->novelsR->trimMainBranchTo($deletedChapter->novel_id, $parent->id);
    }

    private function withPath(Chapter $chapter, string $prefix): Chapter
    {
        return $this->chaptersR->update($chapter, [
            'path' => $prefix.$chapter->id.Chapter::PATH_SEPARATOR,
        ]);
    }

    private function registerPublication(Chapter $chapter, ?Chapter $parent): void
    {
        $this->novelsR->incrementChapterCount($chapter->novel_id);
        $this->usersR->addRole($chapter->author, User::ROLE_AUTHOR);

        if ($parent === null) {
            $this->novelsR->setLastChapterOfMainBranch($chapter->novel_id, $chapter->id);

            return;
        }

        $this->chaptersR->incrementChildrenCount($parent);
        $this->chaptersR->updateBranchLikeCount($chapter, $parent);
        $this->chapterContinuedNotificationService->create($chapter, $parent);
        $this->followedBranchExtendedNotificationService->create($chapter, $parent);
    }

    /**
     * @param  array<string, mixed>  $position
     * @return array<string, mixed>
     */
    private function attributes(ChapterDTO $chapterDTO, User $author, array $position): array
    {
        return [
            ...$position,
            ...$chapterDTO->attributes(),
            'author_id' => $author->id,
            'path' => '',
            'status' => $chapterDTO->asDraft ? Chapter::STATUS_DRAFT : Chapter::STATUS_PUBLISHED,
            'published_at' => $chapterDTO->asDraft ? null : now(),
        ];
    }
}
