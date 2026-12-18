<?php

/*
 * partials/admin-item-actions.php
 * The Verify / Reject / Delete buttons for one item in the admin tables.
 * Only the moves allowed by ItemWorkflow::TRANSITIONS are shown.
 * Variables: $actionItem (item row), $back (page to return to), $showDelete (bool)
 */

use App\Models\Item;
use App\Services\ItemWorkflow;

$actionStatus = $actionItem['status'];
$actionUrl = fn (string $action): string => url('admin/items/' . $actionItem['id'] . '/' . $action);
?>
<div class="actions">
    <?php if (ItemWorkflow::canMove($actionStatus, Item::STATUS_VERIFIED)) : ?>
        <form class="inline-form" method="post" action="<?= e($actionUrl('verify')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="back" value="<?= e($back) ?>">
            <button type="submit" class="btn btn-success btn-small">Verify</button>
        </form>
    <?php endif; ?>

    <?php if (ItemWorkflow::canMove($actionStatus, Item::STATUS_REJECTED)) : ?>
        <form class="inline-form confirm-form" method="post" action="<?= e($actionUrl('reject')) ?>"
              data-confirm="Reject &quot;<?= e($actionItem['title']) ?>&quot;? The owner will be told.">
            <?= csrf_field() ?>
            <input type="hidden" name="back" value="<?= e($back) ?>">
            <input type="text" class="reason-input" name="note" maxlength="255" placeholder="Reason (optional)"
                   aria-label="Reason for rejecting">
            <button type="submit" class="btn btn-light btn-small">Reject</button>
        </form>
    <?php endif; ?>

    <?php if ($showDelete) : ?>
        <form class="inline-form confirm-form" method="post" action="<?= url('items/' . $actionItem['id'] . '/delete') ?>"
              data-confirm="Delete &quot;<?= e($actionItem['title']) ?>&quot; for good?">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-danger btn-small">Delete</button>
        </form>
    <?php endif; ?>
</div>
