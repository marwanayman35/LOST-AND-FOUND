<?php

/*
 * admin/items/index.php
 * All items (newest 100) with status and type filters, and the action buttons.
 * Variables: $filters (status, type), $items
 */

use App\Core\View;

$statuses = ['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected', 'resolved' => 'Returned'];
$types = ['lost' => 'Lost', 'found' => 'Found'];

// After an action, come back to this list with the same filters
$query = http_build_query(array_filter([
    'status' => isset($statuses[$filters['status']]) ? $filters['status'] : '',
    'type'   => isset($types[$filters['type']]) ? $filters['type'] : '',
]));
$back = 'admin/items' . ($query === '' ? '' : '?' . $query);
?>
<h1>Manage items</h1>

<?php require __DIR__ . '/../../partials/section-menu.php'; ?>

<form class="card filter-form" method="get" action="<?= url('admin/items') ?>">
    <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All statuses</option>
            <?php foreach ($statuses as $value => $label) : ?>
                <option value="<?= $value ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="type">Type</label>
        <select id="type" name="type">
            <option value="">All types</option>
            <?php foreach ($types as $value => $label) : ?>
                <option value="<?= $value ?>" <?= $filters['type'] === $value ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group actions">
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="<?= url('admin/items') ?>">Clear</a>
    </div>
</form>

<?php if ($items === []) : ?>
    <div class="card empty">
        <p>No items found.</p>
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
                    <th>Status</th>
                    <th>Sent on</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item) : ?>
                    <tr>
                        <td><img class="table-photo" src="<?= e(image_url($item['image_path'])) ?>" alt=""></td>
                        <td><a href="<?= url('items/' . $item['id']) ?>"><?= e($item['title']) ?></a></td>
                        <td><?= type_badge($item['type']) ?></td>
                        <td><?= e($item['owner_name']) ?></td>
                        <td>
                            <?= status_badge($item['status']) ?>
                            <?php if (!empty($item['admin_note'])) : ?>
                                <span class="note">Note: <?= e($item['admin_note']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= e(format_date($item['created_at'])) ?></td>
                        <td>
                            <?= View::capture('partials/admin-item-actions', [
                                'actionItem' => $item, 'back' => $back, 'showDelete' => true,
                            ]) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
