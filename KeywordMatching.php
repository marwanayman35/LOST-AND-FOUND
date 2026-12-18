<?php

declare(strict_types=1);

namespace App\Services\Matching;

use App\Models\Item;

/**
 * A second strategy: compares the WORDS of the title and description.
 *
 * It also finds matches in another category (e.g. "earbuds" reported under Electronics
 * by one student and under Accessories by another), over a longer time window.
 *
 * Score (0 to 1) = 0.6 x word similarity + 0.3 x same category + 0.1 x same location
 * Word similarity = shared words / words of the shorter text (common words are ignored).
 */
final class KeywordMatching implements MatchingStrategy
{
    use MatchingHelpers;

    /** Words that appear in almost every report, so they say nothing about the item (also used by SemanticText) */
    public const STOP_WORDS = [
        'the', 'and', 'for', 'with', 'from', 'this', 'that', 'was', 'were', 'are', 'has', 'have', 'had',
        'but', 'not', 'you', 'your', 'our', 'his', 'her', 'its', 'they', 'them', 'there', 'here', 'into',
        'near', 'next', 'some', 'any', 'all', 'one', 'two', 'get', 'got', 'can', 'please', 'contact',
        'lost', 'found', 'left', 'item', 'items', 'back', 'tell', 'describe', 'while', 'when', 'after',
    ];

    public function __construct(
        private Item $items,
        private int $maxDays = 14,
        private float $minScore = 0.35
    ) {
    }

    public function name(): string
    {
        return 'keywords';
    }

    public function findMatches(array $item, int $limit): array
    {
        [$from, $to] = self::dateWindow((string) $item['item_date'], $this->maxDays);

        $candidates = $this->items->matchCandidates(
            self::otherType((string) $item['type']),
            $from,
            $to,
            null,
            (int) $item['id']
        );

        $itemWords = self::words($item['title'] . ' ' . $item['description']);
        $matches = [];

        foreach ($candidates as $candidate) {
            $theirWords   = self::words($candidate['title'] . ' ' . $candidate['description']);
            $similarity   = self::similarity($itemWords, $theirWords);
            $sameCategory = (int) $candidate['category_id'] === (int) $item['category_id'];
            $sameLocation = (int) $candidate['location_id'] === (int) $item['location_id'];

            $score = 0.6 * $similarity + ($sameCategory ? 0.3 : 0) + ($sameLocation ? 0.1 : 0);
            if ($score < $this->minScore) {
                continue;
            }

            $candidate['match_score'] = round($score, 2);
            $candidate['days_apart']  = self::daysApart((string) $item['item_date'], (string) $candidate['item_date']);
            $matches[] = $candidate;
        }

        usort($matches, fn (array $a, array $b): int =>
            [$b['match_score'], $a['days_apart'], $a['id']] <=> [$a['match_score'], $b['days_apart'], $b['id']]);

        return array_slice($matches, 0, $limit);
    }

    public function describe(array $item): string
    {
        return 'Found automatically: ' . self::otherType((string) $item['type'])
            . " items within {$this->maxDays} days whose description uses the same words. Best matches first.";
    }

    /**
     * The meaningful words of a text: lower case, letters and numbers only (Arabic too),
     * at least 3 characters, without common words.
     *
     * @return list<string>
     */
    public static function words(string $text): array
    {
        $parts = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_filter($parts, fn (string $word): bool =>
            mb_strlen($word) >= 3 && !in_array($word, self::STOP_WORDS, true));

        return array_values(array_unique($words));
    }

    /**
     * Shared words divided by the number of words in the shorter text (0 = nothing shared, 1 = all shared).
     *
     * @param list<string> $a
     * @param list<string> $b
     */
    public static function similarity(array $a, array $b): float
    {
        $shorter = min(count($a), count($b));
        if ($shorter === 0) {
            return 0.0;
        }

        return count(array_intersect($a, $b)) / $shorter;
    }
}
