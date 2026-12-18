<?php

declare(strict_types=1);

namespace App\Services\Matching;

use App\Models\Item;
use App\Services\Matching\Semantic\SemanticText;
use App\Services\Matching\Semantic\VectorSpace;

/**
 * The third strategy (bonus): compares the MEANING of two reports, not only their words.
 *
 * 1. SemanticText turns each report into terms that stand for meanings: synonyms become one
 *    concept ("mobile" = "smartphone" = "هاتف" -> phone), plurals are removed, colours are
 *    recognised, and each concept also counts a little for its broader group (electronics).
 * 2. VectorSpace weighs the terms with TF-IDF (learned from the reports being compared) and
 *    measures the cosine similarity between the two vectors (0 to 1).
 * 3. If both reports name a colour and none is the same, the similarity is cut, because a
 *    black phone and a white phone are most likely two different phones.
 *
 * Score (0 to 1) = 0.65 x meaning + 0.15 x same category + 0.10 x same location + 0.10 x close dates
 *
 * It needs no internet and no API key: everything runs in PHP on the reports in the database.
 * Like the keyword strategy it looks in every category, because students often choose
 * different categories for the same object.
 */
final class SemanticMatching implements MatchingStrategy
{
    use MatchingHelpers;

    /** How much of the similarity is kept when the two reports name different colours */
    public const COLOUR_CLASH_FACTOR = 0.6;

    public function __construct(
        private Item $items,
        private int $maxDays = 14,
        private float $minSimilarity = 0.2,
        private float $minScore = 0.4
    ) {
    }

    public function name(): string
    {
        return 'semantic';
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
        if ($candidates === []) {
            return [];
        }

        // Report 0 is the item itself, the others are the candidates in the same order
        $mine      = SemanticText::terms((string) $item['title'], (string) $item['description']);
        $documents = [$mine];
        foreach ($candidates as $candidate) {
            $theirs = SemanticText::terms((string) $candidate['title'], (string) $candidate['description']);
            $documents[] = VectorSpace::alignTypos($mine, $theirs);
        }
        $vectors = VectorSpace::tfIdf($documents);

        $matches = [];
        foreach ($candidates as $index => $candidate) {
            $theirs     = $vectors[$index + 1];
            $similarity = self::similarity($vectors[0], $theirs);
            if ($similarity < $this->minSimilarity) {
                continue;
            }

            $days         = self::daysApart((string) $item['item_date'], (string) $candidate['item_date']);
            $closeness    = 1 - $days / ($this->maxDays + 1);
            $sameCategory = (int) $candidate['category_id'] === (int) $item['category_id'];
            $sameLocation = (int) $candidate['location_id'] === (int) $item['location_id'];

            $score = 0.65 * $similarity + ($sameCategory ? 0.15 : 0) + ($sameLocation ? 0.10 : 0) + 0.10 * $closeness;
            if ($score < $this->minScore) {
                continue;
            }

            $candidate['match_score']  = round($score, 2);
            $candidate['days_apart']   = $days;
            $candidate['match_reason'] = self::reason($vectors[0], $theirs);
            $matches[] = $candidate;
        }

        usort($matches, fn (array $a, array $b): int =>
            [$b['match_score'], $a['days_apart'], $a['id']] <=> [$a['match_score'], $b['days_apart'], $b['id']]);

        return array_slice($matches, 0, $limit);
    }

    public function describe(array $item): string
    {
        return 'Found automatically by meaning: ' . self::otherType((string) $item['type'])
            . " items within {$this->maxDays} days that describe the same kind of object"
            . ' (synonyms, English or Arabic, small typing mistakes). Best matches first.';
    }

    /**
     * Cosine similarity of two report vectors, cut when their colours clash.
     *
     * @param array<string, float> $a
     * @param array<string, float> $b
     */
    public static function similarity(array $a, array $b): float
    {
        $similarity = VectorSpace::cosine($a, $b);

        return self::coloursClash($a, $b) ? $similarity * self::COLOUR_CLASH_FACTOR : $similarity;
    }

    /**
     * Both reports name a colour, and they share none.
     *
     * @param array<string, float> $a
     * @param array<string, float> $b
     */
    public static function coloursClash(array $a, array $b): bool
    {
        $coloursA = array_filter(array_keys($a), fn (string $term): bool => SemanticText::isColour($term));
        $coloursB = array_filter(array_keys($b), fn (string $term): bool => SemanticText::isColour($term));

        return $coloursA !== [] && $coloursB !== [] && array_intersect($coloursA, $coloursB) === [];
    }

    /**
     * A short explanation for the item page, e.g. "Similar meaning: phone, black, samsung".
     *
     * @param array<string, float> $a
     * @param array<string, float> $b
     */
    private static function reason(array $a, array $b): string
    {
        $shared = VectorSpace::sharedTerms($a, $b);
        $main   = array_values(array_filter($shared, fn (string $term): bool => !SemanticText::isBroader($term)));
        $terms  = array_slice($main !== [] ? $main : $shared, 0, 3);

        return 'Similar meaning: ' . implode(', ', array_map(SemanticText::label(...), $terms));
    }
}
