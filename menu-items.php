<?php

/*
 * partials/menu-items.php
 * Draws one level of the dynamic menu, then calls ITSELF for the sub-items of each item.
 * Because of this recursion the menu can be as deep as the menus table allows.
 *
 * Variables: $nodes (list of App\Services\Menu\MenuNode), $currentPath, $depth (0 = top level)
 */

use App\Core\View;

?>
<ul class="<?= $depth === 0 ? 'menu' : 'submenu' ?>">
    <?php foreach ($nodes as $node) : ?>
        <?php
        $classes = ['menu-item'];
        if ($node->hasChildren()) {
            $classes[] = 'has-children';
        }
        if ($node->containsCurrent($currentPath)) {
            $classes[] = 'current';
        }
        ?>
        <li class="<?= e(implode(' ', $classes)) ?>">
            <?php if ($node->url === null) : ?>
                <!-- A group without its own page: only opens its sub-items -->
                <span class="menu-group" tabindex="0"><?= e($node->title) ?></span>
            <?php else : ?>
                <a href="<?= e(menu_href($node)) ?>"
                   <?= $node->isCurrent($currentPath) ? 'aria-current="page"' : '' ?>
                   <?= $node->isExternal() ? 'target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($node->title) ?></a>
            <?php endif; ?>

            <?php if ($node->hasChildren()) : ?>
                <?= View::capture('partials/menu-items', [
                    'nodes'       => $node->children(),
                    'currentPath' => $currentPath,
                    'depth'       => $depth + 1,
                ]) ?>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>
