<?php

/*
 * items/show.php
 * All details of one item, the reporter's contact details and the possible matches.
 * Variables: $item, $user (logged-in user or null), $matches, $matchNote
 */

use App\Models\Item;
use App\Services\ItemPolicy;

$isOwner     = ItemPolicy::isOwner($item, $user);
$seesStatus  = $isOwner || ItemPolicy::isAdmin($user);
?>
<p><a href="<?= url('search') ?>">&larr; Back to search</a></p>

<div class="item-details">
    <div>
        <img class="item-photo" src="<?= e(image_url($item['image_path'])) ?>" alt="<?= e($item['title']) ?>">
    </div>

    <div class="card">
        <?= type_badge($item['type']) ?>
        <?php if ($seesStatus) : ?>
            <?= status_badge($item['status']) ?>
        <?php endif; ?>

        <h1><?= e($item['title']) ?></h1>

        <?php if ($seesStatus && $item['status'] === Item::STATUS_REJECTED && !empty($item['admin_note'])) : ?>
            <div class="admin-note"><strong>Admin note:</strong> <?= e($item['admin_note']) ?></div>
        <?php endif; ?>

        <table class="details-table">
            <tr>
                <th>Category</th>
                <td><?= e($item['category_name']) ?></td>
            </tr>
            <tr>
                <th>Location</th>
                <td>
                    <?= e($item['location_name']) ?>
                    <?php if (!empty($item['location_details'])) : ?>
                        <span class="note"><?= e($item['location_details']) ?></span>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th>Date <?= e($item['type']) ?></th>
                <td><?= e(format_date($item['item_date'])) ?></td>
            </tr>
            <tr>
                <th>Posted on</th>
                <td><?= e(format_date($item['created_at'])) ?></td>
            </tr>
        </table>

        <h2>Description</h2>
        <p class="description"><?= nl2br(e($item['description'])) ?></p>

        <div class="contact-box">
            <h2>Contact</h2>
            <?php if (ItemPolicy::canSeeContact($user)) : ?>
                <p><strong>Name:</strong> <?= e($item['owner_name']) ?></p>
                <p><strong>Email:</strong> <a href="mailto:<?= e($item['owner_email']) ?>"><?= e($item['owner_email']) ?></a></p>
                <?php if (!empty($item['owner_phone'])) : ?>
                    <p><strong>Phone:</strong> <?= e($item['owner_phone']) ?></p>
                <?php endif; ?>
            <?php else : ?>
                <p><a href="<?= url('login') ?>">Log in</a> to see contact details.</p>
            <?php endif; ?>
        </div>

        <?php if (ItemPolicy::canDelete($item, $user)) : ?>
            <div class="actions">
                <?php if (ItemPolicy::canEdit($item, $user)) : ?>
                    <a class="btn btn-light" href="<?= url('items/' . $item['id'] . '/edit') ?>">Edit</a>
                <?php endif; ?>

                <?php if (ItemPolicy::canResolve($item, $user)) : ?>
                    <form class="inline-form confirm-form" method="post" action="<?= url('items/' . $item['id'] . '/resolve') ?>"
                          data-confirm="Mark &quot;<?= e($item['title']) ?>&quot; as returned to its owner?">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-success">Mark as returned</button>
                    </form>
                <?php endif; ?>

                <form class="inline-form confirm-form" method="post" action="<?= url('items/' . $item['id'] . '/delete') ?>"
                      data-confirm="Delete &quot;<?= e($item['title']) ?>&quot;? This cannot be undone.">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($item['status'] === Item::STATUS_VERIFIED) : ?>
    <section class="matches">
        <h2>Possible matches</h2>
        <p class="muted"><?= e($matchNote) ?></p>

        <?php if ($matches === []) : ?>
            <div class="card empty">
                <p>No possible matches yet. They will appear here as soon as someone posts one.</p>
            </div>
        <?php else : ?>
            <?php $cards = $matches;
            require __DIR__ . '/../partials/item-cards.php'; ?>
        <?php endif; ?>
    </section>
<?php endif; ?>
