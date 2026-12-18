<?php

declare(strict_types=1);

namespace App\Services\Matching;

/**
 * Design pattern: STRATEGY
 *
 * A way to find possible matches for an item (lost <-> found).
 * Every strategy has the same methods, so ItemMatcher can use any of them
 * and new ones (e.g. AI / embedding-based matching) can be added without
 * changing the controllers or views.
 */
interface MatchingStrategy
{
    /** A short name, e.g. "rules" (used in config/app.php: matching.strategy). */
    public function name(): string;

    /**
     * Possible matches for one item, best first.
     * Each match is an item row with an extra "match_score" between 0 and 1.
     *
     * @param  array<string, mixed> $item
     * @return list<array<string, mixed>>
     */
    public function findMatches(array $item, int $limit): array;

    /**
     * One sentence for the item page that explains how the matches were found.
     *
     * @param array<string, mixed> $item
     */
    public function describe(array $item): string;
}
