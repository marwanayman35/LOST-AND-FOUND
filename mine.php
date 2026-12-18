<?php

/*
 * items/mine.php
 * All items the logged-in user reported, with buttons to manage them.
 * Variables: $items (each with match_count)
 */

use App\Core\Auth;
use App\Models\Item;
use App\Services\ItemPolicy;

$user = Auth::user();
?>
<div class="page-header">
    <h1>My items</h1>
    <a class="btn btn-primary" href="<?= url('items/create') ?>">Report an item</a>
</div>

<?php if ($items === []) : ?>
    <div class="card empty">
        <p>You have not reported any items yet.</p>
        <a class="btn btn-primary" href="<?= url('items/create') ?>">Report your first item</a>
    </div>
<?php else : ?>
    <div class="card table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Photo</th>
                    <th>Title</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item) : ?>
                    <?php $itemUrl = url('items/' . $item['id']); ?>
                    <tr>
                        <td><img class="table-photo" src="<?= e(image_url($item['image_path'])) ?>" alt="" loading="lazy"></td>
                        <td>
                            <a href="<?= $itemUrl ?>"><?= e($item['title']) ?></a>
                            <?php if ($item['match_count'] > 0) : ?>
                                <a class="note match-note" href="<?= $itemUrl ?>">
                                    <?= e($item['match_count']) ?> possible <?= $item['match_count'] === 1 ? 'match' : 'matches' ?> &ndash; view
                                </a>
                            <?php endif; ?>
                        </td>
                        <td><?= type_badge($item['type']) ?></td>
                        <td>
                            <?= status_badge($item['status']) ?>
                            <?php if ($item['status'] === Item::STATUS_REJECTED && !empty($item['admin_note'])) : ?>
                                <span class="note">Admin note: <?= e($item['admin_note']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= e(format_date($item['item_date'])) ?></td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-light btn-small" href="<?= $itemUrl ?>">View</a>

                                <?php if (ItemPolicy::canEdit($item, $user)) : ?>
                                    <a class="btn btn-light btn-small" href="<?= url('items/' . $item['id'] . '/edit') ?>">Edit</a>
                                <?php endif; ?>

                                <form class="inline-form confirm-form" method="post" action="<?= url('items/' . $item['id'] . '/delete') ?>"
                                      data-confirm="Delete &quot;<?= e($item['title']) ?>&quot;? This cannot be undone.">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                </form>

                                <?php if (ItemPolicy::canResolve($item, $user)) : ?>
                                    <form class="inline-form confirm-form" method="post" action="<?= url('items/' . $item['id'] . '/resolve') ?>"
                                          data-confirm="Mark &quot;<?= e($item['title']) ?>&quot; as returned to its owner?">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-success btn-small">Mark as returned</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
