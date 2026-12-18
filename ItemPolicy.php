<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Models\Item;

/**
 * Who may do what with an item. All permission rules for items live here,
 * so the controller, the views and the tests use the same rules.
 *
 * $user is the logged-in user (id, role ...) or null for a visitor.
 */
final class ItemPolicy
{
    /** @param array<string, mixed> $item @param array<string, mixed>|null $user */
    public static function isOwner(array $item, ?array $user): bool
    {
        return $user !== null && (int) $item['user_id'] === (int) $user['id'];
    }

    /** @param array<string, mixed>|null $user */
    public static function isAdmin(?array $user): bool
    {
        return $user !== null && $user['role'] === Auth::ROLE_ADMIN;
    }

    /**
     * Everyone sees verified items; the owner and admins also see pending, rejected and returned items.
     *
     * @param array<string, mixed> $item @param array<string, mixed>|null $user
     */
    public static function canView(array $item, ?array $user): bool
    {
        return $item['status'] === Item::STATUS_VERIFIED || self::isOwner($item, $user) || self::isAdmin($user);
    }

    /** Only logged-in users see the reporter's contact details. @param array<string, mixed>|null $user */
    public static function canSeeContact(?array $user): bool
    {
        return $user !== null;
    }

    /** Only the owner edits, and returned items cannot be edited any more. @param array<string, mixed> $item @param array<string, mixed>|null $user */
    public static function canEdit(array $item, ?array $user): bool
    {
        return self::isOwner($item, $user) && $item['status'] !== Item::STATUS_RESOLVED;
    }

    /** The owner or an admin may delete. @param array<string, mixed> $item @param array<string, mixed>|null $user */
    public static function canDelete(array $item, ?array $user): bool
    {
        return self::isOwner($item, $user) || self::isAdmin($user);
    }

    /** Only the owner marks an item as returned, and only when it is verified. @param array<string, mixed> $item @param array<string, mixed>|null $user */
    public static function canResolve(array $item, ?array $user): bool
    {
        return self::isOwner($item, $user) && $item['status'] === Item::STATUS_VERIFIED;
    }
}
