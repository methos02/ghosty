<?php

namespace App\Repositories;

use App\Helpers\AggregateHelper;
use App\Models\Chapter;
use App\Models\Follow;
use App\Models\Genre;
use App\Models\Like;
use App\Models\Novel;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use stdClass;

/**
 * @see memory-bank/decisions/ADR-21-import-des-donnees-legacy.md
 */
class LegacyImportRepository
{
    public function hasUsers(): bool
    {
        return User::query()->exists();
    }

    public function uniqueUserSlug(): string
    {
        return User::generateUniqueSlug();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createUser(array $attributes): int
    {
        $user = (new User)->forceFill($attributes);
        $user->save();

        return $user->id;
    }

    public function findGenreIdBySlug(string $slug): ?int
    {
        return Genre::query()
            ->where('slug', $slug)
            ->first()
            ?->id;
    }

    public function createGenre(string $name): int
    {
        $genre = (new Genre)->forceFill(['name' => $name]);
        $genre->save();

        return $genre->id;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createNovel(array $attributes): int
    {
        $novel = (new Novel)->forceFill($attributes);
        $novel->save();

        return $novel->id;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array{id: int, path: string}
     */
    public function createChapter(array $attributes, string $parentPath): array
    {
        $chapter = (new Chapter)->forceFill([...$attributes, 'path' => $parentPath]);
        $chapter->save();

        $path = "{$parentPath}{$chapter->id}/";
        Chapter::query()->whereKey($chapter->id)->toBase()->update(['path' => $path]);

        return ['id' => $chapter->id, 'path' => $path];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createLike(array $attributes): void
    {
        (new Like)->forceFill($attributes)->save();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createFollow(array $attributes): void
    {
        (new Follow)->forceFill($attributes)->save();
    }

    /**
     * @return EloquentCollection<int, Novel>
     */
    public function novels(): EloquentCollection
    {
        return Novel::query()
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array<int, int>
     */
    public function lastChapterIdsOfMainBranch(): array
    {
        $novels = Novel::query()
            ->whereNotNull('main_branch_last_chapter_id')
            ->get(['id', 'main_branch_last_chapter_id']);

        $lastChapterIds = [];

        foreach ($novels as $novel) {
            if ($novel->main_branch_last_chapter_id === null) {
                continue;
            }

            $lastChapterIds[$novel->id] = $novel->main_branch_last_chapter_id;
        }

        return $lastChapterIds;
    }

    public function updateCounters(): void
    {
        $chapterMorph = (new Chapter)->getMorphClass();

        $chapterLikes = Like::query()
            ->where('likeable_type', $chapterMorph);

        $publishedContinuations = Chapter::query()
            ->where('status', Chapter::STATUS_PUBLISHED)
            ->whereNotNull('parent_id');

        $publishedChapters = Chapter::query()
            ->where('status', Chapter::STATUS_PUBLISHED);

        $this->writeTotals(Chapter::class, 'like_count', $this->totals($chapterLikes, 'likeable_id'));
        $this->writeTotals(Chapter::class, 'continuations_count', $this->totals($publishedContinuations, 'parent_id'));
        $this->writeTotals(Novel::class, 'chapter_count', $this->totals($publishedChapters, 'novel_id'));
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $rows
     * @param  literal-string  $groupColumn
     * @return Collection<int, int>
     */
    private function totals(Builder $rows, string $groupColumn): Collection
    {
        return $rows
            ->toBase()
            ->selectRaw("{$groupColumn} as owner_id, count(*) as total")
            ->groupBy($groupColumn)
            ->get()
            ->mapWithKeys(fn (stdClass $row): array => [
                AggregateHelper::toInteger($row->owner_id ?? null) => AggregateHelper::toInteger($row->total ?? null),
            ]);
    }

    /**
     * @param  class-string<Model>  $model
     * @param  Collection<int, int>  $totalsById
     */
    private function writeTotals(string $model, string $column, Collection $totalsById): void
    {
        $idsByTotal = $totalsById->mapToGroups(fn (int $total, int $id): array => [$total => $id]);

        foreach ($idsByTotal as $total => $ids) {
            $model::query()
                ->whereKey($ids->all())
                ->toBase()
                ->update([$column => $total]);
        }
    }
}
