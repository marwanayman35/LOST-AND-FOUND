<?php
/*
 * admin/menus/form.php
 * The form to add or edit a menu item.
 * Variables: $id (null when adding), $item, $errors, $parentOptions, $visibility
 * The HTML limits match MenuController::RULES.
 */

$action = $id === null ? url('admin/menus') : url('admin/menus/' . $id);
$fieldError = fn (string $field): string =>
    isset($errors[$field]) ? '<p class="error-text">' . e($errors[$field]) . '</p>' : '';
?>
<h1><?= e($pageTitle) ?></h1>

<?php require __DIR__ . '/../../partials/section-menu.php'; ?>

<div class="form-small">
    <?php require __DIR__ . '/../../partials/errors.php'; ?>

    <form class="card" method="post" action="<?= e($action) ?>">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" maxlength="60" required
                   value="<?= e($item['title'] ?? '') ?>">
            <?= $fieldError('title') ?>
        </div>

        <div class="form-group">
            <label for="url">Link (optional)</label>
            <input type="text" id="url" name="url" maxlength="255" placeholder="search, admin/menus or https://..."
                   value="<?= e($item['url'] ?? '') ?>">
            <p class="hint">A page of this site, or a full web address. Leave it empty for a group that only opens a drop-down.</p>
            <?= $fieldError('url') ?>
        </div>

        <div class="form-group">
            <label for="parent_id">Parent</label>
            <select id="parent_id" name="parent_id">
                <option value="">- None (top level) -</option>
                <?php foreach ($parentOptions as $option) : ?>
                    <?php $optionNode = $option['node']; ?>
                    <option value="<?= e($optionNode->id) ?>"
                        <?= (string) ($item['parent_id'] ?? '') === (string) $optionNode->id ? 'selected' : '' ?>>
                        <?= str_repeat('&nbsp;&nbsp;&nbsp;', $option['depth']) . e($optionNode->title) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= $fieldError('parent_id') ?>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="visible_to">Visible to</label>
                <select id="visible_to" name="visible_to" required>
                    <?php foreach ($visibility as $value => $label) : ?>
                        <option value="<?= e($value) ?>" <?= ($item['visible_to'] ?? '') === $value ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?= $fieldError('visible_to') ?>
            </div>

            <div class="form-group">
                <label for="sort_order">Order</label>
                <input type="number" id="sort_order" name="sort_order" step="1" required
                       value="<?= e($item['sort_order'] ?? '0') ?>">
                <p class="hint">Smaller numbers come first.</p>
                <?= $fieldError('sort_order') ?>
            </div>
        </div>

        <div class="form-group">
            <label>
                <input type="checkbox" name="is_active" value="1" <?= !empty($item['is_active']) ? 'checked' : '' ?>>
                Show this item in the menu
            </label>
        </div>

        <div class="actions">
            <button type="submit" class="btn btn-primary"><?= $id === null ? 'Add item' : 'Save changes' ?></button>
            <a class="btn btn-light" href="<?= url('admin/menus') ?>">Cancel</a>
        </div>
    </form>
</div>
