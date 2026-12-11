<?php

namespace App\Repositories;

use App\DTO\LegacyChapterDTO;
use App\DTO\LegacyFavoriteDTO;
use App\DTO\LegacyGenreDTO;
use App\DTO\LegacyNovelDTO;
use App\DTO\LegacyUpvoteDTO;
use App\DTO\LegacyUserDTO;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use stdClass;

/**
 * @see memory-bank/decisions/ADR-21-import-des-donnees-legacy.md
 */
class LegacyRepository
{
    public const CONNECTION = 'legacy';

    private const NOVEL_STATUS_REJECTED = -1;

    private const WORK_TYPE_CHAPTER = 1;

    private const VOTE_UP = 1;

    private const FAVORITE_ACTIVE = 1;

    /**
     * @return Collection<int, LegacyUserDTO>
     */
    public function users(): Collection
    {
        return $this->table('t_user')
            ->select(['use_id', 'use_pseudo', 'use_mail', 'use_mdp', 'use_droit', 'use_notif', 'use_supplogiq'])
            ->orderBy('use_id')
            ->get()
            ->map(fn (stdClass $row): LegacyUserDTO => LegacyUserDTO::fromRow($row));
    }

    /**
     * @return Collection<int, LegacyGenreDTO>
     */
    public function genres(): Collection
    {
        return $this->table('t_genre')
            ->select(['gen_id', 'gen_genre'])
            ->orderBy('gen_id')
            ->get()
            ->map(fn (stdClass $row): LegacyGenreDTO => LegacyGenreDTO::fromRow($row));
    }

    /**
     * @return Collection<int, LegacyNovelDTO>
     */
    public function novels(): Collection
    {
        return $this->table('t_roman')
            ->select(['rom_id', 'rom_titre', 'rom_id_auteur', 'rom_id_genre', 'rom_date_publi'])
            ->where('rom_statut', '!=', self::NOVEL_STATUS_REJECTED)
            ->orderBy('rom_id')
            ->get()
            ->map(fn (stdClass $row): LegacyNovelDTO => LegacyNovelDTO::fromRow($row));
    }

    /**
     * @return Collection<int, LegacyChapterDTO>
     */
    public function chapters(): Collection
    {
        return $this->table('t_oeuvre')
            ->select(['oeu_ID', 'oeu_ID_roman', 'oeu_ID_auteur', 'oeu_titre', 'oeu_contenu', 'oeu_resume', 'oeu_order', 'oeu_statut', 'oeu_date_publi'])
            ->where('oeu_type', self::WORK_TYPE_CHAPTER)
            ->orderBy('oeu_ID')
            ->get()
            ->map(fn (stdClass $row): LegacyChapterDTO => LegacyChapterDTO::fromRow($row));
    }

    /**
     * @return Collection<int, LegacyUpvoteDTO>
     */
    public function chapterUpvotes(): Collection
    {
        return $this->table('t_vote')
            ->select(['vot_id_user', 'vot_id_oeuvre', 'vot_date'])
            ->where('vot_type', self::WORK_TYPE_CHAPTER)
            ->where('vot_vote', self::VOTE_UP)
            ->orderBy('vot_id')
            ->get()
            ->map(fn (stdClass $row): LegacyUpvoteDTO => LegacyUpvoteDTO::fromRow($row));
    }

    /**
     * @return Collection<int, LegacyFavoriteDTO>
     */
    public function activeFavorites(): Collection
    {
        return $this->table('t_favoris')
            ->select(['fav_id_user', 'fav_id_roman', 'fav_date'])
            ->where('fav_statut', self::FAVORITE_ACTIVE)
            ->orderBy('fav_id')
            ->get()
            ->map(fn (stdClass $row): LegacyFavoriteDTO => LegacyFavoriteDTO::fromRow($row));
    }

    /**
     * @return list<string>
     */
    public function excludedNovelTitles(): array
    {
        /** @var list<string> $titles */
        $titles = File::json(database_path('legacy/excluded-novels.json'));

        return $titles;
    }

    private function table(string $table): Builder
    {
        return DB::connection(self::CONNECTION)->table($table);
    }
}
