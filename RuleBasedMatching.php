<?php

declare(strict_types=1);

namespace App\Services\Matching;

use App\Models\Item;

/**
 * The matching rules from the SRS (the default strategy):
 *   - an item of the OTHER type (lost <-> found) that is verified,
 *   - in the SAME category,
 *   - with dates at most 7 days apart.
 * Items from the same location come first, then the closest dates.
 */
final class RuleBasedMatching implements MatchingStrategy
{
    use MatchingHelpers;

    public function __construct(private Item $items, private int $maxDays = 7)
    {
    }

    public function name(): string
    {
        return 'rules';
    }

    public function findMatches(array $item, int $limit): array
    {
        [$from, $to] = self::dateWindow((string) $item['item_date'], $this->maxDays);

        $candidates = $this->items->matchCandidates(
            self::otherType((string) $item['type']),
            $from,
            $to,
            (int) $item['category_id'],
            (int) $item['id']
        );

        foreach ($candidates as &$candidate) {
            $sameLocation = (int) $candidate['location_id'] === (int) $item['location_id'];
            $days = self::daysApart((string) $item['item_date'], (string) $candidate['item_date']);

            // Same location is worth most; closer dates are worth a little more
            $closeness = 1 - $days / ($this->maxDays + 1);
            $candidate['match_score'] = round(($sameLocation ? 0.6 : 0.2) + 0.4 * $closeness, 2);
            $candidate['days_apart']  = $days;
        }
        unset($candidate);

        usort($candidates, fn (array $a, array $b): int =>
            [$b['match_score'], $a['days_apart'], $a['id']] <=> [$a['match_score'], $b['days_apart'], $b['id']]);

        return array_slice($candidates, 0, $limit);
    }

    public function describe(array $item): string
    {
        return 'Found automatically: ' . self::otherType((string) $item['type'])
            . " items in the same category, within {$this->maxDays} days. Same location first.";
    }
}
