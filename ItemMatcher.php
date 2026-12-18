<?php

declare(strict_types=1);

namespace App\Services\Matching;

use App\Core\Config;
use App\Models\Item;
use InvalidArgumentException;

/**
 * The "context" of the Strategy pattern: the rest of the app asks ItemMatcher for matches
 * and never needs to know which strategy is used.
 * The strategy is chosen in config/app.php ('matching' => ['strategy' => 'rules']).
 */
final class ItemMatcher
{
    public const DEFAULT_LIMIT = 4;

    public function __construct(private MatchingStrategy $strategy)
    {
    }

    /** Build the matcher with the strategy named in the settings. */
    public static function fromConfig(Item $items): self
    {
        return new self(self::strategyFor((string) Config::get('matching.strategy', 'rules'), $items));
    }

    public static function strategyFor(string $name, Item $items): MatchingStrategy
    {
        return match ($name) {
            'rules'    => new RuleBasedMatching($items),
            'keywords' => new KeywordMatching($items),
            'semantic' => new SemanticMatching($items),
            default    => throw new InvalidArgumentException("Unknown matching strategy: {$name}"),
        };
    }

    public function setStrategy(MatchingStrategy $strategy): void
    {
        $this->strategy = $strategy;
    }

    public function strategy(): MatchingStrategy
    {
        return $this->strategy;
    }

    /**
     * Matches are only searched for verified items (others are not public).
     *
     * @param  array<string, mixed> $item
     * @return list<array<string, mixed>>
     */
    public function matchesFor(array $item, int $limit = self::DEFAULT_LIMIT): array
    {
        if ($item['status'] !== Item::STATUS_VERIFIED) {
            return [];
        }

        return $this->strategy->findMatches($item, $limit);
    }

    /** @param array<string, mixed> $item */
    public function describe(array $item): string
    {
        return $this->strategy->describe($item);
    }
}
