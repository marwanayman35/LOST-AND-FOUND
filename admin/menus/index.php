<?php

/*
 * admin/menus/index.php
 * All menu items as a tree (sub-items are indented under their parent).
 * Variables: $rows (list of ['node' => MenuNode, 'depth' => int])
 */

use App\Services\Menu\MenuBuilder;

?>
<div class="page-header">
    <h1>Manage menu</h1>
    <a class="btn btn-primary" href="<?= url('admin/menus/create') ?>">+ Add menu item</a>
</div>

<?php require __DIR__ . '/../../partials/section-menu.php'; ?>

<p class="muted">
    These are the links in the navbar. Each item can have a <strong>parent</strong> item, so it appears in that
    item's drop-down. Every role only sees the items it is allowed to see.
</p>

<div class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Link</th>
                <th>Visible to</th>
                <th>Order</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []) : ?>
                <tr><td colspan="6" class="muted">The menu is empty. Add the first item.</td></tr>
            <?php endif; ?>

            <?php foreach ($rows as $row) : ?>
                <?php $node = $row['node']; ?>
                <tr>
                    <td>
                        <span class="menu-tree-title" style="padding-left: <?= $row['depth'] * 24 ?>px">
                            <?= $row['depth'] > 0 ? '<span class="muted">└</span> ' : '' ?><?= e($node->title) ?>
                        </span>
                    </td>
                    <td><?= $node->url === null ? '<span class="muted">(group, no link)</span>' : e($node->url) ?></td>
                    <td><?= e(MenuBuilder::VISIBILITY_LABELS[$node->visibleTo] ?? $node->visibleTo) ?></td>
                    <td><?= e($node->sortOrder) ?></td>
                    <td>
                        <?php if ($node->isActive) : ?>
                            <span class="badge badge-active">Shown</span>
                        <?php else : ?>
                            <span class="badge badge-blocked">Hidden</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="actions">
                        <a class="btn btn-light btn-small" href="<?= url('admin/menus/' . $node->id . '/edit') ?>">Edit</a>
                        <a class="btn btn-light btn-small" href="<?= url('admin/menus/create?parent_id=' . $node->id) ?>">+ Sub-item</a>
                        <?php
                        $subItems = $node->count() - 1;
                        $question = 'Delete "' . $node->title . '"'
                            . ($subItems > 0 ? ' and its ' . $subItems . ' sub-item' . ($subItems === 1 ? '' : 's') : '') . '?';
                        ?>
                        <form class="inline-form confirm-form" method="post" data-confirm="<?= e($question) ?>"
                              action="<?= url('admin/menus/' . $node->id . '/delete') ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-danger btn-small">Delete</button>
                        </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
