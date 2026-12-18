<?php

declare(strict_types=1);

namespace App\Services\Menu;

/**
 * One menu item and its sub-items.
 *
 * Design pattern: COMPOSITE
 * A single link and a group of links are the same kind of object, so the
 * whole menu is a tree of MenuNode objects that the view draws recursively,
 * however deep it is. It mirrors the self-referencing `menus` table.
 */
final class MenuNode
{
    /** @var list<MenuNode> */
    private array $children = [];

    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly ?string $url,
        public readonly string $visibleTo = MenuBuilder::VISIBLE_ALL,
        public readonly int $sortOrder = 0,
        public readonly bool $isActive = true,
        public readonly ?int $parentId = null
    ) {
    }

    public function addChild(MenuNode $child): void
    {
        $this->children[] = $child;
    }

    /** @return list<MenuNode> */
    public function children(): array
    {
        return $this->children;
    }

    public function hasChildren(): bool
    {
        return $this->children !== [];
    }

    /** Is this an address outside the website (http:// or https://)? */
    public function isExternal(): bool
    {
        return $this->url !== null && preg_match('#^https?://#i', $this->url) === 1;
    }

    /**
     * The menu item's path inside the site, in the same form as Request::path()
     * ("search.php" -> "/search.php", "index.php" -> "/"), or null for groups and outside links.
     */
    public function path(): ?string
    {
        if ($this->url === null || $this->url === '' || $this->isExternal()) {
            return null;
        }

        $path = '/' . trim(strtok($this->url, '?#') ?: '', '/');
        return $path === '/index.php' ? '/' : $path;
    }

    /** true when $currentPath is this item's page (or a page under it, e.g. /admin/menus/3/edit). */
    public function isCurrent(string $currentPath): bool
    {
        $path = $this->path();
        if ($path === null) {
            return false;
        }

        return $currentPath === $path || ($path !== '/' && str_starts_with($currentPath, $path . '/'));
    }

    /** true when this item or one of its sub-items (at any depth) is the current page. */
    public function containsCurrent(string $currentPath): bool
    {
        if ($this->isCurrent($currentPath)) {
            return true;
        }

        foreach ($this->children as $child) {
            if ($child->containsCurrent($currentPath)) {
                return true;
            }
        }

        return false;
    }

    /** How many items are in this branch, this one included. */
    public function count(): int
    {
        $total = 1;
        foreach ($this->children as $child) {
            $total += $child->count();
        }
        return $total;
    }
}
