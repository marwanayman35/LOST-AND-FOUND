<?php
/*
 * items/search.php
 * Search and filter the verified items.
 * Variables: $filters, $items, $categories, $locations
 */
?>
<h1>Search items</h1>

<form class="card filter-form" method="get" action="<?= url('search') ?>">
    <div class="form-group">
        <label for="q">Words</label>
        <input type="search" id="q" name="q" maxlength="100" placeholder="e.g. black phone" value="<?= e($filters['q']) ?>">
    </div>

    <div class="form-group">
        <label for="type">Type</label>
        <select id="type" name="type">
            <option value="all">All</option>
            <option value="lost" <?= $filters['type'] === 'lost' ? 'selected' : '' ?>>Lost</option>
            <option value="found" <?= $filters['type'] === 'found' ? 'selected' : '' ?>>Found</option>
        </select>
    </div>

    <div class="form-group">
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="0">All categories</option>
            <?php foreach ($categories as $category) : ?>
                <option value="<?= e($category['id']) ?>" <?= (int) $category['id'] === $filters['category'] ? 'selected' : '' ?>>
                    <?= e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="location">Location</label>
        <select id="location" name="location">
            <option value="0">All locations</option>
            <?php foreach ($locations as $location) : ?>
                <option value="<?= e($location['id']) ?>" <?= (int) $location['id'] === $filters['location'] ? 'selected' : '' ?>>
                    <?= e($location['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="date_from">From date</label>
        <input type="date" id="date_from" name="date_from" value="<?= e($filters['date_from']) ?>">
    </div>

    <div class="form-group">
        <label for="date_to">To date</label>
        <input type="date" id="date_to" name="date_to" value="<?= e($filters['date_to']) ?>">
    </div>

    <div class="form-group actions">
        <button type="submit" class="btn btn-primary">Search</button>
        <a href="<?= url('search') ?>">Clear filters</a>
    </div>
</form>

<p class="muted"><?= count($items) ?> <?= count($items) === 1 ? 'item' : 'items' ?> found</p>

<?php if ($items === []) : ?>
    <div class="card empty">
        <p>No items match your search. Try fewer filters, or report your item.</p>
        <a class="btn btn-primary" href="<?= url('items/create') ?>">Report an item</a>
    </div>
<?php else : ?>
    <?php $cards = $items;
    require __DIR__ . '/../partials/item-cards.php'; ?>
<?php endif; ?>
