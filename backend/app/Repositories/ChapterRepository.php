<?php

namespace App\Repositories;

use App\DTO\DraftFilterDTO;
use App\Helpers\ChapterChainHelper;
use App\Models\Chapter;
use App\Models\Novel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ChapterRepository
{
    /**
     * @return Collection<int, Chapter>
     */
    public function mainBranch(string $novelSlug, ?int $userId = null): Collection
    {
        $novelId = Novel::query()
            ->where('slug', $novelSlug)
            ->first(['id'])
            ?->id;

        if ($novelId === null) {
            return new Collection;
        }

        $lastChapter = $this->lastChapterOfMainBranch($novelId);

        if ($lastChapter === null) {
            return new Collection;
        }

        return $this->branchWithUnlikedContinuations($lastChapter, $userId);
    }

    /**
     * @see memory-bank/decisions/ADR-08-soutien-positif-et-continuite-automatique.md
     */
    public function lastChapterOfMainBranch(int $novelId): ?Chapter
    {
        return Chapter::query()
            ->published()
            ->where('novel_id', $novelId)
            ->whereIn(
                'id',
                Novel::query()
                    ->whereKey($novelId)
                    ->select('main_branch_last_chapter_id')
            )
            ->first();
    }

    public function lastChapterOfMostLikedBranch(int $novelId): ?Chapter
    {
        return Chapter::query()
            ->published()
            ->where('novel_id', $novelId)
            ->orderBranchByLike()
            ->first();
    }

    /**
     * @param  list<int>  $ids
     * @return Collection<int, Chapter>
     */
    public function findByIds(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        return Chapter::query()
            ->with(['novel', 'author'])
            ->whereIn('id', $ids)
            ->orderBy('depth')
            ->get();
    }

    /**
     * @return Collection<int, Chapter>
     */
    public function lastChaptersOfMostLikedBranches(string $novelSlug, int $limit): Collection
    {
        return Chapter::query()
            ->with('author')
            ->published()
            ->whereRelation('novel', 'slug', $novelSlug)
            ->where('continuations_count', 0)
            ->orderByDesc('branch_like_count')
            ->orderBy('published_at')
            ->limit($limit)
            ->get();
    }

    public function find(int $id, ?int $userId = null, bool $withoutRelations = false): Chapter
    {
        if ($withoutRelations) {
            return Chapter::findOrFail($id);
        }

        return Chapter::with(['author', 'novel'])
            ->withUserLike($userId)
            ->withUserReport($userId)
            ->withUserFollow($userId)
            ->findOrFail($id);
    }

    public function findInNovel(int $chapterId, string $novelSlug, ?int $userId = null): Chapter
    {
        return Chapter::with('author')
            ->withUserLike($userId)
            ->withUserReport($userId)
            ->withUserFollow($userId)
            ->whereKey($chapterId)
            ->whereRelation('novel', 'slug', $novelSlug)
            ->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Chapter
    {
        return Chapter::create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Chapter $chapter, array $attributes): Chapter
    {
        $chapter->update($attributes);

        return $chapter;
    }

    public function delete(Chapter $chapter): void
    {
        $chapter->delete();
    }

    public function deleteByNovel(int $novelId): void
    {
        Chapter::where('novel_id', $novelId)
            ->delete();
    }

    public function findParent(Chapter $chapter): ?Chapter
    {
        if ($chapter->parent_id === null) {
            return null;
        }

        return Chapter::find($chapter->parent_id);
    }

    /**
     * @return Collection<int, Chapter>
     */
    public function draftsByOwner(int $ownerId, DraftFilterDTO $draftFilterDTO): Collection
    {
        return Chapter::query()
            ->with('novel')
            ->drafts()
            ->byAuthor($ownerId)
            ->when(
                $draftFilterDTO->parentId !== null,
                fn (Builder $query) => $query->where('parent_id', $draftFilterDTO->parentId)
            )
            ->when($draftFilterDTO->isRoot === true, fn (Builder $query) => $query->whereNull('parent_id'))
            ->when($draftFilterDTO->isRoot === false, fn (Builder $query) => $query->whereNotNull('parent_id'))
            ->latest('updated_at')
            ->get();
    }

    /**
     * @see memory-bank/decisions/ADR-17-profils-et-signalement-utilisateur.md
     *
     * @return LengthAwarePaginator<int, Chapter>
     */
    public function paginateByAuthor(int $authorId, int $perPage): LengthAwarePaginator
    {
        return Chapter::query()
            ->with('novel.mainBranchLastChapter')
            ->published()
            ->byAuthor($authorId)
            ->latest('published_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * @see memory-bank/decisions/ADR-17-profils-et-signalement-utilisateur.md
     *
     * @return LengthAwarePaginator<int, Chapter>
     */
    public function paginateContinuedByAuthor(int $authorId, int $perPage): LengthAwarePaginator
    {
        return Chapter::query()
            ->with('novel.mainBranchLastChapter')
            ->published()
            ->hasChildren()
            ->byAuthor($authorId)
            ->orderByDesc('continuations_count')
            ->latest('published_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function incrementChildrenCount(Chapter $parent): void
    {
        $parent->increment('continuations_count');
    }

    /**
     * @see memory-bank/decisions/ADR-15-traitement-de-la-moderation.md
     */
    public function decrementChildrenCount(Chapter $parent): void
    {
        Chapter::query()
            ->whereKey($parent->id)
            ->where('continuations_count', '>', 0)
            ->decrement('continuations_count');
    }

    /**
     * @see memory-bank/decisions/ADR-12-suivi-de-branche-et-parcours-de-lecture.md
     */
    public function incrementReadCount(Chapter $chapter): void
    {
        Chapter::query()
            ->whereKey($chapter->id)
            ->toBase()
            ->increment('read_count');
    }

    public function updateBranchLikeCount(Chapter $chapter, Chapter $parent): void
    {
        $chapter->forceFill([
            'branch_like_count' => $parent->branch_like_count,
        ])->save();
    }

    /**
     * @return Collection<int, Chapter>
     */
    public function children(int $parentId, ?int $userId = null): Collection
    {
        return Chapter::query()
            ->with('author')
            ->withUserLike($userId)
            ->published()
            ->where('parent_id', $parentId)
            ->orderByDesc('like_count')
            ->orderBy('published_at')
            ->get();
    }

    /**
     * @return Collection<int, Chapter>
     */
    public function ancestors(Chapter $chapter, ?int $userId = null): Collection
    {
        $ancestorIds = $chapter->ancestorIds();

        if ($ancestorIds === []) {
            return new Collection;
        }

        return Chapter::query()
            ->with('author')
            ->withUserLike($userId)
            ->published()
            ->whereIn('id', $ancestorIds)
            ->orderBy('depth')
            ->get();
    }

    /**
     * @see memory-bank/decisions/ADR-08-soutien-positif-et-continuite-automatique.md
     *
     * @return Collection<int, Chapter>
     */
    public function branchToFollow(Chapter $currentChapter, ?int $userId = null): Collection
    {
        $chain = $this->branchWithUnlikedContinuations($this->lastChapterOfBranchToFollow($currentChapter), $userId);

        if ($chain->contains('id', $currentChapter->id)) {
            return $chain;
        }

        return new Collection([$currentChapter]);
    }

    private function lastChapterOfBranchToFollow(Chapter $currentChapter): Chapter
    {
        $lastChapterOfMainBranch = $this->lastChapterOfMainBranch($currentChapter->novel_id);

        if ($lastChapterOfMainBranch !== null && in_array($currentChapter->id, $lastChapterOfMainBranch->pathChapterIds(), true)) {
            return $lastChapterOfMainBranch;
        }

        $mostLikedDescendant = $this->mostLikedDescendant($currentChapter);

        if ($mostLikedDescendant === null || $mostLikedDescendant->branch_like_count <= $currentChapter->branch_like_count) {
            return $currentChapter;
        }

        return $mostLikedDescendant;
    }

    /**
     * @return Collection<int, Chapter>
     */
    private function branchWithUnlikedContinuations(Chapter $lastChapter, ?int $userId): Collection
    {
        $candidates = Chapter::query()
            ->with('author')
            ->withUserLike($userId)
            ->published()
            ->where('novel_id', $lastChapter->novel_id)
            ->where(fn (Builder $query) => $query
                ->whereIn('id', $lastChapter->pathChapterIds())
                ->orWhereLike('path', $lastChapter->path.'%'))
            ->orderBy('depth')
            ->orderBranchByLike()
            ->get();

        return ChapterChainHelper::fromRoot($candidates);
    }

    private function mostLikedDescendant(Chapter $chapter): ?Chapter
    {
        return Chapter::query()
            ->published()
            ->where('novel_id', $chapter->novel_id)
            ->whereLike('path', $chapter->path.'%')
            ->whereKeyNot($chapter->id)
            ->orderBranchByLike()
            ->first();
    }

    /**
     * @return Collection<int, Chapter>
     */
    public function branchFromRoot(Chapter $lastChapter, ?int $userId = null): Collection
    {
        return Chapter::query()
            ->with('author')
            ->withUserLike($userId)
            ->published()
            ->whereIn('id', $lastChapter->pathChapterIds())
            ->orderBy('depth')
            ->get();
    }

    /**
     * @param  Collection<int, Chapter>  $chapters
     * @return Collection<int, Chapter>
     */
    public function withChildren(string $novelSlug, Collection $chapters, ?int $userId = null): Collection
    {
        $parentIds = $chapters->pluck('id')->all();

        if ($parentIds === []) {
            return new Collection;
        }

        $children = $this->treeQuery($novelSlug, $userId)
            ->whereIn('parent_id', $parentIds)
            ->get();

        return $chapters->concat($children)
            ->unique('id')
            ->sortBy([['depth', 'asc'], ['branch_like_count', 'desc']])
            ->values();
    }

    /**
     * @return Builder<Chapter>
     */
    private function treeQuery(string $novelSlug, ?int $userId): Builder
    {
        return Chapter::query()
            ->with('author')
            ->withUserLike($userId)
            ->published()
            ->whereRelation('novel', 'slug', $novelSlug)
            ->orderBy('depth')
            ->orderByDesc('branch_like_count')
            ->orderBy('published_at');
    }
}
