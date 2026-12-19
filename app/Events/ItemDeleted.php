<?php

declare(strict_types=1);

namespace App\Events;

/** An item was deleted, by its owner or by an admin. */
final class ItemDeleted
{
    /** @param array<string, mixed> $item the deleted item row */
    public function __construct(
        public readonly array $item,
        public readonly ?int $actorId
    ) {
    }

    public function byOwner(): bool
    {
        return $this->actorId === (int) $this->item['user_id'];
    }
}
