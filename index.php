<?php
/*
 * admin/lookups/index.php
 * One page for both lookup lists (categories, locations): add a name, rename, delete.
 * Variables: $words (one, many), $path, $maxLength, $rows (with item_count), $errors, $newName
 */
?>
<h1><?= e($words['many']) ?></h1>

<?php require __DIR__ . '/../../partials/section-menu.php'; ?>

<p class="muted">
    Students choose from this list when they report an item. A <?= e($words['one']) ?> that items use
    cannot be deleted, but you can rename it.
</p>

<form class="card filter-form" method="post" action="<?= url($path) ?>">
    <?= csrf_field() ?>
    <div class="form-group">
        <label for="new-name">New <?= e($words['one']) ?></label>
        <input type="text" id="new-name" name="name" maxlength="<?= (int) $maxLength ?>" required
               value="<?= e($newName) ?>">
        <?php if (isset($errors['name'])) : ?>
            <p class="error-text"><?= e($errors['name']) ?></p>
        <?php endif; ?>
    </div>
    <div class="form-group actions">
        <button type="submit" class="btn btn-primary">+ Add</button>
    </div>
</form>

<div class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Items</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($rows === []) : ?>
                <tr><td colspan="3" class="muted">The list is empty. Add the first <?= e($words['one']) ?>.</td></tr>
            <?php endif; ?>

            <?php foreach ($rows as $row) : ?>
                <tr>
                    <td>
                        <form class="inline-form rename-form" method="post" action="<?= url($path . '/' . $row['id']) ?>">
                            <?= csrf_field() ?>
                            <input type="text" name="name" maxlength="<?= (int) $maxLength ?>" required
                                   value="<?= e($row['name']) ?>" aria-label="Name of <?= e($row['name']) ?>">
                            <button type="submit" class="btn btn-light btn-small">Rename</button>
                        </form>
                    </td>
                    <td><?= e($row['item_count']) ?></td>
                    <td>
                        <?php if ((int) $row['item_count'] === 0) : ?>
                            <form class="inline-form confirm-form" method="post"
                                  action="<?= url($path . '/' . $row['id'] . '/delete') ?>"
                                  data-confirm="<?= e('Delete "' . $row['name'] . '"?') ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-danger btn-small">Delete</button>
                            </form>
                        <?php else : ?>
                            <span class="muted">In use</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
