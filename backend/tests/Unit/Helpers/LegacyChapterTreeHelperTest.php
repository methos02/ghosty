<?php

namespace Tests\Unit\Helpers;

use App\Helpers\LegacyChapterTreeHelper;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class LegacyChapterTreeHelperTest extends TestCase
{
    private const ACCEPTED = 1;

    private const IN_VOTE = 0;

    private const REJECTED = -1;

    private const DRAFT = 2;

    /**
     * @return array{id: int, order: int, status: int}
     */
    private function chapter(int $id, int $order, int $status): array
    {
        return ['id' => $id, 'order' => $order, 'status' => $status];
    }

    #[Test]
    public function chains_the_accepted_chapters_in_order_from_the_root(): void
    {
        $placements = LegacyChapterTreeHelper::placements([
            $this->chapter(30, 3, self::ACCEPTED),
            $this->chapter(10, 1, self::ACCEPTED),
            $this->chapter(20, 2, self::ACCEPTED),
        ]);

        $this->assertSame([
            10 => ['parent_id' => null, 'depth' => 0],
            20 => ['parent_id' => 10, 'depth' => 1],
            30 => ['parent_id' => 20, 'depth' => 2],
        ], $placements);
    }

    #[Test]
    public function places_the_other_proposals_under_the_accepted_chapter_before_their_position(): void
    {
        $placements = LegacyChapterTreeHelper::placements([
            $this->chapter(10, 1, self::ACCEPTED),
            $this->chapter(20, 2, self::ACCEPTED),
            $this->chapter(21, 2, self::REJECTED),
            $this->chapter(31, 3, self::IN_VOTE),
            $this->chapter(32, 3, self::DRAFT),
        ]);

        $this->assertSame(['parent_id' => 10, 'depth' => 1], $placements[21]);
        $this->assertSame(['parent_id' => 20, 'depth' => 2], $placements[31]);
        $this->assertSame(['parent_id' => 20, 'depth' => 2], $placements[32]);
    }

    #[Test]
    public function bridges_a_gap_in_the_positions(): void
    {
        $placements = LegacyChapterTreeHelper::placements([
            $this->chapter(10, 1, self::ACCEPTED),
            $this->chapter(40, 4, self::ACCEPTED),
            $this->chapter(41, 4, self::REJECTED),
        ]);

        $this->assertSame(10, $placements[40]['parent_id']);
        $this->assertSame(10, $placements[41]['parent_id']);
    }

    #[Test]
    public function keeps_the_oldest_accepted_chapter_when_two_share_a_position(): void
    {
        $placements = LegacyChapterTreeHelper::placements([
            $this->chapter(10, 1, self::ACCEPTED),
            $this->chapter(22, 2, self::ACCEPTED),
            $this->chapter(21, 2, self::ACCEPTED),
            $this->chapter(30, 3, self::ACCEPTED),
        ]);

        $this->assertSame(21, $placements[30]['parent_id']);
        $this->assertSame(10, $placements[22]['parent_id']);
    }

    #[Test]
    public function roots_a_novel_without_accepted_chapter_on_its_first_proposal(): void
    {
        $placements = LegacyChapterTreeHelper::placements([
            $this->chapter(12, 1, self::DRAFT),
            $this->chapter(11, 1, self::DRAFT),
            $this->chapter(20, 2, self::DRAFT),
        ]);

        $this->assertSame(['parent_id' => null, 'depth' => 0], $placements[11]);
        $this->assertSame(11, $placements[20]['parent_id']);
    }

    #[Test]
    public function leaves_out_a_proposal_competing_with_the_root(): void
    {
        $placements = LegacyChapterTreeHelper::placements([
            $this->chapter(10, 1, self::ACCEPTED),
            $this->chapter(11, 1, self::REJECTED),
        ]);

        $this->assertSame([10], array_keys($placements));
    }

    #[Test]
    public function returns_nothing_for_a_novel_without_chapter(): void
    {
        $this->assertSame([], LegacyChapterTreeHelper::placements([]));
    }

    #[Test]
    public function the_last_accepted_chapter_ends_the_trunk(): void
    {
        $lastAcceptedChapterId = LegacyChapterTreeHelper::lastAcceptedChapterId([
            $this->chapter(10, 1, self::ACCEPTED),
            $this->chapter(20, 2, self::ACCEPTED),
            $this->chapter(31, 3, self::IN_VOTE),
        ]);

        $this->assertSame(20, $lastAcceptedChapterId);
    }

    #[Test]
    public function a_novel_without_accepted_chapter_has_no_last_accepted_chapter(): void
    {
        $this->assertNull(LegacyChapterTreeHelper::lastAcceptedChapterId([$this->chapter(10, 1, self::DRAFT)]));
    }
}
