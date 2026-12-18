<?php
/*
 * partials/item-cards.php
 * A grid of item cards.
 * Variables: $cards (list of item rows)
 */
?>
<div class="cards">
    <?php foreach ($cards as $card) : ?>
        <?php require __DIR__ . '/item-card.php'; ?>
    <?php endforeach; ?>
</div>
