<?php

namespace App\Repositories;

use App\DTO\ReportFilterDTO;
use App\Enums\ReportResolution;
use App\Enums\ReportStatus;
use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Contracts\Reportable;
use App\Models\NovelCover;
use App\Models\Report;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ReportRepository
{
    public function exists(int $reporterId, Reportable $reportable): bool
    {
        return Report::query()
            ->where('reporter_id', $reporterId)
            ->where('reportable_type', $reportable->getMorphClass())
            ->where('reportable_id', $reportable->getKey())
            ->exists();
    }

    public function create(int $reporterId, Reportable $reportable, string $reason, ?string $description): Report
    {
        return Report::create([
            'reporter_id' => $reporterId,
            'reportable_type' => $reportable->getMorphClass(),
            'reportable_id' => $reportable->getKey(),
            'reason' => $reason,
            'description' => $description,
            'status' => ReportStatus::Pending,
        ]);
    }

    public function deleteAllOnReportable(Reportable $reportable): void
    {
        Report::query()
            ->where('reportable_type', $reportable->getMorphClass())
            ->where('reportable_id', $reportable->getKey())
            ->delete();
    }

    public function deleteAllOnChaptersOfNovel(int $novelId): void
    {
        Report::query()
            ->where('reportable_type', (new Chapter)->getMorphClass())
            ->whereIn(
                'reportable_id',
                Chapter::query()
                    ->select('id')
                    ->where('novel_id', $novelId)
            )
            ->delete();
    }

    /**
     * @see memory-bank/decisions/ADR-15-traitement-de-la-moderation.md
     *
     * @return LengthAwarePaginator<int, Report>
     */
    public function paginateReportedContents(ReportFilterDTO $filters, User $moderator, int $perPage): LengthAwarePaginator
    {
        $reportedContents = Report::query()
            ->select(['reportable_type', 'reportable_id'])
            ->selectRaw('count(*) as report_count')
            ->selectRaw('group_concat(distinct reason) as reasons')
            ->selectRaw('min(created_at) as first_reported_at')
            ->with('reportable')
            ->whereHasMorph(
                'reportable',
                [Chapter::class, Comment::class, NovelCover::class, User::class],
                fn (Builder $reportable, string $type) => $this->whereModeratableResponsible($reportable, $type, $moderator)
            )
            ->where('status', $filters->status ?? ReportStatus::Pending)
            ->when($filters->reason !== null, fn (Builder $query) => $query->where('reason', $filters->reason))
            ->groupBy('reportable_type', 'reportable_id')
            ->orderByRaw('min(created_at)')
            ->paginate($perPage);

        (new Collection($reportedContents->items()))->loadMorph('reportable', [
            Chapter::class => ['author', 'novel'],
            Comment::class => ['author', 'commentable'],
            NovelCover::class => ['author', 'novel'],
            User::class => [],
        ]);

        return $reportedContents;
    }

    /**
     * @param  Builder<Chapter|Comment|NovelCover|User>  $reportable
     */
    private function whereModeratableResponsible(Builder $reportable, string $type, User $moderator): void
    {
        if ($type === User::class) {
            $this->whereModeratableUser($reportable, $moderator);

            return;
        }

        $reportable->whereHas('author', fn (Builder $author) => $this->whereModeratableUser($author, $moderator));
    }

    /**
     * @see App\Models\User::canModerate()
     *
     * @param  Builder<Chapter|Comment|NovelCover|User>  $users
     */
    private function whereModeratableUser(Builder $users, User $moderator): void
    {
        $users->whereKeyNot($moderator->id);

        if ($moderator->isAdmin()) {
            return;
        }

        $users
            ->whereJsonDoesntContain('roles', User::ROLE_MODERATOR)
            ->whereJsonDoesntContain('roles', User::ROLE_ADMIN);
    }

    /**
     * @return Collection<int, Report>
     */
    public function listByReportable(Reportable $reportable): Collection
    {
        return Report::query()
            ->with('reporter')
            ->where('reportable_type', $reportable->getMorphClass())
            ->where('reportable_id', $reportable->getKey())
            ->orderBy('status')
            ->latest()
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return Collection<int, Report>
     */
    public function listPending(Reportable $reportable): Collection
    {
        return Report::query()
            ->with('reporter')
            ->pending()
            ->where('reportable_type', $reportable->getMorphClass())
            ->where('reportable_id', $reportable->getKey())
            ->oldest()
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, Report>  $reports
     */
    public function markProcessed(Collection $reports, int $moderatorId, ReportResolution $resolution): void
    {
        Report::query()
            ->whereKey($reports->modelKeys())
            ->update([
                'status' => ReportStatus::Processed,
                'moderator_id' => $moderatorId,
                'resolution' => $resolution,
                'processed_at' => now(),
            ]);
    }
}
