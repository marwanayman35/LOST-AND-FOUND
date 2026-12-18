<?php
/*
 * items/form.php
 * The form to report a new item ($id = null) or edit one.
 * Variables: $id, $item, $errors, $categories, $locations
 * The HTML limits match ItemController::RULES and ImageUploader.
 */

$action = $id === null ? url('items') : url('items/' . $id);
$fieldError = fn (string $field): string =>
    isset($errors[$field]) ? '<p class="error-text">' . e($errors[$field]) . '</p>' : '';
?>
<h1><?= e($pageTitle) ?></h1>
<p class="muted">
    <?= $id === null
        ? 'Fill in the details below. An admin will check your report before it is shown to everyone.'
        : 'After you save, an admin will check the item again before it is shown to everyone.' ?>
</p>

<?php require __DIR__ . '/../partials/errors.php'; ?>

<form class="card form" method="post" action="<?= e($action) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="form-group">
        <span class="label">Is the item lost or found?</span>
        <div class="radio-row">
            <label class="radio">
                <input type="radio" name="type" value="lost" required <?= ($item['type'] ?? '') === 'lost' ? 'checked' : '' ?>>
                Lost
            </label>
            <label class="radio">
                <input type="radio" name="type" value="found" <?= ($item['type'] ?? '') === 'found' ? 'checked' : '' ?>>
                Found
            </label>
        </div>
        <?= $fieldError('type') ?>
    </div>

    <div class="form-group">
        <label for="title">Title</label>
        <input type="text" id="title" name="title" minlength="3" maxlength="150" required
               placeholder="e.g. Black Samsung phone" value="<?= e($item['title'] ?? '') ?>">
        <?= $fieldError('title') ?>
    </div>

    <div class="form-row">
        <div class="form-group">
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id" required>
                <option value="">-- Choose a category --</option>
                <?php foreach ($categories as $category) : ?>
                    <option value="<?= e($category['id']) ?>" <?= (string) $category['id'] === (string) ($item['category_id'] ?? '') ? 'selected' : '' ?>>
                        <?= e($category['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= $fieldError('category_id') ?>
        </div>

        <div class="form-group">
            <label for="location_id">Location</label>
            <select id="location_id" name="location_id" required>
                <option value="">-- Choose a location --</option>
                <?php foreach ($locations as $location) : ?>
                    <option value="<?= e($location['id']) ?>" <?= (string) $location['id'] === (string) ($item['location_id'] ?? '') ? 'selected' : '' ?>>
                        <?= e($location['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= $fieldError('location_id') ?>
        </div>
    </div>

    <div class="form-group">
        <label for="location_details">Location details (optional)</label>
        <input type="text" id="location_details" name="location_details" maxlength="255"
               placeholder="e.g. 2nd floor, near the window" value="<?= e($item['location_details'] ?? '') ?>">
        <?= $fieldError('location_details') ?>
    </div>

    <div class="form-group">
        <label for="item_date">Date lost / found</label>
        <input type="date" id="item_date" name="item_date" required
               max="<?= date('Y-m-d') ?>" value="<?= e($item['item_date'] ?? '') ?>">
        <?= $fieldError('item_date') ?>
    </div>

    <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="5" minlength="10" maxlength="5000" required
                  placeholder="Colour, brand, what is inside, anything that helps the owner recognise it"><?= e($item['description'] ?? '') ?></textarea>
        <?= $fieldError('description') ?>
    </div>

    <div class="form-group">
        <label for="photo">Photo (optional)</label>
        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
        <small class="hint">
            JPG, PNG or WEBP, maximum 3 MB.
            <?php if (!empty($item['image_path'])) : ?>
                Choose a new photo only if you want to replace the current one.
            <?php endif; ?>
        </small>
        <?= $fieldError('photo') ?>

        <?php if (!empty($item['image_path'])) : ?>
            <img id="photo-preview" class="photo-preview" src="<?= e(image_url($item['image_path'])) ?>" alt="Current photo">
        <?php else : ?>
            <img id="photo-preview" class="photo-preview" alt="Photo preview" hidden>
        <?php endif; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= $id === null ? 'Send report' : 'Save changes' ?></button>
        <a class="btn btn-light" href="<?= url('my-items') ?>">Cancel</a>
    </div>
</form>
