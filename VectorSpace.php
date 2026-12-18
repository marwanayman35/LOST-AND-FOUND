<?php

declare(strict_types=1);

namespace App\Services\Matching\Semantic;

/**
 * The vector space model used by the semantic matching strategy.
 *
 * Each report becomes a vector: one number per term. The number is
 *   TF-IDF = how much the report uses the term x how rare the term is among the reports compared.
 * The IDF part is learned from the reports themselves, so a word every report uses
 * ("phone" when all candidates are phones) counts less than a word only two reports share
 * ("cat" on the lock screen photo). Two reports are compared by the cosine of the angle
 * between their vectors: 1 = the same meaning, 0 = nothing in common.
 */
final class VectorSpace
{
    /**
     * @param  list<array<string, float>> $documents term => frequency, one array per report
     * @return list<array<string, float>> term => TF-IDF weight, in the same order
     */
    public static function tfIdf(array $documents): array
    {
        $count = count($documents);
        $documentFrequency = [];
        foreach ($documents as $terms) {
            foreach (array_keys($terms) as $term) {
                $documentFrequency[$term] = ($documentFrequency[$term] ?? 0) + 1;
            }
        }

        $vectors = [];
        foreach ($documents as $terms) {
            $vector = [];
            foreach ($terms as $term => $frequency) {
                // Smoothed IDF: never zero, so a term all reports share still counts a little
                $idf = log((1 + $count) / (1 + $documentFrequency[$term])) + 1;
                $vector[$term] = $frequency * $idf;
            }
            $vectors[] = $vector;
        }

        return $vectors;
    }

    /**
     * @param array<string, float> $a
     * @param array<string, float> $b
     */
    public static function cosine(array $a, array $b): float
    {
        $dot = 0.0;
        foreach ($a as $term => $weight) {
            if (isset($b[$term])) {
                $dot += $weight * $b[$term];
            }
        }

        $lengths = self::length($a) * self::length($b);

        return $lengths > 0 ? min(1.0, $dot / $lengths) : 0.0;
    }

    /**
     * The terms two vectors share, the ones that add most to their similarity first.
     *
     * @param  array<string, float> $a
     * @param  array<string, float> $b
     * @return list<string>
     */
    public static function sharedTerms(array $a, array $b): array
    {
        $shared = [];
        foreach ($a as $term => $weight) {
            if (isset($b[$term])) {
                $shared[$term] = $weight * $b[$term];
            }
        }
        arsort($shared);

        return array_map('strval', array_keys($shared));
    }

    /**
     * Small typing mistakes: a plain word of the other report that is one letter away
     * from a word of the reference report ("samsng" / "samsung") takes the reference spelling.
     * Only plain English words of 5 or more letters, so short words never merge by accident.
     *
     * @param  array<string, float> $reference
     * @param  array<string, float> $other
     * @return array<string, float>
     */
    public static function alignTypos(array $reference, array $other): array
    {
        $candidates = array_filter(
            array_keys($reference),
            fn (string $term): bool => self::isTypoCandidate($term)
        );

        $aligned = [];
        foreach ($other as $term => $weight) {
            $term = (string) $term;
            if (!isset($reference[$term]) && self::isTypoCandidate($term)) {
                foreach ($candidates as $correct) {
                    if (levenshtein($term, $correct) === 1) {
                        $term = $correct;
                        break;
                    }
                }
            }
            $aligned[$term] = ($aligned[$term] ?? 0.0) + $weight;
        }

        return $aligned;
    }

    private static function isTypoCandidate(string $term): bool
    {
        return SemanticText::isWord($term) && preg_match('/^w:[a-z]{5,}$/', $term) === 1;
    }

    /** @param array<string, float> $vector */
    private static function length(array $vector): float
    {
        $sum = 0.0;
        foreach ($vector as $weight) {
            $sum += $weight * $weight;
        }

        return sqrt($sum);
    }
}
