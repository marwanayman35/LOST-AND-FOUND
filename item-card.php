<?php

/*
 * partials/item-card.php
 * One item as a small card: photo, Lost/Found label, title, category, location and date.
 * Variables: $card (an item row with category_name and location_name;
 *            a match from the semantic strategy also has match_reason)
 */
?>
<article class="card item-card item-card-<?= e($card['type']) ?>">
    <img class="card-photo" src="<?= e(image_url($card['image_path'])) ?>" alt="<?= e($card['title']) ?>" loading="lazy">

    <div class="card-body">
        <?= type_badge($card['type']) ?>
        <h3 class="card-title"><?= e($card['title']) ?></h3>
        <p class="card-meta"><?= e($card['category_name']) ?> &middot; <?= e($card['location_name']) ?></p>
        <p class="card-meta"><?= e(ucfirst($card['type'])) ?> on <?= e(format_date($card['item_date'])) ?></p>
        <?php if (!empty($card['match_reason'])) : ?>
            <p class="card-meta match-reason"><?= e($card['match_reason']) ?></p>
        <?php endif; ?>
        <a class="btn btn-light btn-small" href="<?= url('items/' . $card['id']) ?>">View details</a>
    </div>
</article>
