<?php

namespace App\Services;

use App\DTO\LegacyChapterDTO;
use App\DTO\LegacyNovelDTO;
use App\DTO\LegacyUserDTO;
use App\Helpers\LegacyChapterTreeHelper;
use App\Helpers\LegacyTextHelper;
use App\Models\Chapter;
use App\Models\User;
use App\Repositories\LegacyImportRepository;
use App\Repositories\LegacyRepository;
use App\Repositories\NovelRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

/**
 * @see memory-bank/decisions/ADR-21-import-des-donnees-legacy.md
 */
class LegacyImportService
{
    private const INVALID_EMAIL_DOMAIN = 'ghosty.invalid';

    /**
     * @var array<string, int>
     */
    private array $imported = [];

    /**
     * @var list<string>
     */
    private array $reported = [];

    public function __construct(
        private readonly LegacyRepository $legacyR,
        private readonly LegacyImportRepository $legacyImportR,
        private readonly NovelRepository $novelsR,
        private readonly BranchService $branchService
    ) {}

    /**
     * @return array{imported: array<string, int>, reported: list<string>}
     */
    public function import(): array
    {
        if ($this->legacyImportR->hasUsers()) {
            throw new LogicException(__('legacy.target_not_empty'));
        }

        $this->imported = array_fill_keys(['genres', 'users', 'novels', 'chapters', 'likes', 'follows'], 0);
        $this->reported = [];

        DB::transaction(function (): void {
            $legacyNovels = $this->keptNovels();
            $legacyChapters = $this->chaptersOfKeptNovels($legacyNovels);

            $genreIds = $this->importGenres();
            $userIds = $this->importUsers($this->writerIds($legacyNovels, $legacyChapters), $this->publishingAuthorIds($legacyChapters));
            $novelIds = $this->importNovels($legacyNovels, $genreIds, $userIds);
            $chapters = $this->importChapters($legacyChapters, $novelIds, $userIds);
            $this->importLikes($chapters, $userIds);
            $this->legacyImportR->updateCounters();
            $this->electMainBranches($legacyChapters, $novelIds, $chapters);
            $this->importFollows($userIds, $novelIds);
        });

        return ['imported' => $this->imported, 'reported' => $this->reported];
    }

    /**
     * @return Collection<int, LegacyNovelDTO>
     */
    private function keptNovels(): Collection
    {
        $excludedTitles = array_map(LegacyTextHelper::titleKey(...), $this->legacyR->excludedNovelTitles());
        $keptNovels = new Collection;

        foreach ($this->legacyR->novels() as $legacyNovel) {
            if (in_array(LegacyTextHelper::titleKey($legacyNovel->title), $excludedTitles, true)) {
                $this->report('novel_excluded', ['id' => $legacyNovel->id, 'title' => $legacyNovel->title]);

                continue;
            }

            $keptNovels->push($legacyNovel);
        }

        return $keptNovels;
    }

    /**
     * @param  Collection<int, LegacyNovelDTO>  $legacyNovels
     * @return Collection<int, LegacyChapterDTO>
     */
    private function chaptersOfKeptNovels(Collection $legacyNovels): Collection
    {
        $keptNovelIds = $legacyNovels->pluck('id')->flip();

        return $this->legacyR->chapters()
            ->filter(fn (LegacyChapterDTO $legacyChapter): bool => $keptNovelIds->has($legacyChapter->novelId))
            ->values();
    }

    /**
     * @param  Collection<int, LegacyNovelDTO>  $legacyNovels
     * @param  Collection<int, LegacyChapterDTO>  $legacyChapters
     * @return array<int, true>
     */
    private function writerIds(Collection $legacyNovels, Collection $legacyChapters): array
    {
        $writerIds = [];

        foreach ($legacyNovels as $legacyNovel) {
            $writerIds[$legacyNovel->authorId] = true;
        }

        foreach ($legacyChapters as $legacyChapter) {
            $writerIds[$legacyChapter->authorId] = true;
        }

        return $writerIds;
    }

    /**
     * @return array<int, int>
     */
    private function importGenres(): array
    {
        $genreIds = [];

        foreach ($this->legacyR->genres() as $legacyGenre) {
            $genreId = $this->legacyImportR->findGenreIdBySlug(Str::slug($legacyGenre->name));

            if ($genreId === null) {
                $genreId = $this->legacyImportR->createGenre($legacyGenre->name);
                $this->imported['genres']++;
                $this->report('genre_created', ['name' => $legacyGenre->name, 'id' => $legacyGenre->id]);
            }

            $genreIds[$legacyGenre->id] = $genreId;
        }

        return $genreIds;
    }

    /**
     * @param  Collection<int, LegacyChapterDTO>  $legacyChapters
     * @return array<int, true>
     */
    private function publishingAuthorIds(Collection $legacyChapters): array
    {
        $authorIds = [];

        foreach ($legacyChapters as $legacyChapter) {
            if ($legacyChapter->isDraft()) {
                continue;
            }

            $authorIds[$legacyChapter->authorId] = true;
        }

        return $authorIds;
    }

    /**
     * @param  array<int, true>  $writerIds
     * @param  array<int, true>  $publishingAuthorIds
     * @return array<int, int>
     */
    private function importUsers(array $writerIds, array $publishingAuthorIds): array
    {
        $userIds = [];
        $takenUsernames = [];
        $takenEmails = [];
        $skippedCount = 0;

        foreach ($this->legacyR->users() as $legacyUser) {
            if (! isset($writerIds[$legacyUser->id]) && ! $legacyUser->isModerator() && ! $legacyUser->isAdmin()) {
                $skippedCount++;

                continue;
            }

            $slug = $this->legacyImportR->uniqueUserSlug();
            $username = $legacyUser->isDeleted ? User::DELETED_PREFIX.$slug : $legacyUser->username;
            $email = $legacyUser->isDeleted ? User::DELETED_PREFIX.$slug.'@'.self::INVALID_EMAIL_DOMAIN : $legacyUser->email;

            if (isset($takenUsernames[mb_strtolower($username)])) {
                $renamed = "{$username}-{$legacyUser->id}";
                $this->report('username_renamed', ['id' => $legacyUser->id, 'username' => $username, 'renamed' => $renamed]);
                $username = $renamed;
            }

            if (isset($takenEmails[mb_strtolower($email)])) {
                $replaced = "legacy-{$legacyUser->id}@".self::INVALID_EMAIL_DOMAIN;
                $this->report('email_replaced', ['id' => $legacyUser->id, 'email' => $email, 'replaced' => $replaced]);
                $email = $replaced;
            }

            $takenUsernames[mb_strtolower($username)] = true;
            $takenEmails[mb_strtolower($email)] = true;

            $userIds[$legacyUser->id] = $this->legacyImportR->createUser([
                'slug' => $slug,
                'username' => $username,
                'email' => $email,
                'email_verified_at' => $legacyUser->isConfirmed() ? now() : null,
                'password' => Str::random(64),
                'legacy_password' => $legacyUser->isDeleted ? null : $legacyUser->passwordHash,
                'roles' => $this->roles($legacyUser, isset($publishingAuthorIds[$legacyUser->id])),
                'notifications_enabled' => $legacyUser->wantsNotifications,
                'deleted_at' => $legacyUser->isDeleted ? now() : null,
            ]);

            $this->imported['users']++;
        }

        if ($skippedCount > 0) {
            $this->report('users_without_writing', ['count' => $skippedCount]);
        }

        return $userIds;
    }

    /**
     * @return list<string>
     */
    private function roles(LegacyUserDTO $legacyUser, bool $hasPublished): array
    {
        $roles = [User::ROLE_READER];

        if ($hasPublished) {
            $roles[] = User::ROLE_AUTHOR;
        }

        if ($legacyUser->isModerator()) {
            $roles[] = User::ROLE_MODERATOR;
        }

        if ($legacyUser->isAdmin()) {
            $roles[] = User::ROLE_ADMIN;
        }

        return $roles;
    }

    /**
     * @param  Collection<int, LegacyNovelDTO>  $legacyNovels
     * @param  array<int, int>  $genreIds
     * @param  array<int, int>  $userIds
     * @return array<int, int>
     */
    private function importNovels(Collection $legacyNovels, array $genreIds, array $userIds): array
    {
        $novelIds = [];

        foreach ($legacyNovels as $legacyNovel) {
            $genreId = $genreIds[$legacyNovel->genreId] ?? null;

            if (! isset($userIds[$legacyNovel->authorId])) {
                $this->report('novel_without_author', ['id' => $legacyNovel->id, 'author_id' => $legacyNovel->authorId]);

                continue;
            }

            if ($genreId === null) {
                $this->report('novel_without_genre', ['id' => $legacyNovel->id, 'genre_id' => $legacyNovel->genreId]);

                continue;
            }

            $publishedAt = $this->legacyDate($legacyNovel->publishedAt);

            $novelIds[$legacyNovel->id] = $this->legacyImportR->createNovel([
                'title' => $legacyNovel->title,
                'author_id' => $userIds[$legacyNovel->authorId],
                'genre_id' => $genreId,
                'created_at' => $publishedAt,
                'updated_at' => $publishedAt,
            ]);

            $this->imported['novels']++;
        }

        return $novelIds;
    }

    /**
     * @param  Collection<int, LegacyChapterDTO>  $legacyChapters
     * @param  array<int, int>  $novelIds
     * @param  array<int, int>  $userIds
     * @return array<int, array{id: int, path: string, author_id: int, is_published: bool}>
     */
    private function importChapters(Collection $legacyChapters, array $novelIds, array $userIds): array
    {
        $chapters = [];

        foreach ($this->groupByNovel($legacyChapters) as $legacyNovelId => $novelChapters) {
            $novelId = $novelIds[$legacyNovelId] ?? null;

            if ($novelId === null) {
                foreach ($novelChapters as $legacyChapter) {
                    $this->report('chapter_without_novel', ['id' => $legacyChapter->id, 'novel_id' => $legacyNovelId]);
                }

                continue;
            }

            $placements = LegacyChapterTreeHelper::placements($this->treeNodes($novelChapters));
            $parentsFirst = $novelChapters->sortBy(fn (LegacyChapterDTO $legacyChapter): int => $placements[$legacyChapter->id]['depth'] ?? PHP_INT_MAX);

            foreach ($parentsFirst as $legacyChapter) {
                $placement = $placements[$legacyChapter->id] ?? null;

                if ($placement === null) {
                    $this->report('chapter_without_parent', ['id' => $legacyChapter->id, 'novel_id' => $legacyNovelId, 'order' => $legacyChapter->order]);

                    continue;
                }

                $publishedAt = $this->legacyDate($legacyChapter->publishedAt);
                $parent = $placement['parent_id'] === null ? null : $chapters[$placement['parent_id']];
                $authorId = $userIds[$legacyChapter->authorId];

                $created = $this->legacyImportR->createChapter([
                    'novel_id' => $novelId,
                    'parent_id' => $parent['id'] ?? null,
                    'author_id' => $authorId,
                    'title' => $legacyChapter->title !== '' ? $legacyChapter->title : __('chapters.default_title', ['position' => $legacyChapter->order]),
                    'content' => LegacyTextHelper::plainText($legacyChapter->content),
                    'summary' => $legacyChapter->summary !== '' ? $legacyChapter->summary : null,
                    'depth' => $placement['depth'],
                    'status' => $legacyChapter->isDraft() ? Chapter::STATUS_DRAFT : Chapter::STATUS_PUBLISHED,
                    'published_at' => $legacyChapter->isDraft() ? null : $publishedAt,
                    'created_at' => $publishedAt,
                    'updated_at' => $publishedAt,
                ], $parent['path'] ?? '/');

                $chapters[$legacyChapter->id] = [...$created, 'author_id' => $authorId, 'is_published' => ! $legacyChapter->isDraft()];
                $this->imported['chapters']++;
            }
        }

        return $chapters;
    }

    /**
     * @param  Collection<int, LegacyChapterDTO>  $legacyChapters
     * @return array<int, Collection<int, LegacyChapterDTO>>
     */
    private function groupByNovel(Collection $legacyChapters): array
    {
        $byNovel = [];

        foreach ($legacyChapters as $legacyChapter) {
            $byNovel[$legacyChapter->novelId] ??= new Collection;
            $byNovel[$legacyChapter->novelId]->push($legacyChapter);
        }

        return $byNovel;
    }

    /**
     * @param  Collection<int, LegacyChapterDTO>  $novelChapters
     * @return list<array{id: int, order: int, status: int}>
     */
    private function treeNodes(Collection $novelChapters): array
    {
        return array_values($novelChapters->map(fn (LegacyChapterDTO $legacyChapter): array => $legacyChapter->treeNode())->all());
    }

    /**
     * @param  array<int, array{id: int, path: string, author_id: int, is_published: bool}>  $chapters
     * @param  array<int, int>  $userIds
     */
    private function importLikes(array $chapters, array $userIds): void
    {
        $liked = [];
        $chapterMorph = (new Chapter)->getMorphClass();

        foreach ($this->legacyR->chapterUpvotes() as $upvote) {
            $chapter = $chapters[$upvote->chapterId] ?? null;
            $userId = $userIds[$upvote->userId] ?? null;

            if ($chapter === null || $userId === null || ! $chapter['is_published'] || $chapter['author_id'] === $userId || isset($liked[$userId][$chapter['id']])) {
                continue;
            }

            $this->legacyImportR->createLike([
                'user_id' => $userId,
                'likeable_type' => $chapterMorph,
                'likeable_id' => $chapter['id'],
                'created_at' => $this->legacyDate($upvote->votedAt),
            ]);

            $liked[$userId][$chapter['id']] = true;
            $this->imported['likes']++;
        }
    }

    /**
     * @param  Collection<int, LegacyChapterDTO>  $legacyChapters
     * @param  array<int, int>  $novelIds
     * @param  array<int, array{id: int, path: string, author_id: int, is_published: bool}>  $chapters
     */
    private function electMainBranches(Collection $legacyChapters, array $novelIds, array $chapters): void
    {
        $chaptersByNovel = $this->groupByNovel($legacyChapters);
        $legacyNovelIds = array_flip($novelIds);

        foreach ($this->legacyImportR->novels() as $novel) {
            $legacyNovelId = $legacyNovelIds[$novel->id];
            $this->branchService->recomputeBranchLikeCounts($novel);

            $lastAcceptedChapterId = LegacyChapterTreeHelper::lastAcceptedChapterId($this->treeNodes($chaptersByNovel[$legacyNovelId] ?? new Collection));
            $lastAcceptedChapter = $lastAcceptedChapterId === null ? null : ($chapters[$lastAcceptedChapterId] ?? null);

            if ($lastAcceptedChapter !== null) {
                $this->novelsR->setLastChapterOfMainBranch($novel->id, $lastAcceptedChapter['id']);
            }

            $this->branchService->updateLastChapterOfMainBranch($novel);
        }
    }

    /**
     * @param  array<int, int>  $userIds
     * @param  array<int, int>  $novelIds
     */
    private function importFollows(array $userIds, array $novelIds): void
    {
        $lastChapterIds = $this->legacyImportR->lastChapterIdsOfMainBranch();
        $followed = [];

        foreach ($this->legacyR->activeFavorites() as $favorite) {
            $novelId = $novelIds[$favorite->novelId] ?? null;
            $userId = $userIds[$favorite->userId] ?? null;
            $chapterId = $novelId === null ? null : ($lastChapterIds[$novelId] ?? null);

            if ($chapterId === null || $userId === null || isset($followed[$userId][$chapterId])) {
                continue;
            }

            $this->legacyImportR->createFollow([
                'user_id' => $userId,
                'chapter_id' => $chapterId,
                'created_at' => $this->legacyDate($favorite->favoritedAt),
            ]);

            $followed[$userId][$chapterId] = true;
            $this->imported['follows']++;
        }
    }

    private function legacyDate(?string $value): Carbon
    {
        if ($value === null || $value === '' || str_starts_with($value, '0000')) {
            return now();
        }

        return Carbon::parse($value);
    }

    /**
     * @param  array<string, int|string>  $replacements
     */
    private function report(string $key, array $replacements): void
    {
        $this->reported[] = __("legacy.reported.{$key}", $replacements);
    }
}
