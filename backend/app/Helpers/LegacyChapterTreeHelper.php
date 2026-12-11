<?php

namespace App\Helpers;

/**
 * @see memory-bank/decisions/ADR-21-import-des-donnees-legacy.md
 */
final class LegacyChapterTreeHelper
{
    public const STATUS_ACCEPTED = 1;

    /**
     * @param  list<array{id: int, order: int, status: int}>  $chapters
     * @return array<int, array{parent_id: int|null, depth: int}>
     */
    public static function placements(array $chapters): array
    {
        $byPosition = self::sortedByPosition($chapters);

        if ($byPosition === []) {
            return [];
        }

        $trunk = self::trunk($byPosition);
        $placements = [];
        $parentPlacement = null;
        $parentId = null;

        foreach ($trunk as $trunkChapter) {
            $placements[$trunkChapter['id']] = self::placement($parentId, $parentPlacement);
            $parentPlacement = $placements[$trunkChapter['id']];
            $parentId = $trunkChapter['id'];
        }

        foreach ($byPosition as $chapter) {
            if (isset($placements[$chapter['id']])) {
                continue;
            }

            $parent = self::lastTrunkChapterBefore($trunk, $chapter['order']);

            if ($parent === null) {
                continue;
            }

            $placements[$chapter['id']] = self::placement($parent['id'], $placements[$parent['id']]);
        }

        return $placements;
    }

    /**
     * @param  list<array{id: int, order: int, status: int}>  $chapters
     */
    public static function lastAcceptedChapterId(array $chapters): ?int
    {
        $byPosition = self::sortedByPosition($chapters);

        if ($byPosition === []) {
            return null;
        }

        $trunk = self::trunk($byPosition);
        $lastOfTrunk = $trunk[array_key_last($trunk)];

        if ($lastOfTrunk['status'] !== self::STATUS_ACCEPTED) {
            return null;
        }

        return $lastOfTrunk['id'];
    }

    /**
     * @param  list<array{id: int, order: int, status: int}>  $chapters
     * @return list<array{id: int, order: int, status: int}>
     */
    private static function sortedByPosition(array $chapters): array
    {
        usort($chapters, fn (array $first, array $second): int => [$first['order'], $first['id']] <=> [$second['order'], $second['id']]);

        return $chapters;
    }

    /**
     * @param  non-empty-list<array{id: int, order: int, status: int}>  $byPosition
     * @return non-empty-list<array{id: int, order: int, status: int}>
     */
    private static function trunk(array $byPosition): array
    {
        $acceptedByOrder = [];

        foreach ($byPosition as $chapter) {
            if ($chapter['status'] !== self::STATUS_ACCEPTED || isset($acceptedByOrder[$chapter['order']])) {
                continue;
            }

            $acceptedByOrder[$chapter['order']] = $chapter;
        }

        if ($acceptedByOrder === []) {
            return [$byPosition[0]];
        }

        return array_values($acceptedByOrder);
    }

    /**
     * @param  non-empty-list<array{id: int, order: int, status: int}>  $trunk
     * @return array{id: int, order: int, status: int}|null
     */
    private static function lastTrunkChapterBefore(array $trunk, int $order): ?array
    {
        $parent = null;

        foreach ($trunk as $trunkChapter) {
            if ($trunkChapter['order'] >= $order) {
                break;
            }

            $parent = $trunkChapter;
        }

        return $parent;
    }

    /**
     * @param  array{parent_id: int|null, depth: int}|null  $parentPlacement
     * @return array{parent_id: int|null, depth: int}
     */
    private static function placement(?int $parentId, ?array $parentPlacement): array
    {
        if ($parentPlacement === null) {
            return ['parent_id' => null, 'depth' => 0];
        }

        return ['parent_id' => $parentId, 'depth' => $parentPlacement['depth'] + 1];
    }
}
