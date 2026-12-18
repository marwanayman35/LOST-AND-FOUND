<?php
/*
 * home/index.php
 * The home page.
 * Variables: $stats (lost, found, returned), $items (newest verified items)
 */
?>
<section class="hero">
    <h1>Lost something on campus?</h1>
    <p>Search the items other students found, or report what you lost or found.</p>

    <form class="hero-search" method="get" action="<?= url('search') ?>">
        <input type="search" name="q" maxlength="100" placeholder="e.g. phone, keys, wallet..." aria-label="Search words">
        <button type="submit" class="btn btn-light">Search</button>
    </form>

    <div class="hero-buttons">
        <a class="btn btn-danger" href="<?= url('items/create?type=lost') ?>">I lost something</a>
        <a class="btn btn-success" href="<?= url('items/create?type=found') ?>">I found something</a>
    </div>
</section>

<section class="stats">
    <div class="stat stat-lost">
        <span class="stat-number"><?= e($stats['lost']) ?></span>
        <span class="stat-label">Lost items</span>
    </div>
    <div class="stat stat-found">
        <span class="stat-number"><?= e($stats['found']) ?></span>
        <span class="stat-label">Found items</span>
    </div>
    <div class="stat">
        <span class="stat-number"><?= e($stats['returned']) ?></span>
        <span class="stat-label">Returned to owners</span>
    </div>
</section>

<div class="page-header">
    <h2>Newest items</h2>
    <a href="<?= url('search') ?>">See all &rarr;</a>
</div>

<?php if ($items === []) : ?>
    <div class="card empty">
        <p>No items yet. Be the first to report a lost or found item!</p>
    </div>
<?php else : ?>
    <?php $cards = $items;
    require __DIR__ . '/../partials/item-cards.php'; ?>
<?php endif; ?>
