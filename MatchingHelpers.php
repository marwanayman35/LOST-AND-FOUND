<?php

declare(strict_types=1);

namespace App\Services\Matching;

use App\Models\Item;
use DateTimeImmutable;

/** Small date and type helpers shared by the matching strategies. */
trait MatchingHelpers
{
    /** A lost item looks for found items, and a found item looks for lost items. */
    private static function otherType(string $type): string
    {
        return $type === Item::TYPE_LOST ? Item::TYPE_FOUND : Item::TYPE_LOST;
    }

    /** @return array{0: string, 1: string} the dates $days before and after $date (YYYY-MM-DD) */
    private static function dateWindow(string $date, int $days): array
    {
        $day = new DateTimeImmutable($date);

        return [
            $day->modify("-{$days} days")->format('Y-m-d'),
            $day->modify("+{$days} days")->format('Y-m-d'),
        ];
    }

    private static function daysApart(string $a, string $b): int
    {
        return (int) (new DateTimeImmutable($a))->diff(new DateTimeImmutable($b))->days;
    }
}
