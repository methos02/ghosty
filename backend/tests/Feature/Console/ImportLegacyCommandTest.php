<?php

namespace Tests\Feature\Console;

use App\Models\Chapter;
use App\Models\Comment;
use App\Models\Follow;
use App\Models\Genre;
use App\Models\Like;
use App\Models\Novel;
use App\Models\User;
use App\Repositories\LegacyRepository;
use Illuminate\Console\Command;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ImportLegacyCommandTest extends TestCase
{
    private const ACCEPTED = 1;

    private const IN_VOTE = 0;

    private const REJECTED = -1;

    private const DRAFT = 2;

    private const CHAPTER = 1;

    private const COVER = 2;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.connections.'.LegacyRepository::CONNECTION, ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '']);
        DB::purge(LegacyRepository::CONNECTION);
        $this->createLegacySchema();

        Genre::factory()->create(['name' => 'Horreur']);
        $this->legacyRow('t_genre', ['gen_id' => 2, 'gen_genre' => 'Horreur']);
    }

    private function createLegacySchema(): void
    {
        $schema = Schema::connection(LegacyRepository::CONNECTION);

        $schema->create('t_user', function (Blueprint $table): void {
            $table->integer('use_id');
            $table->string('use_pseudo');
            $table->string('use_mail');
            $table->string('use_mdp');
            $table->integer('use_droit');
            $table->integer('use_notif');
            $table->integer('use_supplogiq');
        });

        $schema->create('t_genre', function (Blueprint $table): void {
            $table->integer('gen_id');
            $table->string('gen_genre');
        });

        $schema->create('t_roman', function (Blueprint $table): void {
            $table->integer('rom_id');
            $table->string('rom_titre');
            $table->integer('rom_id_auteur');
            $table->integer('rom_id_genre');
            $table->integer('rom_statut');
            $table->date('rom_date_publi');
        });

        $schema->create('t_oeuvre', function (Blueprint $table): void {
            $table->integer('oeu_ID');
            $table->integer('oeu_ID_roman');
            $table->integer('oeu_ID_auteur');
            $table->string('oeu_titre')->nullable();
            $table->text('oeu_contenu');
            $table->string('oeu_resume')->nullable();
            $table->integer('oeu_order');
            $table->integer('oeu_statut');
            $table->integer('oeu_type');
            $table->date('oeu_date_publi');
        });

        $schema->create('t_vote', function (Blueprint $table): void {
            $table->integer('vot_id');
            $table->integer('vot_id_user');
            $table->integer('vot_id_oeuvre');
            $table->integer('vot_vote');
            $table->integer('vot_type');
            $table->timestamp('vot_date')->nullable();
        });

        $schema->create('t_commentaire', function (Blueprint $table): void {
            $table->integer('com_id');
            $table->integer('com_id_posteur');
            $table->integer('com_id_oeuvre');
            $table->text('com_commentaire');
            $table->dateTime('com_date');
            $table->integer('com_id_parent')->nullable();
            $table->integer('com_id_reponse')->default(0);
        });

        $schema->create('t_favoris', function (Blueprint $table): void {
            $table->integer('fav_id');
            $table->integer('fav_id_user');
            $table->integer('fav_id_roman');
            $table->integer('fav_statut');
            $table->timestamp('fav_date');
        });
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function legacyRow(string $table, array $row): void
    {
        DB::connection(LegacyRepository::CONNECTION)
            ->table($table)
            ->insert($row);
    }

    private function legacyUser(int $id, string $pseudo, int $level = 1, int $deleted = 0): void
    {
        $this->legacyRow('t_user', [
            'use_id' => $id,
            'use_pseudo' => $pseudo,
            'use_mail' => "{$pseudo}@example.com",
            'use_mdp' => sha1("secret-{$id}"),
            'use_droit' => $level,
            'use_notif' => 1,
            'use_supplogiq' => $deleted,
        ]);
    }

    private function legacyWriter(int $id, string $pseudo, int $level = 1, int $deleted = 0): void
    {
        $this->legacyUser($id, $pseudo, $level, $deleted);
        $this->legacyNovel($id * 100, $id);
        $this->legacyChapter($id * 1000, $id * 100, $id, 1, self::ACCEPTED);
    }

    private function legacyNovel(int $id, int $authorId, int $status = 2, ?string $title = null): void
    {
        $this->legacyRow('t_roman', [
            'rom_id' => $id,
            'rom_titre' => $title ?? "Roman {$id}",
            'rom_id_auteur' => $authorId,
            'rom_id_genre' => 2,
            'rom_statut' => $status,
            'rom_date_publi' => '2016-03-01',
        ]);
    }

    private function legacyChapter(int $id, int $novelId, int $authorId, int $order, int $status, int $type = self::CHAPTER): void
    {
        $this->legacyRow('t_oeuvre', [
            'oeu_ID' => $id,
            'oeu_ID_roman' => $novelId,
            'oeu_ID_auteur' => $authorId,
            'oeu_titre' => "Chapitre legacy {$id}",
            'oeu_contenu' => "<p>Texte {$id}</p>",
            'oeu_resume' => null,
            'oeu_order' => $order,
            'oeu_statut' => $status,
            'oeu_type' => $type,
            'oeu_date_publi' => '2016-03-0'.$order,
        ]);
    }

    private function legacyVote(int $id, int $userId, int $chapterId, int $vote = 1, int $type = self::CHAPTER): void
    {
        $this->legacyRow('t_vote', [
            'vot_id' => $id,
            'vot_id_user' => $userId,
            'vot_id_oeuvre' => $chapterId,
            'vot_vote' => $vote,
            'vot_type' => $type,
            'vot_date' => '2016-03-10 10:00:00',
        ]);
    }

    private function legacyComment(int $id, int $authorId, int $chapterId, int $parentId = 0, int $answeredId = 0): void
    {
        $this->legacyRow('t_commentaire', [
            'com_id' => $id,
            'com_id_posteur' => $authorId,
            'com_id_oeuvre' => $chapterId,
            'com_commentaire' => "Commentaire {$id}",
            'com_date' => '2016-03-11 10:00:00',
            'com_id_parent' => $parentId,
            'com_id_reponse' => $answeredId,
        ]);
    }

    private function importedUser(string $username): User
    {
        return User::query()->where('username', $username)->firstOrFail();
    }

    private function importedNovel(int $legacyId): Novel
    {
        return Novel::query()->where('title', "Roman {$legacyId}")->firstOrFail();
    }

    private function importedChapter(int $legacyId): Chapter
    {
        return Chapter::query()->where('title', "Chapitre legacy {$legacyId}")->firstOrFail();
    }

    private function wasImported(int $legacyChapterId): bool
    {
        return Chapter::query()->where('title', "Chapitre legacy {$legacyChapterId}")->exists();
    }

    private function seedNovelWithAlternatives(): void
    {
        $this->legacyUser(1, 'auteur');
        $this->legacyUser(2, 'rival');
        $this->legacyWriter(3, 'plume');
        $this->legacyNovel(10, 1);
        $this->legacyChapter(100, 10, 1, 1, self::ACCEPTED);
        $this->legacyChapter(200, 10, 1, 2, self::ACCEPTED);
        $this->legacyChapter(201, 10, 2, 2, self::REJECTED);
        $this->legacyChapter(300, 10, 2, 3, self::IN_VOTE);
    }

    #[Test]
    public function refuses_a_target_database_that_already_has_users(): void
    {
        User::factory()->create();

        $this->assertSame(Command::FAILURE, Artisan::call('ghosty:import-legacy'));
        $this->assertSame(1, User::query()->count());
    }

    #[Test]
    public function imports_the_members_with_their_roles_and_legacy_password(): void
    {
        $this->legacyUser(1, 'auteur');
        $this->legacyUser(4, 'modo', 3);
        $this->legacyWriter(5, 'nouveau', 0);
        $this->legacyNovel(10, 1);
        $this->legacyChapter(100, 10, 1, 1, self::ACCEPTED);

        $this->assertSame(Command::SUCCESS, Artisan::call('ghosty:import-legacy'));

        $author = $this->importedUser('auteur');
        $this->assertSame('auteur', $author->username);
        $this->assertSame([User::ROLE_READER, User::ROLE_AUTHOR], $author->roles);
        $this->assertSame(sha1('secret-1'), $author->legacy_password);
        $this->assertNotNull($author->email_verified_at);
        $this->assertSame([User::ROLE_READER, User::ROLE_MODERATOR], $this->importedUser('modo')->roles);
        $this->assertNull($this->importedUser('nouveau')->email_verified_at);
    }

    #[Test]
    public function leaves_out_the_members_who_never_wrote(): void
    {
        $this->seedNovelWithAlternatives();
        $this->legacyUser(7, 'lecteur');
        $this->legacyVote(1, 7, 200);

        Artisan::call('ghosty:import-legacy');

        $this->assertFalse(User::query()->where('username', 'lecteur')->exists());
        $this->assertSame(0, Like::query()->count());
        $this->assertStringContainsString('1 comptes sans roman ni chapitre', Artisan::output());
    }

    #[Test]
    public function keeps_an_admin_who_never_wrote(): void
    {
        $this->legacyUser(8, 'admin', 4);

        Artisan::call('ghosty:import-legacy');

        $this->assertContains(User::ROLE_ADMIN, $this->importedUser('admin')->roles);
    }

    #[Test]
    public function leaves_out_an_excluded_novel_with_its_chapters_and_its_only_author(): void
    {
        $this->seedNovelWithAlternatives();
        $this->legacyUser(9, 'bacle');
        $this->legacyNovel(90, 9, 2, 'Celui qu’il me faut');
        $this->legacyChapter(900, 90, 9, 1, self::ACCEPTED);

        Artisan::call('ghosty:import-legacy');

        $this->assertFalse(Novel::query()->where('title', 'Celui qu’il me faut')->exists());
        $this->assertFalse($this->wasImported(900));
        $this->assertFalse(User::query()->where('username', 'bacle')->exists());
        $this->assertStringContainsString('Roman 90', Artisan::output());
    }

    #[Test]
    public function anonymizes_a_deleted_member(): void
    {
        $this->legacyWriter(6, 'parti', 1, 1);

        Artisan::call('ghosty:import-legacy');

        $deleted = User::query()->sole();
        $this->assertTrue($deleted->isDeleted());
        $this->assertSame(User::DELETED_PREFIX.$deleted->slug, $deleted->username);
        $this->assertNull($deleted->legacy_password);
    }

    #[Test]
    public function renames_a_username_already_taken_regardless_of_case(): void
    {
        $this->legacyWriter(1, 'Plume');
        $this->legacyRow('t_user', ['use_id' => 2, 'use_pseudo' => 'plume', 'use_mail' => 'autre@example.com', 'use_mdp' => 'x', 'use_droit' => 1, 'use_notif' => 1, 'use_supplogiq' => 0]);
        $this->legacyNovel(200, 2);
        $this->legacyChapter(2000, 200, 2, 1, self::ACCEPTED);

        Artisan::call('ghosty:import-legacy');

        $this->assertTrue(User::query()->where('username', 'plume-2')->exists());
        $this->assertStringContainsString('plume-2', Artisan::output());
    }

    #[Test]
    public function numbers_the_imported_rows_afresh_whatever_their_old_ids(): void
    {
        $this->legacyWriter(46, 'methos');

        Artisan::call('ghosty:import-legacy');

        $this->assertSame(1, $this->importedUser('methos')->id);
        $this->assertSame(1, $this->importedNovel(4600)->id);
        $this->assertSame(1, $this->importedChapter(46000)->id);
        $this->assertSame('/1/', $this->importedChapter(46000)->path);
    }

    #[Test]
    public function turns_the_other_proposals_into_alternative_branches(): void
    {
        $this->seedNovelWithAlternatives();

        Artisan::call('ghosty:import-legacy');

        $root = $this->importedChapter(100);
        $second = $this->importedChapter(200);
        $third = $this->importedChapter(300);
        $this->assertNull($root->parent_id);
        $this->assertSame($root->id, $second->parent_id);
        $this->assertSame($root->id, $this->importedChapter(201)->parent_id);
        $this->assertSame("/{$root->id}/{$second->id}/{$third->id}/", $third->path);
        $this->assertSame(Chapter::STATUS_PUBLISHED, $this->importedChapter(201)->status);
        $this->assertSame('Texte 201', $this->importedChapter(201)->content);
        $this->assertSame(2, $this->importedChapter(100)->continuations_count);
        $this->assertSame(4, $this->importedNovel(10)->chapter_count);
    }

    #[Test]
    public function imports_a_draft_proposal_as_a_draft(): void
    {
        $this->seedNovelWithAlternatives();
        $this->legacyChapter(301, 10, 2, 3, self::DRAFT);

        Artisan::call('ghosty:import-legacy');

        $draft = $this->importedChapter(301);
        $this->assertSame(Chapter::STATUS_DRAFT, $draft->status);
        $this->assertNull($draft->published_at);
        $this->assertSame($this->importedChapter(200)->id, $draft->parent_id);
    }

    #[Test]
    public function reports_a_proposal_competing_with_the_root(): void
    {
        $this->seedNovelWithAlternatives();
        $this->legacyChapter(101, 10, 2, 1, self::REJECTED);

        Artisan::call('ghosty:import-legacy');

        $this->assertFalse($this->wasImported(101));
        $this->assertStringContainsString('Chapitre 101', Artisan::output());
    }

    #[Test]
    public function leaves_out_a_rejected_novel_and_the_covers(): void
    {
        $this->legacyUser(1, 'auteur');
        $this->legacyNovel(10, 1, -1);
        $this->legacyNovel(11, 1);
        $this->legacyChapter(110, 11, 1, 1, self::ACCEPTED);
        $this->legacyChapter(111, 11, 1, 1, self::ACCEPTED, self::COVER);

        Artisan::call('ghosty:import-legacy');

        $this->assertSame(['Roman 11'], Novel::query()->pluck('title')->all());
        $this->assertSame(['Chapitre legacy 110'], Chapter::query()->pluck('title')->all());
    }

    #[Test]
    public function keeps_the_accepted_chapters_as_the_main_branch_when_nothing_is_liked(): void
    {
        $this->seedNovelWithAlternatives();

        Artisan::call('ghosty:import-legacy');

        $this->assertSame($this->importedChapter(200)->id, $this->importedNovel(10)->main_branch_last_chapter_id);
    }

    #[Test]
    public function a_strictly_more_liked_alternative_becomes_the_main_branch(): void
    {
        $this->seedNovelWithAlternatives();
        $this->legacyWriter(4, 'second');
        $this->legacyVote(1, 3, 201);
        $this->legacyVote(2, 4, 201);
        $this->legacyVote(3, 3, 200);

        Artisan::call('ghosty:import-legacy');

        $this->assertSame($this->importedChapter(201)->id, $this->importedNovel(10)->main_branch_last_chapter_id);
        $this->assertSame(2, $this->importedChapter(201)->branch_like_count);
    }

    #[Test]
    public function imports_only_the_upvotes_of_other_members_once(): void
    {
        $this->seedNovelWithAlternatives();
        $this->legacyVote(1, 3, 200);
        $this->legacyVote(2, 3, 200);
        $this->legacyVote(3, 2, 200, -1);
        $this->legacyVote(4, 2, 200, 0);
        $this->legacyVote(5, 1, 200);

        Artisan::call('ghosty:import-legacy');

        $this->assertSame([$this->importedUser('plume')->id], Like::query()->pluck('user_id')->all());
        $this->assertSame(1, $this->importedChapter(200)->like_count);
    }

    #[Test]
    public function leaves_the_comments_behind(): void
    {
        $this->seedNovelWithAlternatives();
        $this->legacyComment(1, 3, 200);

        Artisan::call('ghosty:import-legacy');

        $this->assertSame(0, Comment::query()->count());
        $this->assertSame(0, $this->importedChapter(200)->comment_count);
    }

    #[Test]
    public function turns_an_active_favorite_into_a_follow_of_the_main_branch(): void
    {
        $this->seedNovelWithAlternatives();
        $this->legacyRow('t_favoris', ['fav_id' => 1, 'fav_id_user' => 3, 'fav_id_roman' => 10, 'fav_statut' => 1, 'fav_date' => '2016-03-12 10:00:00']);
        $this->legacyRow('t_favoris', ['fav_id' => 2, 'fav_id_user' => 2, 'fav_id_roman' => 10, 'fav_statut' => 0, 'fav_date' => '2016-03-12 10:00:00']);

        Artisan::call('ghosty:import-legacy');

        $follow = Follow::query()->sole();
        $this->assertSame($this->importedUser('plume')->id, $follow->user_id);
        $this->assertSame($this->importedChapter(200)->id, $follow->chapter_id);
    }
}
