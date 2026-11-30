<?php

namespace App\Policies;

use App\Models\Chapter;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ChapterPolicy
{
    public function view(?User $user, Chapter $chapter): Response
    {
        if ($chapter->isPublished()) {
            return Response::allow();
        }

        if ($user !== null && $user->id === $chapter->author_id) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    public function create(User $user, Chapter $parent): bool
    {
        if ($user->isWriteBanned()) {
            return false;
        }

        return $parent->isPublished();
    }

    /**
     * @see memory-bank/decisions/ADR-11-chapitre-publie-non-reecrivable.md
     */
    public function update(User $user, Chapter $chapter): bool
    {
        if (! $this->isOwnWork($user, $chapter)) {
            return false;
        }

        if ($chapter->isDraft()) {
            return true;
        }

        return $chapter->isPublished() && $chapter->isCorrectable();
    }

    public function publish(User $user, Chapter $chapter): bool
    {
        if (! $this->isOwnWork($user, $chapter) || ! $chapter->isDraft()) {
            return false;
        }

        return $chapter->isRoot() || $chapter->parent?->isPublished() === true;
    }

    /**
     * @see memory-bank/decisions/ADR-12-suivi-de-branche-et-parcours-de-lecture.md
     */
    public function follow(User $user, Chapter $chapter): bool
    {
        if ($user->isBanned()) {
            return false;
        }

        return $chapter->isPublished();
    }

    public function delete(User $user, Chapter $chapter): bool
    {
        return $this->isOwnWork($user, $chapter) && $chapter->isDraft();
    }

    /**
     * @see memory-bank/decisions/ADR-15-traitement-de-la-moderation.md
     */
    public function moderate(User $user, Chapter $chapter): bool
    {
        return $chapter->isPublished() && $user->canModerate($chapter->reportedUser());
    }

    /**
     * @see memory-bank/decisions/ADR-15-traitement-de-la-moderation.md
     */
    public function viewReports(User $user, Chapter $chapter): bool
    {
        return $user->canModerate($chapter->reportedUser());
    }

    /**
     * @see memory-bank/decisions/ADR-15-traitement-de-la-moderation.md
     */
    public function restore(User $user, Chapter $chapter): bool
    {
        if (! $chapter->isHidden() || ! $user->canModerate($chapter->reportedUser())) {
            return false;
        }

        return $chapter->isRoot() || $chapter->parent?->isPublished() === true;
    }

    private function isOwnWork(User $user, Chapter $chapter): bool
    {
        return ! $user->isWriteBanned() && $user->id === $chapter->author_id;
    }
}
