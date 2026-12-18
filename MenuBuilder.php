<?php

declare(strict_types=1);

namespace App\Services\Menu;

use App\Core\Auth;

/**
 * Turns the flat rows of the `menus` table into a tree of MenuNode objects.
 *
 * Rows point to their parent with parent_id (self reference). The builder:
 *   1. keeps only the rows the given role may see (and that are active),
 *   2. attaches every row to its parent,
 *   3. drops rows whose parent is hidden, so a hidden group hides its whole branch,
 *   4. sorts every level by sort_order, then title.
 */
final class MenuBuilder
{
    public const VISIBLE_ALL    = 'all';
    public const VISIBLE_GUEST  = 'guest';
    public const VISIBLE_MEMBER = 'member';
    public const VISIBLE_ADMIN  = 'admin';

    /** The visible_to values, with the text shown in the admin pages. */
    public const VISIBILITY_LABELS = [
        self::VISIBLE_ALL    => 'Everyone',
        self::VISIBLE_GUEST  => 'Visitors (not logged in)',
        self::VISIBLE_MEMBER => 'Logged-in users',
        self::VISIBLE_ADMIN  => 'Admins only',
    ];

    /** Can a user with this role (guest, student or admin) see an item with this visible_to value? */
    public static function canSee(string $visibleTo, string $role): bool
    {
        return match ($visibleTo) {
            self::VISIBLE_ALL    => true,
            self::VISIBLE_GUEST  => $role === Auth::ROLE_GUEST,
            self::VISIBLE_MEMBER => $role !== Auth::ROLE_GUEST,
            self::VISIBLE_ADMIN  => $role === Auth::ROLE_ADMIN,
            default              => false,
        };
    }

    /**
     * The menu tree one role sees (only active items).
     *
     * @param  list<array<string, mixed>> $rows rows of the menus table
     * @return list<MenuNode> the top-level items
     */
    public static function forRole(array $rows, string $role): array
    {
        $visible = array_filter(
            $rows,
            fn (array $row): bool => (int) $row['is_active'] === 1 && self::canSee((string) $row['visible_to'], $role)
        );

        return self::build($visible);
    }

    /**
     * The full tree with every item, hidden or not (for the admin page).
     *
     * @param  list<array<string, mixed>> $rows
     * @return list<MenuNode>
     */
    public static function all(array $rows): array
    {
        return self::build($rows);
    }

    /**
     * The tree as a flat list in display order, each item with its depth (0 = top level).
     * Used for the admin table and the "Parent" drop-down.
     *
     * @param  list<MenuNode> $nodes
     * @return list<array{node: MenuNode, depth: int}>
     */
    public static function flatten(array $nodes, int $depth = 0): array
    {
        $list = [];
        foreach ($nodes as $node) {
            $list[] = ['node' => $node, 'depth' => $depth];
            array_push($list, ...self::flatten($node->children(), $depth + 1));
        }
        return $list;
    }

    /**
     * @param  array<array-key, array<string, mixed>> $rows
     * @return list<MenuNode>
     */
    private static function build(array $rows): array
    {
        usort($rows, fn (array $a, array $b): int =>
            [(int) $a['sort_order'], (string) $a['title']] <=> [(int) $b['sort_order'], (string) $b['title']]);

        // 1. One node per row, found by id
        $nodes = [];
        foreach ($rows as $row) {
            $nodes[(int) $row['id']] = self::toNode($row);
        }

        // 2. Attach each node to its parent. Rows whose parent is not in the list are dropped.
        $roots = [];
        foreach ($nodes as $node) {
            if ($node->parentId === null) {
                $roots[] = $node;
            } elseif (isset($nodes[$node->parentId]) && $node->parentId !== $node->id) {
                $nodes[$node->parentId]->addChild($node);
            }
        }

        return $roots;
    }

    /** @param array<string, mixed> $row */
    private static function toNode(array $row): MenuNode
    {
        $url = $row['url'] ?? null;

        return new MenuNode(
            id: (int) $row['id'],
            title: (string) $row['title'],
            url: ($url === null || $url === '') ? null : (string) $url,
            visibleTo: (string) $row['visible_to'],
            sortOrder: (int) $row['sort_order'],
            isActive: (int) $row['is_active'] === 1,
            parentId: $row['parent_id'] === null ? null : (int) $row['parent_id'],
        );
    }
}
