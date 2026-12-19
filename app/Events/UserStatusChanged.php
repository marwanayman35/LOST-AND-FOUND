<?php

declare(strict_types=1);

namespace App\Events;

/** An admin blocked or unblocked a user account. */
final class UserStatusChanged
{
    /** @param array<string, mixed> $user the user row */
    public function __construct(
        public readonly array $user,
        public readonly bool $isActive,
        public readonly ?int $actorId
    ) {
    }
}
