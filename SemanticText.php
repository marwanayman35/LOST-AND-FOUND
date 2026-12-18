<?php

declare(strict_types=1);

namespace App\Services\Matching\Semantic;

use App\Services\Matching\KeywordMatching;

/**
 * Turns the title and description of a report into weighted TERMS that stand for meanings.
 *
 * Kinds of term (the prefix keeps them apart):
 *   c:phone        a concept from the Thesaurus (any synonym, English or Arabic)
 *   b:electronics  the broader group of that concept (worth less)
 *   col:black      a colour
 *   w:samsung      any other meaningful word (brand names, details ...), plural removed
 *
 * Words in the title count twice, because the title names the object. Common Arabic words
 * are first translated to English (Thesaurus::TRANSLATIONS), so details match across languages.
 */
final class SemanticText
{
    public const TITLE_WEIGHT   = 2.0;
    /** What the object IS matters most, so a concept counts twice as much as a plain word */
    public const CONCEPT_WEIGHT = 2.0;
    /** The broader group counts 0.4 of its concept */
    public const BROADER_WEIGHT = 0.4;
    public const COLOUR_WEIGHT  = 0.6;

    /**
     * @return array<string, float> term => weight (term frequency)
     */
    public static function terms(string $title, string $description): array
    {
        $terms = [];
        self::addText($terms, $title, self::TITLE_WEIGHT);
        self::addText($terms, $description, 1.0);

        return $terms;
    }

    /** The readable part of a term: "c:phone" -> "phone". */
    public static function label(string $term): string
    {
        return substr($term, strpos($term, ':') + 1);
    }

    public static function isColour(string $term): bool
    {
        return str_starts_with($term, 'col:');
    }

    public static function isBroader(string $term): bool
    {
        return str_starts_with($term, 'b:');
    }

    public static function isWord(string $term): bool
    {
        return str_starts_with($term, 'w:');
    }

    /** @param array<string, float> $terms */
    private static function addText(array &$terms, string $text, float $factor): void
    {
        foreach (self::tokens($text) as $token) {
            $concept = Thesaurus::conceptOf($token);
            if ($concept !== null) {
                $weight = $factor * self::CONCEPT_WEIGHT;
                self::add($terms, 'c:' . $concept, $weight);
                self::add($terms, 'b:' . Thesaurus::broaderOf($concept), $weight * self::BROADER_WEIGHT);
                continue;
            }

            $colour = Thesaurus::colourOf($token);
            if ($colour !== null) {
                self::add($terms, 'col:' . $colour, $factor * self::COLOUR_WEIGHT);
                continue;
            }

            if (mb_strlen($token) >= 3) {
                self::add($terms, 'w:' . Thesaurus::stem($token), $factor);
            }
        }
    }

    /** @param array<string, float> $terms */
    private static function add(array &$terms, string $term, float $weight): void
    {
        $terms[$term] = ($terms[$term] ?? 0.0) + $weight;
    }

    /**
     * The words of a text, normalised, without common words and plain numbers.
     *
     * @return list<string>
     */
    public static function tokens(string $text): array
    {
        static $stopWords = null;
        $stopWords ??= array_flip(array_map(
            Thesaurus::normalize(...),
            [...KeywordMatching::STOP_WORDS, ...Thesaurus::ARABIC_STOP_WORDS, 'my', 'a', 'an', 'in', 'on', 'at', 'of']
        ));

        $parts  = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $tokens = [];
        foreach ($parts as $part) {
            $word = Thesaurus::translate($part);
            if (isset($stopWords[$word]) || preg_match('/^\d+$/', $word) === 1 || mb_strlen($word) < 2) {
                continue;
            }
            $tokens[] = $word;
        }

        return $tokens;
    }
}
