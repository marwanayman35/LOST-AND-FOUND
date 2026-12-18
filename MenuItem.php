<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Model;
use App\Services\Menu\MenuBuilder;
use App\Services\Menu\MenuNode;
use PDO;

/**
 * The menus table: the dynamic navbar.
 * parent_id points to another row of the same table (self reference).
 */
final class MenuItem extends Model
{
    protected const TABLE = 'menus';

    /** The fields an admin can change (the form and the database use the same names). */
    public const FIELDS = ['title', 'url', 'parent_id', 'sort_order', 'visible_to', 'is_active'];

    /** @return list<MenuNode> the menu tree one role sees */
    public function treeFor(string $role): array
    {
        return MenuBuilder::forRole($this->all(), $role);
    }

    /** @return list<MenuNode> the full tree, hidden items included */
    public function fullTree(): array
    {
        return MenuBuilder::all($this->all());
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO menus (title, url, parent_id, sort_order, visible_to, is_active) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute($this->values($data));

        return (int) $this->db->lastInsertId();
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE menus SET title = ?, url = ?, parent_id = ?, sort_order = ?, visible_to = ?, is_active = ?
             WHERE id = ?'
        );
        $stmt->execute([...$this->values($data), $id]);
    }

    /**
     * The ids of all sub-items of a menu item, at every depth.
     *
     * @return list<int>
     */
    public function descendantIds(int $id): array
    {
        $childrenOf = [];
        foreach ($this->db->query('SELECT id, parent_id FROM menus')->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if ($row['parent_id'] !== null) {
                $childrenOf[(int) $row['parent_id']][] = (int) $row['id'];
            }
        }

        $found = [];
        $waiting = $childrenOf[$id] ?? [];
        while ($waiting !== []) {
            $childId = array_pop($waiting);
            if (in_array($childId, $found, true)) {
                continue;  // safety: never loop forever on bad data
            }
            $found[] = $childId;
            array_push($waiting, ...($childrenOf[$childId] ?? []));
        }

        return $found;
    }

    /**
     * Would giving item $id the parent $parentId create a loop?
     * (An item cannot be its own parent, or be placed under one of its own sub-items.)
     */
    public function wouldCreateLoop(int $id, ?int $parentId): bool
    {
        if ($parentId === null) {
            return false;
        }

        return $parentId === $id || in_array($parentId, $this->descendantIds($id), true);
    }

    /**
     * @param  array<string, mixed> $data
     * @return list<mixed>
     */
    private function values(array $data): array
    {
        $url      = trim((string) ($data['url'] ?? ''));
        $parentId = $data['parent_id'] ?? null;

        return [
            trim((string) $data['title']),
            $url === '' ? null : $url,
            ($parentId === null || $parentId === '') ? null : (int) $parentId,
            (int) ($data['sort_order'] ?? 0),
            (string) ($data['visible_to'] ?? MenuBuilder::VISIBLE_ALL),
            empty($data['is_active']) ? 0 : 1,
        ];
    }
}
