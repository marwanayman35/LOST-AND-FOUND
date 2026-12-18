<?php

/*
 * admin/dashboard.php
 * Number boxes, the reports waiting for a check (oldest first) and the latest activity.
 * Variables: $userCount, $statusCounts, $pendingItems, $activity
 */

use App\Core\View;

?>
<h1>Admin dashboard</h1>

<?php require __DIR__ . '/../partials/section-menu.php'; ?>

<section class="stats stats-5">
    <a class="stat" href="<?= url('admin/users') ?>">
        <span class="stat-number"><?= e($userCount) ?></span>
        <span class="stat-label">Users</span>
    </a>
    <a class="stat stat-pending" href="<?= url('admin/items?status=pending') ?>">
        <span class="stat-number"><?= e($statusCounts['pending']) ?></span>
        <span class="stat-label">Pending items</span>
    </a>
    <a class="stat stat-verified" href="<?= url('admin/items?status=verified') ?>">
        <span class="stat-number"><?= e($statusCounts['verified']) ?></span>
        <span class="stat-label">Verified items</span>
    </a>
    <a class="stat stat-found" href="<?= url('admin/items?status=resolved') ?>">
        <span class="stat-number"><?= e($statusCounts['resolved']) ?></span>
        <span class="stat-label">Returned items</span>
    </a>
    <a class="stat" href="<?= url('admin/items?status=rejected') ?>">
        <span class="stat-number"><?= e($statusCounts['rejected']) ?></span>
        <span class="stat-label">Rejected items</span>
    </a>
</section>

<h2>Waiting for your check</h2>

<?php if ($pendingItems === []) : ?>
    <div class="card empty">
        <p>Nothing to check. Good job!</p>
    </div>
<?php else : ?>
    <div class="card table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Photo</th>
                    <th>Title</th>
                    <th>Type</th>
                    <th>Owner</th>
                    <th>Sent on</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pendingItems as $item) : ?>
                    <tr>
                        <td><img class="table-photo" src="<?= e(image_url($item['image_path'])) ?>" alt=""></td>
                        <td><a href="<?= url('items/' . $item['id']) ?>"><?= e($item['title']) ?></a></td>
                        <td><?= type_badge($item['type']) ?></td>
                        <td><?= e($item['owner_name']) ?></td>
                        <td><?= e(format_date($item['created_at'])) ?></td>
                        <td>
                            <?= View::capture('partials/admin-item-actions', [
                                'actionItem' => $item, 'back' => 'admin/dashboard', 'showDelete' => false,
                            ]) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<div class="page-header">
    <h2>Latest activity</h2>
    <a href="<?= url('admin/activity') ?>">See all &rarr;</a>
</div>

<?= View::capture('partials/activity-table', ['entries' => $activity]) ?>
