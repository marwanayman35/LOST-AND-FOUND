<?php

declare(strict_types=1);

namespace App\Events;

/**
 * An item's status changed: an admin verified or rejected it, or the owner marked it as returned.
 */
final class ItemStatusChanged
{
    /**
     * @param array<string, mixed> $item    the item row BEFORE the change
     * @param int|null             $actorId who made the change
     * @param string|null          $note    the admin's reason (only for "rejected")
     */
    public function __construct(
        public readonly array $item,
        public readonly string $oldStatus,
        public readonly string $newStatus,
        public readonly ?int $actorId,
        public readonly ?string $note = null
    ) {
    }

    /** The item row as it is AFTER the change. @return array<string, mixed> */
    public function updatedItem(): array
    {
        return ['status' => $this->newStatus, 'admin_note' => $this->note] + $this->item;
    }
}
